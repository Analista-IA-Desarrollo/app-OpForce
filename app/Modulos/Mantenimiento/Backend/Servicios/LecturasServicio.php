<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Mantenimiento\Backend\Modelos\Lectura;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Lecturas de horómetro/odómetro. Es la puerta única por la que entra el uso de los
 * equipos (desde la operación o a mano):
 *  - idempotente por (origen, origenId, equipo): volver a registrar el mismo viaje
 *    actualiza su lectura en vez de duplicarla;
 *  - robusta: acepta textos («1.989,5», «1989 h»), descarta basura y retrocesos
 *    (salvo MANUAL/OT confirmada = cambio de medidor) y retiene saltos imposibles
 *    como ADVERTENCIA hasta que alguien los confirme;
 *  - mantiene ACFI_LECTURAACTUAL/ACFI_FECHALECTURA con la lectura válida más reciente
 *    y recalcula la programación del equipo.
 */
class LecturasServicio
{
    /** Apagar para cargas masivas (sincronizar histórico) y recalcular al final. */
    public static bool $recalcular = true;

    /** Motivo de la última lectura no aceptada (para mostrar al usuario). */
    public static ?string $ultimoAviso = null;

    /** Estado de la última lectura procesada: VALIDA | ADVERTENCIA | DESCARTADA | ERROR. */
    public static ?string $ultimoEstado = null;

    /**
     * Registra una lectura. Devuelve la lectura si quedó VALIDA; null si se descartó,
     * quedó retenida (ADVERTENCIA) o el dato no sirve (ver self::$ultimoAviso).
     *
     * @param  float|int|string|null  $valor  número o texto («1.989,5», «1989 h»)
     * @param  mixed  $fecha  Carbon|string|null (null = ahora)
     * @param  array  $opciones  confirmada (bool, solo MANUAL/OT: acepta retrocesos y saltos), recalcular (bool), nota (string)
     */
    public static function registrar(int $acfiId, $valor, $fecha, string $origen, ?int $origenId = null, ?string $unidad = null, array $opciones = []): ?Lectura
    {
        static::$ultimoAviso = null;
        static::$ultimoEstado = 'ERROR';
        $origen = strtoupper(trim($origen));
        if (! in_array($origen, Lectura::ORIGENES, true)) {
            return static::aviso('Origen de lectura no reconocido: '.$origen);
        }
        $ev = static::evaluar($acfiId, $valor, $fecha, $unidad, $opciones + ['origen' => $origen, 'origenId' => $origenId]);
        if ($ev['estado'] === 'ERROR') {
            return static::aviso($ev['mensaje']);
        }

        $lectura = DB::transaction(function () use ($acfiId, $origen, $origenId, $ev, $opciones) {
            $existente = $origenId !== null
                ? Lectura::query()->where(['MTLE_ORIGEN' => $origen, 'MTLE_ORIGENID' => $origenId, 'ACFI_ID' => $acfiId])->lockForUpdate()->first()
                : null;
            $datos = [
                'MTLE_FECHA' => $ev['fecha'], 'MTLE_VALOR' => $ev['valor'], 'MTLE_UNIDAD' => $ev['unidad'],
                'MTLE_ESTADO' => $ev['estado'], 'MTLE_NOTA' => mb_substr((string) ($opciones['nota'] ?? $ev['mensaje'] ?? ''), 0, 300) ?: null,
            ];
            if ($existente) {
                $existente->fill($datos);
                if ($existente->isDirty()) {
                    $existente->save();
                }

                return $existente;
            }

            return Lectura::create($datos + ['ACFI_ID' => $acfiId, 'MTLE_ORIGEN' => $origen, 'MTLE_ORIGENID' => $origenId]);
        });

        // El horómetro de la embarcación es el de su motor: la lectura pasa a los equipos hijos
        // que se miden en la misma unidad (desactivar con opciones['propagar'] = false).
        if (($opciones['propagar'] ?? true) && $origen !== 'OT') {
            $hijos = ActivoFicha::query()->where('ACFI_PADRE_ID', $acfiId)->where('ACFI_ESTADO', '<>', 'BAJA')->get();
            foreach ($hijos as $h) {
                if (EquiposServicio::medidor($h) === $ev['unidad']) {
                    $aviso = [static::$ultimoAviso, static::$ultimoEstado];
                    static::registrar($h->ACFI_ID, $ev['valor'], $ev['fecha'], $origen, $origenId, $ev['unidad'], $opciones);
                    [static::$ultimoAviso, static::$ultimoEstado] = $aviso;
                }
            }
        }

        $cambio = $lectura->wasRecentlyCreated || $lectura->wasChanged();
        if ($cambio) {
            static::actualizarActual($acfiId);
            if (static::$recalcular && ($opciones['recalcular'] ?? true)) {
                ProgramadorServicio::recalcular($acfiId);
            }
        }
        static::$ultimoEstado = $ev['estado'];
        if ($ev['estado'] !== 'VALIDA') {
            static::$ultimoAviso = $ev['mensaje'];

            return null;
        }

        return $lectura;
    }

    /**
     * Evalúa una lectura sin guardarla (para pedir confirmación en pantalla).
     *
     * @return array{estado:string, mensaje:?string, valor:?float, unidad:?string, fecha:?Carbon, anterior:?array}
     */
    public static function evaluar(int $acfiId, $valor, $fecha = null, ?string $unidad = null, array $opciones = []): array
    {
        $r = ['estado' => 'ERROR', 'mensaje' => null, 'valor' => null, 'unidad' => null, 'fecha' => null, 'anterior' => null];
        $v = static::numero($valor);
        if ($v === null || $v < 0 || $v > 99999999) {
            return ['mensaje' => 'La lectura «'.mb_substr((string) (is_scalar($valor) ? $valor : gettype($valor)), 0, 30).'» no es un número válido.'] + $r;
        }
        $f = ActivoFicha::query()->withoutGlobalScopes()->find($acfiId);
        if (! $f) {
            return ['mensaje' => 'El equipo no existe.'] + $r;
        }
        $medidor = EquiposServicio::medidor($f);
        $unidad = $unidad !== null ? strtoupper(trim($unidad)) : ($medidor !== 'NINGUNO' ? $medidor : null);
        if (! in_array($unidad, ['HORAS', 'KM'], true)) {
            return ['mensaje' => 'El equipo '.$f->ACFI_CODIGO.' no lleva horómetro ni odómetro.'] + $r;
        }
        if ($medidor !== 'NINGUNO' && $unidad !== $medidor) {
            return ['mensaje' => 'El equipo '.$f->ACFI_CODIGO.' se mide en '.$medidor.', no en '.$unidad.'.'] + $r;
        }
        $fecha = static::fecha($fecha);
        if (! $fecha) {
            return ['mensaje' => 'La fecha de la lectura no es válida.'] + $r;
        }
        $r = ['estado' => 'VALIDA', 'valor' => round($v, 2), 'unidad' => $unidad, 'fecha' => $fecha] + $r;

        $excluir = null;
        if (($opciones['origenId'] ?? null) !== null) {
            $excluir = Lectura::query()->where(['MTLE_ORIGEN' => $opciones['origen'], 'MTLE_ORIGENID' => $opciones['origenId'], 'ACFI_ID' => $acfiId])->value('MTLE_ID');
        }
        $base = Lectura::query()->validas()->where('ACFI_ID', $acfiId)->where('MTLE_UNIDAD', $unidad)->when($excluir, fn ($q) => $q->where('MTLE_ID', '<>', $excluir));
        $prev = (clone $base)->where('MTLE_FECHA', '<=', $fecha)->orderByDesc('MTLE_FECHA')->orderByDesc('MTLE_ID')->first();
        $next = (clone $base)->where('MTLE_FECHA', '>', $fecha)->orderBy('MTLE_FECHA')->orderBy('MTLE_ID')->first();
        $u = $unidad === 'HORAS' ? 'h' : 'km';
        $confirmada = ! empty($opciones['confirmada']) && in_array($opciones['origen'] ?? 'MANUAL', ['MANUAL', 'OT'], true);
        $tol = (float) config("mantenimiento.tolerancia_retroceso.$unidad", $unidad === 'HORAS' ? 1 : 20);

        if ($prev) {
            $r['anterior'] = ['valor' => $prev->MTLE_VALOR, 'fecha' => $prev->MTLE_FECHA, 'origen' => $prev->MTLE_ORIGEN];
            $txtPrev = ProgramadorServicio::num($prev->MTLE_VALOR).' '.$u.' del '.$prev->MTLE_FECHA->format('d/m/Y');
            if ($v < $prev->MTLE_VALOR - $tol) {
                return $confirmada
                    ? ['mensaje' => 'Cambio o reinicio del medidor confirmado (antes '.$txtPrev.').'] + $r
                    : ['estado' => 'DESCARTADA', 'mensaje' => 'La lectura '.ProgramadorServicio::num($v).' '.$u.' es menor que la anterior ('.$txtPrev.').'] + $r;
            }
            $dias = max(0, $prev->MTLE_FECHA->diffInSeconds($fecha) / 86400);
            $max = (float) config("mantenimiento.uso_maximo_dia.$unidad", 24) * $dias + (float) config("mantenimiento.holgura_salto.$unidad", 24);
            if ($v - $prev->MTLE_VALOR > $max && ! $confirmada) {
                return ['estado' => 'ADVERTENCIA', 'mensaje' => 'Salto raro: '.ProgramadorServicio::num($v - $prev->MTLE_VALOR).' '.$u.' en '.ProgramadorServicio::num($dias).' días (anterior '.$txtPrev.'). Confírmela si es correcta.'] + $r;
            }
        }
        if ($next && $v > $next->MTLE_VALOR + $tol && ! $confirmada) {
            return ['estado' => 'ADVERTENCIA', 'mensaje' => 'Es mayor que una lectura posterior ('.ProgramadorServicio::num($next->MTLE_VALOR).' '.$u.' del '.$next->MTLE_FECHA->format('d/m/Y').').'] + $r;
        }

        return $r;
    }

    /** Acepta una lectura retenida o descartada (la persona confirmó que es correcta). */
    public static function confirmar(int $mtleId): ?Lectura
    {
        $l = Lectura::query()->find($mtleId);
        if (! $l) {
            return null;
        }
        $l->forceFill(['MTLE_ESTADO' => 'VALIDA', 'MTLE_NOTA' => mb_substr('Confirmada por '.(auth()->user()->username ?? 'SISTEMA').'. '.$l->MTLE_NOTA, 0, 300)])->save();
        static::actualizarActual($l->ACFI_ID);
        if (static::$recalcular) {
            ProgramadorServicio::recalcular($l->ACFI_ID);
        }

        return $l;
    }

    /** Quita las lecturas de un registro de origen borrado (viaje, tanqueo…). */
    public static function eliminarPorOrigen(string $origen, int $origenId, ?int $acfiId = null): int
    {
        $q = Lectura::query()->where('MTLE_ORIGEN', strtoupper($origen))->where('MTLE_ORIGENID', $origenId)->when($acfiId, fn ($q) => $q->where('ACFI_ID', $acfiId));
        $equipos = (clone $q)->pluck('ACFI_ID')->unique();
        $n = $q->delete();
        foreach ($equipos as $id) {
            static::actualizarActual($id);
            if (static::$recalcular) {
                ProgramadorServicio::recalcular($id);
            }
        }

        return $n;
    }

    /** Pone en el equipo la lectura válida más reciente. */
    public static function actualizarActual(int $acfiId): void
    {
        $f = ActivoFicha::query()->withoutGlobalScopes()->find($acfiId);
        if (! $f) {
            return;
        }
        $medidor = EquiposServicio::medidor($f);
        $ult = Lectura::query()->validas()->where('ACFI_ID', $acfiId)
            ->when($medidor !== 'NINGUNO', fn ($q) => $q->where('MTLE_UNIDAD', $medidor))
            ->orderByDesc('MTLE_FECHA')->orderByDesc('MTLE_ID')->first();
        DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $acfiId)->update([
            'ACFI_LECTURAACTUAL' => $ult?->MTLE_VALOR,
            'ACFI_FECHALECTURA' => $ult?->MTLE_FECHA,
        ]);
    }

    /**
     * Uso promedio por día (h/día o km/día) con las lecturas válidas de los últimos N días.
     * Null si no hay al menos dos lecturas separadas un día o más.
     */
    public static function promedioDiario(int $acfiId, ?int $dias = null): ?float
    {
        $dias ??= (int) config('mantenimiento.dias_promedio_uso', 90);
        $ult = Lectura::query()->validas()->where('ACFI_ID', $acfiId)->orderByDesc('MTLE_FECHA')->first();
        if (! $ult) {
            return null;
        }
        $desde = $ult->MTLE_FECHA->copy()->subDays($dias);
        $prim = Lectura::query()->validas()->where('ACFI_ID', $acfiId)->where('MTLE_UNIDAD', $ult->MTLE_UNIDAD)
            ->where('MTLE_FECHA', '>=', $desde)->orderBy('MTLE_FECHA')->first();
        if (! $prim || $prim->MTLE_ID === $ult->MTLE_ID) {
            return null;
        }
        $span = $prim->MTLE_FECHA->diffInSeconds($ult->MTLE_FECHA) / 86400;
        if ($span < 1) {
            return null;
        }
        $uso = $ult->MTLE_VALOR - $prim->MTLE_VALOR;

        return $uso > 0 ? round($uso / $span, 4) : 0.0;
    }

    /**
     * Convierte texto a número: «1989», «1.989,5», «1,989.5», «1989,5», «1989 h», «1.989» (miles).
     * Null si no hay un número claro.
     */
    public static function numero($v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return is_finite((float) $v) ? (float) $v : null;
        }
        if (! is_string($v)) {
            return null;
        }
        $s = preg_replace('/[^0-9.,\-]/', '', str_replace(' ', '', trim($v)));
        if ($s === '' || ! preg_match('/\d/', $s) || preg_match('/.-/', $s)) {
            return null;
        }
        $punto = strrpos($s, '.');
        $coma = strrpos($s, ',');
        if ($punto !== false && $coma !== false) {
            $s = $coma > $punto ? str_replace(['.', ','], ['', '.'], $s) : str_replace(',', '', $s);
        } elseif ($coma !== false) {
            $s = preg_match('/^-?\d{1,3}(,\d{3})+$/', $s) && substr_count($s, ',') > 1 ? str_replace(',', '', $s) : str_replace(',', '.', $s);
        } elseif ($punto !== false && (substr_count($s, '.') > 1 || preg_match('/^-?\d{1,3}\.\d{3}$/', $s))) {
            // Formato colombiano de miles: «1.989» = 1989.
            $s = str_replace('.', '', $s);
        }
        if (! is_numeric($s)) {
            return null;
        }

        return (float) $s;
    }

    public static function fecha($fecha): ?Carbon
    {
        if ($fecha === null || $fecha === '') {
            return now();
        }
        try {
            return $fecha instanceof \DateTimeInterface ? Carbon::instance($fecha) : Carbon::parse((string) $fecha);
        } catch (\Throwable $e) {
            return null;
        }
    }

    protected static function aviso(?string $msg): ?Lectura
    {
        static::$ultimoAviso = $msg;
        static::$ultimoEstado = 'ERROR';

        return null;
    }
}

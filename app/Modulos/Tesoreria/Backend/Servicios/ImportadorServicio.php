<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use App\Modulos\Tesoreria\Backend\Modelos\Cuenta;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\LectorArchivo;
use DateTimeInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;

/**
 * Importa un archivo de una fuente (p. ej. el auxiliar contable SAP) a FIN_MOVIMIENTOS.
 *
 *   analizar()  → detecta la hoja y la fila de encabezados y arma el mapeo de columnas (FIFU_COLUMNAS)
 *   importar()  → lee fila por fila, completa Grupo 1..4 con el plan de cuentas, inserta por lotes de 1.000,
 *                 calcula las advertencias y deja la carga activa (la anterior del mismo año/compañía queda «reemplazada»)
 *   reclasificar() → vuelve a aplicar el plan de cuentas a las filas sin clasificar, sin releer el archivo
 *
 * Nunca ejecuta fórmulas ni macros: LectorArchivo solo toma los valores ya calculados.
 */
class ImportadorServicio
{
    public const LOTE = 1000;

    /** Categorías de Grupo 1 que usa el P&G (Config.gs → PYG). */
    public const PYG = [
        'ING_OP' => 'INGRESOS OPERACIONALES',
        'ING_NOOP' => 'INGRESOS NO OPERACIONALES',
        'COSTO_VENTAS' => 'COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS',
        'ADMIN' => 'OPERACIONALES DE ADMINISTRACION',
        'VENTAS' => 'OPERACIONALES DE VENTAS',
        'GASTO_NOOP' => 'GASTOS NO OPERACIONALES',
    ];

    public static function disco()
    {
        return disco_archivos();
    }

    public static function rutaAbsoluta(Carga $carga): string
    {
        return archivo_local($carga->FICA_ARCHIVO);
    }

    public static function normEncabezado(mixed $v): string
    {
        return preg_replace('/\s+/', ' ', mb_strtolower(trim(Str::ascii(str_replace("\u{00A0}", ' ', (string) $v)))));
    }

    /* ───────────────────────────── Análisis ───────────────────────────── */

    /**
     * Detecta hoja, fila de encabezados y mapeo. Si se pasan $hoja / $fila se respetan.
     *
     * @return array{hojas: array, hoja: string, fila: int, encabezados: array, mapeo: array, faltanRequeridos: array, faltanOpcionales: array, sinMapear: array, muestra: array}
     */
    public function analizar(Carga $carga, ?string $hoja = null, ?int $fila = null): array
    {
        $columnas = $carga->fuente->FIFU_COLUMNAS;
        $lector = new LectorArchivo(static::rutaAbsoluta($carga), pathinfo($carga->FICA_NOMBREORIGINAL, PATHINFO_EXTENSION));
        $hojas = $lector->hojas();

        $aceptados = [];
        foreach ($columnas as $c) {
            foreach ($c['encabezados'] as $e) {
                $aceptados[static::normEncabezado($e)] = true;
            }
        }
        $puntuar = function (array $valores) use ($aceptados) {
            $n = 0;
            foreach ($valores as $v) {
                if (is_string($v) && isset($aceptados[static::normEncabezado($v)])) {
                    $n++;
                }
            }

            return $n;
        };

        if (! $hoja) {
            $preferida = $carga->fuente->FIFU_HOJA;
            $orden = $hojas;
            if ($preferida) {
                usort($orden, fn ($a, $b) => (static::normEncabezado($b) === static::normEncabezado($preferida)) <=> (static::normEncabezado($a) === static::normEncabezado($preferida)));
            }
            $mejor = [null, 0, 0];
            foreach ($orden as $h) {
                foreach ($lector->filas($h, 1, 30) as $n => $vals) {
                    $p = $puntuar($vals);
                    if ($p > $mejor[2]) {
                        $mejor = [$h, $n, $p];
                    }
                }
                if ($mejor[2] >= 5 && $mejor[0] === $h) {
                    break; // la hoja preferida (o la primera buena) ya tiene encabezados claros
                }
            }
            $hoja = $mejor[0] ?? ($hojas[0] ?? 'CSV');
            $fila = $fila ?: ($mejor[1] ?: 1);
        }
        if (! in_array($hoja, $hojas, true)) {
            throw new RuntimeException('El archivo no tiene la hoja «'.$hoja.'».');
        }
        if (! $fila) {
            $mejor = [1, 0];
            foreach ($lector->filas($hoja, 1, 30) as $n => $vals) {
                $p = $puntuar($vals);
                if ($p > $mejor[1]) {
                    $mejor = [$n, $p];
                }
            }
            $fila = $mejor[0];
        }

        $encabezados = [];
        $muestra = [];
        foreach ($lector->filas($hoja, $fila, $fila + 5) as $n => $vals) {
            if ($n === $fila) {
                $max = $vals ? max(array_keys($vals)) : -1;
                for ($i = 0; $i <= $max; $i++) {
                    $encabezados[$i] = isset($vals[$i]) ? trim((string) $vals[$i]) : '';
                }
            } else {
                $muestra[$n] = $vals;
            }
        }

        $mapeo = $this->mapear($columnas, $encabezados);
        [$faltanReq, $faltanOpc] = $this->faltantes($columnas, $mapeo);
        $usadas = array_flip(array_values($mapeo));
        $sinMapear = array_values(array_filter($encabezados, fn ($e, $i) => $e !== '' && ! isset($usadas[$i]), ARRAY_FILTER_USE_BOTH));

        return [
            'hojas' => $hojas, 'hoja' => $hoja, 'fila' => $fila, 'encabezados' => $encabezados, 'mapeo' => $mapeo,
            'faltanRequeridos' => $faltanReq, 'faltanOpcionales' => $faltanOpc, 'sinMapear' => $sinMapear,
            'muestra' => array_map(fn ($v) => array_map(fn ($x) => $x instanceof DateTimeInterface ? $x->format('d/m/Y') : $x, $v), $muestra),
        ];
    }

    /** Campo interno → índice de columna del archivo (cada columna se usa una sola vez). */
    public function mapear(array $columnas, array $encabezados): array
    {
        $porNombre = [];
        foreach ($encabezados as $i => $e) {
            $k = static::normEncabezado($e);
            if ($k !== '' && ! isset($porNombre[$k])) {
                $porNombre[$k] = $i;
            }
        }
        $mapeo = [];
        $usadas = [];
        foreach ($columnas as $campo => $c) {
            foreach ($c['encabezados'] as $e) {
                $i = $porNombre[static::normEncabezado($e)] ?? null;
                if ($i !== null && ! isset($usadas[$i])) {
                    $mapeo[$campo] = $i;
                    $usadas[$i] = true;
                    break;
                }
            }
        }

        return $mapeo;
    }

    /** [requeridos que faltan, opcionales con columna propia que faltan] — con etiqueta. «mes» puede salir de la fecha. */
    public function faltantes(array $columnas, array $mapeo): array
    {
        $req = [];
        $opc = [];
        foreach ($columnas as $campo => $c) {
            if (isset($mapeo[$campo])) {
                continue;
            }
            $etq = $c['etiqueta'].' («'.$c['encabezados'][0].'»)';
            if (($c['requerido'] ?? false) && ! ($campo === 'mes' && isset($mapeo['fecha']))) {
                $req[] = $etq;
            } elseif (! empty($c['columna']) || ($c['requerido'] ?? false)) {
                $opc[] = $etq;
            }
        }

        return [$req, $opc];
    }

    /* ───────────────────────────── Importación ───────────────────────────── */

    /**
     * Lee el archivo completo y deja la carga lista. $reemplazar = false en el reproceso de una carga que no es la vigente.
     */
    public function importar(Carga $carga, ?callable $avance = null): Carga
    {
        $t0 = microtime(true);
        $columnas = $carga->fuente->FIFU_COLUMNAS;
        $mapeo = $carga->FICA_MAPEO ?: [];
        $hoja = $carga->FICA_HOJA;
        $filaEnc = (int) $carga->FICA_FILAENCABEZADO;
        [$faltanReq] = $this->faltantes($columnas, $mapeo);
        if ($faltanReq) {
            throw new RuntimeException('Faltan columnas obligatorias: '.implode(', ', $faltanReq).'. Revise la fila de encabezados.');
        }

        $carga->forceFill(['FICA_ESTADO' => in_array($carga->FICA_ESTADO, [Carga::ACTIVA, Carga::REEMPLAZADA], true) ? $carga->FICA_ESTADO : Carga::PROCESANDO, // un reproceso no cambia cuál es la vigente
            'FICA_PROGRESO' => 1, 'FICA_ERROR' => null])->save();
        DB::table('FIN_MOVIMIENTOS')->where('FICA_ID', $carga->FICA_ID)->delete();

        try {
            $lector = new LectorArchivo(static::rutaAbsoluta($carga), pathinfo($carga->FICA_NOMBREORIGINAL, PATHINFO_EXTENSION));
            $encabezados = [];
            foreach ($lector->filas($hoja, $filaEnc, $filaEnc) as $vals) {
                foreach ($vals as $i => $v) {
                    $encabezados[$i] = trim((string) $v);
                }
            }
            $estimado = max(1, $this->filasEstimadas($carga, $hoja) - $filaEnc);

            $plan = Cuenta::where('FICU_ACTIVO', true)->get(['FICU_CUENTA', 'FICU_GRUPO1', 'FICU_GRUPO2', 'FICU_GRUPO3', 'FICU_GRUPO4'])
                ->keyBy('FICU_CUENTA')->map(fn ($c) => [$c->FICU_GRUPO1, $c->FICU_GRUPO2, $c->FICU_GRUPO3, $c->FICU_GRUPO4])->all();

            // Índice → [campo, columna destino, tipo, clave en FIMO_EXTRA]
            $plano = [];
            foreach ($mapeo as $campo => $i) {
                $c = $columnas[$campo] ?? null;
                if ($c) {
                    $plano[$i] = [$campo, $c['columna'] ?? null, $c['tipo'] ?? 'texto', $c['encabezados'][0]];
                }
            }
            foreach ($encabezados as $i => $e) {
                if (! isset($plano[$i]) && $e !== '') {
                    $plano[$i] = [null, null, 'auto', $e];
                }
            }
            $largos = ['FIMO_CUENTA' => 20, 'FIMO_NIT' => 30, 'FIMO_MESNOMBRE' => 30, 'FIMO_PROYECTO' => 120, 'FIMO_SUCURSAL' => 120, 'FIMO_CIUDAD' => 120,
                'FIMO_GRUPO1' => 120, 'FIMO_GRUPO2' => 120, 'FIMO_GRUPO3' => 120, 'FIMO_GRUPO4' => 120, 'FIMO_UNIDAD' => 160];

            $lote = [];
            $filas = 0;
            $anio = (int) $carga->FICA_ANIO;
            foreach ($lector->filas($hoja, $filaEnc + 1) as $n => $vals) {
                $r = [
                    'FICA_ID' => $carga->FICA_ID, 'FIMO_FILA' => $n, 'FIMO_ANIO' => $anio, 'FIMO_CUENTA' => null, 'FIMO_NOMBRECUENTA' => null,
                    'FIMO_TERCERO' => null, 'FIMO_NIT' => null, 'FIMO_FECHA' => null, 'FIMO_MES' => null, 'FIMO_MESNOMBRE' => null,
                    'FIMO_PROYECTO' => null, 'FIMO_CLIENTE' => null, 'FIMO_CONTRATO' => null, 'FIMO_SUCURSAL' => null, 'FIMO_CIUDAD' => null,
                    'FIMO_UNIDAD' => null, 'FIMO_GRUPO1' => null, 'FIMO_GRUPO2' => null, 'FIMO_GRUPO3' => null, 'FIMO_GRUPO4' => null,
                    'FIMO_ENPYG' => false, 'FIMO_DEBITO' => 0, 'FIMO_CREDITO' => 0, 'FIMO_SALDO' => 0,
                ];
                $extra = [];
                foreach ($vals as $i => $v) {
                    if (! isset($plano[$i])) {
                        continue;
                    }
                    [$campo, $col, $tipo, $claveExtra] = $plano[$i];
                    $valor = match ($tipo) {
                        'numero' => static::numero($v),
                        'fecha' => static::fecha($v),
                        'texto' => static::texto($v),
                        default => $v instanceof DateTimeInterface ? $v->format('Y-m-d') : (is_string($v) ? MovimientosServicio::norm($v) : $v),
                    };
                    if ($col) {
                        $r[$col] = $valor;
                    } elseif ($valor !== null && $valor !== '') {
                        $extra[$claveExtra] = $valor;
                    }
                }
                foreach ($largos as $c => $max) {
                    if (is_string($r[$c]) && mb_strlen($r[$c]) > $max) {
                        $r[$c] = mb_substr($r[$c], 0, $max);
                    }
                }
                foreach (['FIMO_NOMBRECUENTA', 'FIMO_TERCERO', 'FIMO_CLIENTE', 'FIMO_CONTRATO'] as $c) {
                    if (is_string($r[$c]) && mb_strlen($r[$c]) > 200) {
                        $r[$c] = mb_substr($r[$c], 0, 200);
                    }
                }

                // Mes: de la columna «mes» (como el Apps Script); si el archivo no la trae, de la fecha.
                if (isset($mapeo['mes'])) {
                    $r['FIMO_MES'] = MovimientosServicio::mesNumero($r['FIMO_MESNOMBRE']);
                } elseif ($r['FIMO_FECHA']) {
                    $r['FIMO_MES'] = (int) substr($r['FIMO_FECHA'], 5, 2);
                    $r['FIMO_MESNOMBRE'] = MovimientosServicio::MESES[$r['FIMO_MES'] - 1];
                }

                $this->clasificar($r, $plan);
                $r['FIMO_EXTRA'] = $extra ? json_encode($extra, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) : null;
                $lote[] = $r;
                $filas++;
                if (count($lote) >= self::LOTE) {
                    DB::table('FIN_MOVIMIENTOS')->insert($lote);
                    $lote = [];
                    $pct = min(95, 2 + (int) (93 * $filas / $estimado));
                    $carga->forceFill(['FICA_PROGRESO' => $pct])->saveQuietly();
                    $avance && $avance($pct, $filas);
                }
            }
            if ($lote) {
                DB::table('FIN_MOVIMIENTOS')->insert($lote);
            }
            if ($filas === 0) {
                throw new RuntimeException('La hoja «'.$hoja.'» no tiene filas de datos debajo de los encabezados (fila '.$filaEnc.').');
            }

            $this->cerrar($carga, $filas, microtime(true) - $t0);
        } catch (Throwable $e) {
            DB::table('FIN_MOVIMIENTOS')->where('FICA_ID', $carga->FICA_ID)->delete();
            $carga->forceFill(['FICA_ESTADO' => Carga::ERROR, 'FICA_ACTIVA' => false, 'FICA_PROGRESO' => 100,
                // Auditoría 2026-12: clase exacta (QueryException también es RuntimeException); el detalle queda en el log de abajo.
                'FICA_ERROR' => get_class($e) === RuntimeException::class ? $e->getMessage() : 'No se pudo leer el archivo. Verifique que sea un Excel o CSV válido; si sigue fallando, avise a TIC.'])->save();
            Log::error('Tesorería: error importando la carga '.$carga->FICA_ID, ['error' => $e->getMessage(), 'trace' => $e->getTraceAsString()]);
            throw $e;
        }

        return $carga->refresh();
    }

    /**
     * Grupo 1..4: si viene vacío o con error (#N/A), se toma del plan de cuentas.
     * FIMO_ENPYG = la fila la habría procesado el Apps Script (traía Grupo 1, aunque fuera #N/A) o se clasificó con el plan.
     */
    protected function clasificar(array &$r, array $plan): void
    {
        $g1 = $r['FIMO_GRUPO1'];
        $error = $g1 !== null && str_starts_with($g1, '#');
        foreach (['FIMO_GRUPO1', 'FIMO_GRUPO2', 'FIMO_GRUPO3', 'FIMO_GRUPO4'] as $c) {
            if ($r[$c] !== null && str_starts_with($r[$c], '#')) {
                $r[$c] = null;
            }
        }
        if ($g1 !== null && ! $error) {
            $r['FIMO_ENPYG'] = true;

            return;
        }
        $p = $r['FIMO_CUENTA'] !== null ? ($plan[$r['FIMO_CUENTA']] ?? null) : null;
        if ($p && $p[0]) {
            [$r['FIMO_GRUPO1'], $r['FIMO_GRUPO2'], $r['FIMO_GRUPO3'], $r['FIMO_GRUPO4']] = [$p[0], $r['FIMO_GRUPO2'] ?? $p[1], $r['FIMO_GRUPO3'] ?? $p[2], $r['FIMO_GRUPO4'] ?? $p[3]];
            $r['FIMO_ENPYG'] = true;
        } else {
            $r['FIMO_ENPYG'] = $error;
        }
    }

    /** Calcula el resumen y las advertencias, y activa la carga (reemplazando a la anterior). */
    public function cerrar(Carga $carga, ?int $filas = null, ?float $segundos = null): void
    {
        $id = $carga->FICA_ID;
        $q = fn () => DB::table('FIN_MOVIMIENTOS')->where('FICA_ID', $id);
        $filas ??= $q()->count();
        $utiles = $q()->where('FIMO_ENPYG', true)->count();
        $porMes = $q()->where('FIMO_ENPYG', true)->whereNotNull('FIMO_MES')
            ->selectRaw('"FIMO_MES" as mes, count(*) as filas, sum(case when "FIMO_GRUPO1" = ? then "FIMO_SALDO" else 0 end) as ingresos', [self::PYG['ING_OP']])
            ->groupBy('FIMO_MES')->orderBy('FIMO_MES')->get();
        $meses = $porMes->pluck('mes')->map(fn ($m) => (int) $m)->all();
        $nombre = fn ($m) => MovimientosServicio::mesNombre((int) $m, false);

        $adv = [];
        // Cuentas sin clasificar (incluye #N/A): no suman en el P&G.
        $sinClasificar = $q()->whereNull('FIMO_GRUPO1')
            ->where(fn ($w) => $w->where('FIMO_ENPYG', true)->orWhere('FIMO_CUENTA', '~', '^[4-7]'))
            ->selectRaw('"FIMO_CUENTA" as cuenta, max("FIMO_NOMBRECUENTA") as nombre, count(*) as filas, sum("FIMO_SALDO") as saldo, min("FIMO_FILA") as fila')
            ->groupBy('FIMO_CUENTA')->orderByDesc('filas')->get();
        if ($sinClasificar->isNotEmpty()) {
            $n = $sinClasificar->sum('filas');
            $lista = $sinClasificar->take(8)->map(fn ($c) => $c->cuenta ? $c->cuenta.($c->nombre ? ' '.$c->nombre : '') : 'sin cuenta contable (fila '.$c->fila.')')->implode('; ');
            $adv[] = $sinClasificar->count().' cuenta(s) sin clasificar ('.self::miles($n).' fila(s) con Grupo 1 vacío o #N/A que no suman en el P&G): '.$lista.($sinClasificar->count() > 8 ? '…' : '').'. Clasifíquelas en «Plan de cuentas» y reprocese.';
        }
        $sinMes = $q()->where('FIMO_ENPYG', true)->whereNull('FIMO_MES')->count();
        if ($sinMes) {
            $ej = $q()->where('FIMO_ENPYG', true)->whereNull('FIMO_MES')->orderBy('FIMO_FILA')->limit(5)->pluck('FIMO_FILA')->implode(', ');
            $adv[] = self::miles($sinMes).' fila(s) del P&G sin mes reconocido en la columna «mes» (filas '.$ej.($sinMes > 5 ? '…' : '').'): no aparecen en el P&G mensual, pero sí en los totales por cliente y contrato (igual que en la hoja).';
        }
        // Meses con datos parciales: muchas menos filas que la mediana de los demás meses.
        if ($porMes->count() >= 2) {
            $conteos = $porMes->pluck('filas')->map(fn ($x) => (int) $x)->sort()->values();
            $mediana = $conteos[intdiv($conteos->count(), 2)];
            $parciales = $porMes->filter(fn ($m) => $m->filas < 0.3 * $mediana);
            if ($parciales->isNotEmpty()) {
                $adv[] = 'Mes(es) con datos parciales comparados con los demás (mediana '.self::miles($mediana).' filas por mes): '
                    .$parciales->map(fn ($m) => $nombre($m->mes).' ('.self::miles($m->filas).' filas)')->implode(', ')
                    .'. El tablero los incluye como en la hoja original; use el filtro de meses para dejarlos por fuera.';
            }
            $huecos = array_values(array_diff(range(min($meses), max($meses)), $meses));
            if ($huecos) {
                $adv[] = 'No hay datos de '.implode(', ', array_map($nombre, $huecos)).' entre '.$nombre(min($meses)).' y '.$nombre(max($meses)).'.';
            }
        }
        $otros = $q()->where('FIMO_ENPYG', true)->whereNotNull('FIMO_GRUPO1')->whereNotIn('FIMO_GRUPO1', array_values(self::PYG))
            ->selectRaw('"FIMO_GRUPO1" as g, count(*) as n')->groupBy('FIMO_GRUPO1')->get();
        if ($otros->isNotEmpty()) {
            $adv[] = 'Valores de Grupo 1 que no son categorías del P&G (no suman): '.$otros->map(fn ($o) => '«'.$o->g.'» ('.self::miles($o->n).')')->implode(', ').'.';
        }
        [, $faltanOpc] = $this->faltantes($carga->fuente->FIFU_COLUMNAS, $carga->FICA_MAPEO ?: []);
        if ($faltanOpc) {
            $adv[] = 'El archivo no trae estas columnas (quedan vacías): '.implode(', ', $faltanOpc).'.';
        }
        if (! isset(($carga->FICA_MAPEO ?: [])['mes'])) {
            $adv[] = 'El archivo no trae la columna «mes»: el mes se tomó de la fecha de contabilización.';
        }
        $iguales = Carga::where('FICA_HASH', $carga->FICA_HASH)->where('FICA_ID', '<>', $id)->whereIn('FICA_ESTADO', [Carga::ACTIVA, Carga::REEMPLAZADA])->pluck('FICA_ID');
        if ($iguales->isNotEmpty()) {
            $adv[] = 'Este mismo archivo ya se había cargado (carga #'.$iguales->implode(', #').').';
        }
        if ($utiles === 0) {
            $adv[] = 'Ninguna fila tiene Grupo 1: el tablero quedará vacío. Revise el mapeo o el plan de cuentas.';
        }

        $resumen = [
            'porMes' => $porMes->map(fn ($m) => ['mes' => (int) $m->mes, 'filas' => (int) $m->filas, 'ingresos' => (float) $m->ingresos])->values()->all(),
            'sinClasificar' => $sinClasificar->map(fn ($c) => ['cuenta' => $c->cuenta, 'nombre' => $c->nombre, 'filas' => (int) $c->filas, 'saldo' => (float) $c->saldo, 'fila' => (int) $c->fila])->values()->all(),
            'sinMes' => $sinMes,
            'segundos' => $segundos !== null ? round($segundos, 1) : (($carga->FICA_RESUMEN ?? [])['segundos'] ?? null),
        ];

        DB::transaction(function () use ($carga, $filas, $utiles, $meses, $adv, $resumen) {
            $activar = $carga->FICA_ESTADO !== Carga::REEMPLAZADA;
            if ($activar) {
                $this->desactivarOtras($carga);
            }
            $carga->forceFill([
                'FICA_FILAS' => $filas, 'FICA_FILASUTILES' => $utiles, 'FICA_MESES' => $meses, 'FICA_ADVERTENCIAS' => $adv,
                'FICA_RESUMEN' => $resumen, 'FICA_PROGRESO' => 100, 'FICA_ERROR' => null,
                'FICA_ESTADO' => $activar ? Carga::ACTIVA : Carga::REEMPLAZADA, 'FICA_ACTIVA' => $activar,
            ]);
            $carga->FICA_FECHAMODIFICADO = now(); // cambia la llave de caché del tablero
            $carga->save();
        });
    }

    /** Las otras cargas vigentes de la misma fuente + año + compañía pasan a «reemplazada». */
    public function desactivarOtras(Carga $carga): void
    {
        Carga::where('FIFU_ID', $carga->FIFU_ID)->where('FICA_ANIO', $carga->FICA_ANIO)
            ->where(fn ($q) => $carga->FICA_COMPANIA === null ? $q->whereNull('FICA_COMPANIA') : $q->where('FICA_COMPANIA', $carga->FICA_COMPANIA))
            ->where('FICA_ID', '<>', $carga->FICA_ID)->where('FICA_ACTIVA', true)
            ->update(['FICA_ACTIVA' => false, 'FICA_ESTADO' => Carga::REEMPLAZADA, 'FICA_FECHAMODIFICADO' => now(),
                'FICA_MODIFICADOPOR' => auth()->user()->username ?? 'SYSTEM']);
    }

    /** Aplica el plan de cuentas a las filas sin Grupo 1 de una carga (sin releer el archivo). Devuelve filas clasificadas. */
    public function reclasificar(Carga $carga): int
    {
        $n = DB::update('UPDATE "FIN_MOVIMIENTOS" m SET "FIMO_GRUPO1" = c."FICU_GRUPO1",
                "FIMO_GRUPO2" = COALESCE(m."FIMO_GRUPO2", c."FICU_GRUPO2"), "FIMO_GRUPO3" = COALESCE(m."FIMO_GRUPO3", c."FICU_GRUPO3"),
                "FIMO_GRUPO4" = COALESCE(m."FIMO_GRUPO4", c."FICU_GRUPO4"), "FIMO_ENPYG" = true
            FROM "FIN_CUENTAS" c
            WHERE m."FICA_ID" = ? AND m."FIMO_GRUPO1" IS NULL AND c."FICU_CUENTA" = m."FIMO_CUENTA"
              AND c."FICU_ACTIVO" = true AND c."FICU_FECHAELIMINADO" IS NULL AND c."FICU_GRUPO1" IS NOT NULL', [$carga->FICA_ID]);
        $this->cerrar($carga);

        return $n;
    }

    /** Filas aproximadas de la hoja (para la barra de avance). */
    protected function filasEstimadas(Carga $carga, string $hoja): int
    {
        $ruta = static::rutaAbsoluta($carga);
        try {
            $n = (new LectorArchivo($ruta, pathinfo($carga->FICA_NOMBREORIGINAL, PATHINFO_EXTENSION)))->filasDeclaradas($hoja);
            if ($n) {
                return $n;
            }
        } catch (Throwable) {
            // sin estimado
        }

        return max(1000, (int) (filesize($ruta) / 400));
    }

    /* ───────────────────────────── Conversión de celdas ───────────────────────────── */

    public static function texto(mixed $v): ?string
    {
        if ($v instanceof DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        if (is_bool($v)) {
            return $v ? 'VERDADERO' : 'FALSO';
        }

        return MovimientosServicio::norm($v);
    }

    /** Number(x) || 0 del Apps Script, tolerando textos con separadores de miles (CSV en formato colombiano). */
    public static function numero(mixed $v): float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        if ($v === null || is_bool($v) || $v instanceof DateTimeInterface) {
            return 0.0;
        }
        $s = preg_replace('/[\s$\x{00A0}]/u', '', (string) $v);
        if ($s === '' || str_starts_with($s, '#')) {
            return 0.0;
        }
        $neg = false;
        if (preg_match('/^\((.*)\)$/', $s, $m)) {
            $s = $m[1];
            $neg = true;
        }
        if (str_contains($s, ',') && str_contains($s, '.')) {
            $s = strrpos($s, ',') > strrpos($s, '.') ? str_replace(['.', ','], ['', '.'], $s) : str_replace(',', '', $s);
        } elseif (str_contains($s, ',')) {
            $s = preg_match('/^-?\d{1,3}(,\d{3})+$/', $s) ? str_replace(',', '', $s) : str_replace(',', '.', $s);
        } elseif (preg_match('/^-?\d{1,3}(\.\d{3})+$/', $s)) { // 1.234 o 1.234.567 = miles (formato colombiano)
            $s = str_replace('.', '', $s);
        }

        return is_numeric($s) ? ($neg ? -1 : 1) * (float) $s : 0.0;
    }

    public static function fecha(mixed $v): ?string
    {
        if ($v instanceof DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        if (is_int($v) || is_float($v)) {
            return LectorArchivo::fechaDeSerial((float) $v)?->format('Y-m-d');
        }
        $s = MovimientosServicio::norm($v);
        if (! $s) {
            return null;
        }
        foreach (['d/m/Y', 'd/m/Y H:i:s', 'Y-m-d', 'Y-m-d H:i:s', 'd-m-Y', 'm/d/Y'] as $f) {
            $d = \DateTime::createFromFormat('!'.$f, $s);
            if ($d && $d->format($f) === $s) {
                return $d->format('Y-m-d');
            }
        }

        return null;
    }

    public static function miles(int|float $n): string
    {
        return number_format($n, 0, ',', '.');
    }
}

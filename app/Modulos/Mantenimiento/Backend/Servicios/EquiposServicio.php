<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Activos\Backend\Modelos\ActivoGrupo;
use App\Modulos\Mantenimiento\Backend\Modelos\Alias;
use App\Modulos\Mantenimiento\Backend\Modelos\Especificacion;
use App\Modulos\Mantenimiento\Backend\Modelos\Tipo;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Equipos de mantenimiento = ACTIVOS_FICHAS (un solo inventario). Registro rápido con
 * código autogenerado por el prefijo del tipo (GUA-01…), especificaciones, padre,
 * lectura actual y la biblioteca de planes aplicada; y el enlace con los catálogos
 * de la operación (embarcación E001, VEHI_ID, placa del montacargas…) vía MTTO_ALIAS.
 */
class EquiposServicio
{
    public const MEDIDORES = ['HORAS', 'KM', 'NINGUNO'];

    public const ESTADOS_OPERATIVOS = ['OPERATIVO', 'EN MANTENIMIENTO', 'FUERA DE SERVICIO'];

    /** Equipo enlazado a un código de un catálogo operativo, o null. */
    public static function porAlias(string $origen, string $valor): ?int
    {
        $id = Alias::query()->where('MTAL_ORIGEN', strtoupper(trim($origen)))->where('MTAL_VALOR', static::normalizarAlias($valor))->value('ACFI_ID');

        return $id ? (int) $id : null;
    }

    /** Enlaza (o re-enlaza) un código operativo con el equipo. */
    public static function enlazar($origen, $valor, $acfiId): Alias
    {
        $origen = strtoupper(trim((string) $origen));
        abort_unless(in_array($origen, Alias::ORIGENES, true), 422, 'Origen de alias no válido: '.$origen);

        return Alias::query()->updateOrCreate(
            ['MTAL_ORIGEN' => $origen, 'MTAL_VALOR' => static::normalizarAlias((string) $valor)],
            ['ACFI_ID' => (int) $acfiId]
        );
    }

    public static function normalizarAlias(string $valor): string
    {
        return mb_strtoupper(trim($valor));
    }

    /** Medidor del equipo: el propio, o el del tipo, o el del grupo; NINGUNO si no hay. */
    public static function medidor(ActivoFicha $f): string
    {
        if (in_array($f->ACFI_MEDIDOR, static::MEDIDORES, true)) {
            return $f->ACFI_MEDIDOR;
        }
        if ($f->MTTI_ID) {
            $m = Tipo::query()->withTrashed()->where('MTTI_ID', $f->MTTI_ID)->value('MTTI_MEDIDOR');
            if (in_array($m, static::MEDIDORES, true)) {
                return $m;
            }
        }
        if ($f->ACGR_ID) {
            $m = DB::table('ACTIVOS_GRUPOS')->where('ACGR_ID', $f->ACGR_ID)->value('ACGR_MEDIDOR');
            if (in_array($m, static::MEDIDORES, true)) {
                return $m;
            }
        }

        return 'NINGUNO';
    }

    /**
     * Registro rápido de un equipo.
     *
     * $datos (todo opcional salvo el tipo):
     *  mtti_id | tipo (clave), codigo, nombre, acgr_id, empl_id, padre_id, terc_id, aclo_id, prov_id,
     *  marca, modelo, serial, fecha_compra, precio_compra, vida_util, medidor, estado_operativo, observaciones,
     *  lectura, fecha_lectura, especificaciones [clave => valor], ultimos [plantillaId => [fecha, lectura]],
     *  alias [[origen, valor]], aplicar_biblioteca (true).
     */
    public static function crear(array $datos): ActivoFicha
    {
        $tipo = static::tipoDe($datos);

        return DB::transaction(function () use ($datos, $tipo) {
            $grupo = $datos['acgr_id'] ?? $tipo?->ACGR_ID ?? static::grupoPorDefecto($tipo);
            $codigo = trim((string) ($datos['codigo'] ?? '')) ?: static::siguienteCodigo($tipo?->MTTI_PREFIJO ?? 'EQ');
            $nombre = trim((string) ($datos['nombre'] ?? $datos['descripcion'] ?? '')) ?: (($tipo?->MTTI_NOMBRE ?? 'Equipo').' '.$codigo);
            $medidor = isset($datos['medidor']) && in_array(strtoupper($datos['medidor']), static::MEDIDORES, true) ? strtoupper($datos['medidor']) : null;

            $f = new ActivoFicha;
            $f->forceFill(array_filter([
                'ACFI_CODIGO' => mb_substr(mb_strtoupper($codigo), 0, 20),
                'ACFI_DESCRIPCION' => mb_substr(mb_strtoupper($nombre), 0, 100),
                'ACFI_SERIAL' => static::texto($datos['serial'] ?? null, 50),
                'ACFI_MARCA' => static::texto($datos['marca'] ?? null, 50),
                'ACFI_MODELO' => static::texto($datos['modelo'] ?? null, 50),
                'ACFI_FECHACOMPRA' => $datos['fecha_compra'] ?? null,
                'ACFI_PRECIOCOMPRA' => isset($datos['precio_compra']) && is_numeric($datos['precio_compra']) ? (int) $datos['precio_compra'] : null,
                'ACFI_VIDAUTIL' => $datos['vida_util'] ?? $tipo?->MTTI_VIDAUTIL,
                'ACFI_OBSERVACIONES' => static::texto($datos['observaciones'] ?? null, 300),
                'ACFI_ESTADO' => 'ACTIVO',
                'EMPL_ID' => $datos['empl_id'] ?? static::empleadorPorDefecto(),
                'ACGR_ID' => $grupo,
                'PROV_ID' => $datos['prov_id'] ?? null,
                'ACLO_ID' => $datos['aclo_id'] ?? null,
                'TERC_ID' => $datos['terc_id'] ?? null,
                'ACFI_PADRE_ID' => $datos['padre_id'] ?? null,
                'MTTI_ID' => $tipo?->MTTI_ID,
                'ACFI_MEDIDOR' => $medidor,
                'ACFI_ESTADOOPERATIVO' => in_array($datos['estado_operativo'] ?? null, static::ESTADOS_OPERATIVOS, true) ? $datos['estado_operativo'] : 'OPERATIVO',
            ], fn ($v) => $v !== null && $v !== ''));
            $f->save();

            static::guardarEspecificaciones($f, $datos['especificaciones'] ?? []);
            foreach ($datos['alias'] ?? [] as $a) {
                [$o, $v] = array_values((array) $a) + [null, null];
                if ($o && $v !== null && $v !== '') {
                    static::enlazar($o, $v, $f->ACFI_ID);
                }
            }

            $lectura = LecturasServicio::numero($datos['lectura'] ?? null);
            if ($lectura !== null && static::medidor($f) !== 'NINGUNO') {
                LecturasServicio::registrar($f->ACFI_ID, $lectura, $datos['fecha_lectura'] ?? null, 'MANUAL', null, null, ['recalcular' => false, 'confirmada' => true, 'nota' => 'Lectura inicial al registrar el equipo']);
                $f->refresh();
            }

            if (($datos['aplicar_biblioteca'] ?? true) && $tipo) {
                BibliotecaServicio::aplicar($f, $tipo->MTTI_ID, $datos['ultimos'] ?? []);
            }
            ProgramadorServicio::recalcular($f->ACFI_ID);

            return $f->refresh();
        });
    }

    /**
     * Crea N unidades iguales con códigos seguidos (10 guadañas GUA-01…GUA-10).
     * El nombre lleva el código al final si no trae «{n}».
     */
    public static function crearVarios(array $datos, int $cantidad): Collection
    {
        $cantidad = max(1, min($cantidad, 200));
        $tipo = static::tipoDe($datos);
        $base = trim((string) ($datos['nombre'] ?? '')) ?: ($tipo?->MTTI_NOMBRE ?? 'Equipo');
        $r = collect();
        for ($i = 1; $i <= $cantidad; $i++) {
            $codigo = static::siguienteCodigo($tipo?->MTTI_PREFIJO ?? 'EQ');
            $nombre = str_contains($base, '{n}') ? str_replace('{n}', (string) $i, $base) : $base.' '.$codigo;
            $r->push(static::crear(['codigo' => $codigo, 'nombre' => $nombre] + $datos));
        }

        return $r;
    }

    /** Siguiente código libre con el prefijo: GUA-01, GUA-02… (3 dígitos después de 99). */
    public static function siguienteCodigo(string $prefijo): string
    {
        $prefijo = mb_strtoupper(trim($prefijo)) ?: 'EQ';
        $max = ActivoFicha::withTrashed()->where('ACFI_CODIGO', 'like', $prefijo.'-%')->pluck('ACFI_CODIGO')
            ->map(fn ($c) => preg_match('/^'.preg_quote($prefijo, '/').'-(\d+)$/', $c, $m) ? (int) $m[1] : 0)->max() ?? 0;
        $n = $max + 1;
        do {
            $codigo = $prefijo.'-'.str_pad((string) $n++, 2, '0', STR_PAD_LEFT);
        } while (ActivoFicha::withTrashed()->where('ACFI_CODIGO', $codigo)->exists());

        return $codigo;
    }

    /** Guarda las especificaciones: columnas propias y el resto en MTES_DATOS. */
    public static function guardarEspecificaciones(ActivoFicha $f, array $especificaciones): ?Especificacion
    {
        $especificaciones = array_filter($especificaciones, fn ($v) => $v !== null && $v !== '');
        if (! $especificaciones) {
            return $f->especificacionMantenimiento()->first();
        }
        $e = Especificacion::query()->withTrashed()->firstOrNew(['ACFI_ID' => $f->ACFI_ID]);
        $datos = $e->MTES_DATOS ?? [];
        foreach ($especificaciones as $clave => $valor) {
            $col = Especificacion::COLUMNAS[$clave] ?? null;
            if ($col) {
                $e->{$col} = $col === 'MTES_ANIO' ? (is_numeric($valor) ? (int) $valor : null) : mb_substr(mb_strtoupper((string) $valor), 0, 60);
            } else {
                $datos[$clave] = is_scalar($valor) ? (string) $valor : $valor;
            }
        }
        $e->MTES_DATOS = $datos ?: null;
        $e->MTES_FECHAELIMINADO = null;
        $e->save();

        return $e;
    }

    /** Cambia el estado operativo (OPERATIVO | EN MANTENIMIENTO | FUERA DE SERVICIO). */
    public static function cambiarEstado(int $acfiId, string $estado): void
    {
        $estado = strtoupper($estado);
        abort_unless(in_array($estado, static::ESTADOS_OPERATIVOS, true), 422, 'Estado operativo no válido.');
        DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $acfiId)->update([
            'ACFI_ESTADOOPERATIVO' => $estado, 'ACFI_MODIFICADOPOR' => auth()->user()->username ?? 'SISTEMA', 'ACFI_FECHAMODIFICADO' => now(),
        ]);
    }

    /**
     * Grupos de activos de tecnología (ACGR_TECNOLOGIA). Sus equipos (computadores, impresoras, servidores…) y su
     * mantenimiento viven solo en Tecnología › Infraestructura (Inventario TI); el módulo Mantenimiento no los toca.
     *
     * @return int[]
     */
    public static function gruposTecnologia(): array
    {
        return array_map('intval', DB::table('ACTIVOS_GRUPOS')->where('ACGR_TECNOLOGIA', true)->pluck('ACGR_ID')->all());
    }

    /** Deja fuera de la consulta los equipos de grupos de tecnología ($col = columna ACGR_ID; los sin grupo sí entran). */
    public static function sinTecnologia($q, string $col = 'ACGR_ID')
    {
        $ti = static::gruposTecnologia();

        return $ti ? $q->where(fn ($w) => $w->whereNull($col)->orWhereNotIn($col, $ti)) : $q;
    }

    /** Consulta base de equipos de mantenimiento (con tipo o en un grupo con medidor o con planes), sin los de TI. */
    public static function consulta()
    {
        return ActivoFicha::query()->where('ACFI_ESTADO', '<>', 'BAJA')->where(fn ($q) => static::sinTecnologia($q))
            ->where(fn ($q) => $q->whereNotNull('MTTI_ID')
                ->orWhereIn('ACFI_ID', DB::table('MTTO_PLANES')->whereNotNull('ACFI_ID')->whereNull('MTPL_FECHAELIMINADO')->select('ACFI_ID')));
    }

    protected static function tipoDe(array $datos): ?Tipo
    {
        if (! empty($datos['mtti_id'])) {
            return Tipo::query()->find($datos['mtti_id']);
        }
        if (! empty($datos['tipo'])) {
            return Tipo::porClave((string) $datos['tipo']);
        }

        return null;
    }

    protected static function grupoPorDefecto(?Tipo $tipo): int
    {
        $desc = match ($tipo?->MTTI_MEDIDOR) {
            'KM' => 'VEHICULOS',
            'HORAS' => 'MAQUINARIA AGRICOLA',
            default => 'INSTALACIONES',
        };

        return (int) (ActivoGrupo::query()->where('ACGR_DESCRIPCION', $desc)->value('ACGR_ID') ?? ActivoGrupo::query()->orderBy('ACGR_ID')->value('ACGR_ID'));
    }

    protected static function empleadorPorDefecto(): ?int
    {
        $u = auth()->user();
        if ($u && method_exists($u, 'empleadores')) {
            try {
                $id = $u->empleadores()->value('EMPLEADORES.EMPL_ID');
                if ($id) {
                    return (int) $id;
                }
            } catch (\Throwable $e) {
                // sin empleador asociado: se usa el primero
            }
        }
        $id = DB::table('EMPLEADORES')->orderBy('EMPL_ID')->value('EMPL_ID');

        return $id ? (int) $id : null;
    }

    protected static function texto($v, int $max): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : mb_substr(mb_strtoupper($v), 0, $max);
    }
}

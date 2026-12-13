<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios\Fuentes;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajo;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvial;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvialIndisponibilidad;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\LecturasServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use App\Modulos\Transporte\Backend\Modelos\Incidente;
use App\Modulos\Transporte\Backend\Modelos\Preoperacional;
use App\Modulos\Transporte\Backend\Modelos\Tanqueo;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Fuentes de uso (M2): convierte lo que pasa en la operación en lecturas de horómetro/odómetro
 * y en órdenes de trabajo correctivas del maestro de mantenimiento.
 *
 * Reglas:
 *  - Nunca rompe el guardado operativo: todo corre en un punto de guardado (savepoint) dentro de
 *    try/catch y los errores solo se registran en el log (canal por defecto, prefijo «Mantenimiento»).
 *  - Idempotente: las lecturas se identifican por (origen, id de origen, equipo) (Lecturas::registrar
 *    actualiza en vez de duplicar) y las OT por (ORTR_ORIGEN, ORTR_ORIGENID), incluso si se borraron.
 *  - El equipo se resuelve por el enlace (MTTO_ALIAS o VEHICULOS.ACFI_ID/APUNTAMIENTOS.ACFI_ID).
 *    Sin enlace no se hace nada.
 */
class Fuentes
{
    /** Apagar para pruebas o cargas que no deban disparar los ganchos. */
    public static bool $activo = true;

    /** Ítems del checklist de montacargas que paran el equipo (prioridad ALTA). */
    public const CHECKLIST_CRITICOS = ['PREO_FRENO', 'PREO_INTERRUPTOR', 'PREO_FUGAGAS', 'PREO_SISTEMADIR', 'PREO_MASTIL', 'PREO_HORQUILLAS', 'PREO_EXTINTOR'];

    /** Tipos de incidente de transporte que siempre son daño del vehículo. */
    public const INCIDENTES_MECANICOS = ['DAÑO MECANICO', 'DANO MECANICO', 'FALLA DE FRENOS', 'PINCHAZO'];

    /** Tipos de incidente que dañan el vehículo cuando la gravedad no es LEVE. */
    public const INCIDENTES_DANO = ['CHOQUE', 'COLISION', 'VOLCAMIENTO', 'INCENDIO'];

    protected static ?bool $disponible = null;

    protected static array $cacheTramites = [];

    /* =====================================================================
       Infraestructura común
       ===================================================================== */

    /** ¿Están las tablas y servicios del núcleo (M1)? */
    public static function disponible(): bool
    {
        if (! static::$activo) {
            return false;
        }
        if (static::$disponible === null) {
            try {
                static::$disponible = class_exists(LecturasServicio::class) && class_exists(EquiposServicio::class) && class_exists(ProgramadorServicio::class)
                    && Schema::hasTable('MTTO_LECTURAS') && Schema::hasTable('MTTO_ALIAS');
            } catch (\Throwable $e) {
                static::$disponible = false;
            }
        }

        return static::$disponible;
    }

    /** Reinicia las cachés (pruebas). */
    public static function reiniciar(): void
    {
        static::$disponible = null;
        static::$cacheTramites = [];
    }

    /**
     * Ejecuta un gancho sin afectar el guardado operativo: savepoint + try/catch + log.
     */
    public static function seguro(string $que, callable $fn)
    {
        if (! static::disponible()) {
            return null;
        }
        try {
            return DB::transaction(fn () => $fn());
        } catch (\Throwable $e) {
            Log::warning('Mantenimiento (fuentes) · '.$que.': '.$e->getMessage(), ['archivo' => $e->getFile().':'.$e->getLine()]);

            return null;
        }
    }

    /* =====================================================================
       Resolución del equipo
       ===================================================================== */

    public static function acfiEmbarcacion(?string $codigo): ?int
    {
        return $codigo ? EquiposServicio::porAlias('EMBARCACION', strtoupper(trim($codigo))) : null;
    }

    public static function acfiVehiculo($vehiId): ?int
    {
        if (! $vehiId) {
            return null;
        }
        $directo = Schema::hasColumn('VEHICULOS', 'ACFI_ID') ? DB::table('VEHICULOS')->where('VEHI_ID', $vehiId)->value('ACFI_ID') : null;

        return $directo ? (int) $directo : EquiposServicio::porAlias('VEHICULO', (string) $vehiId);
    }

    public static function acfiMontacarga(?string $placa): ?int
    {
        return $placa ? EquiposServicio::porAlias('MONTACARGA', strtoupper(trim($placa))) : null;
    }

    /** RECU_ID del recurso de un ORRE_ID (orden de servicio → tarifa → recurso). */
    public static function recursoDeOrden($orreId): ?int
    {
        if (! $orreId) {
            return null;
        }
        $id = DB::table('ORDENESRECURSOS')->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->where('ORDENESRECURSOS.ORRE_ID', $orreId)->value('TARIFAS.RECU_ID');

        return $id ? (int) $id : null;
    }

    public static function acfiApuntamiento(Apuntamiento $a): ?int
    {
        if (! empty($a->ACFI_ID)) {
            return (int) $a->ACFI_ID;
        }
        $recu = static::recursoDeOrden($a->ORRE_ID);

        return $recu ? EquiposServicio::porAlias('RECURSO', (string) $recu) : null;
    }

    /** Equipo y sus hijos (motores de una embarcación) que se miden en la unidad dada. */
    public static function conHijos(int $acfiId, string $unidad): array
    {
        $ids = array_merge([$acfiId], ActivoFicha::query()->where('ACFI_PADRE_ID', $acfiId)->pluck('ACFI_ID')->all());
        $r = [];
        foreach (ActivoFicha::query()->whereIn('ACFI_ID', $ids)->get() as $f) {
            if (EquiposServicio::medidor($f) === $unidad) {
                $r[] = (int) $f->ACFI_ID;
            }
        }

        return $r;
    }

    /**
     * Tipos de la biblioteca (MTTI_ID) que corresponden a un recurso agrícola: por el equipo
     * enlazado al recurso (MTTO_ALIAS RECURSO) y por coincidencia de nombre
     * («GUADAÑA» → «Guadaña 2T», «TRACTOR MEDIANO» → «Tractor»).
     */
    public static function tiposDeRecurso(int $recuId): array
    {
        if (! Schema::hasTable('MTTO_TIPOS')) {
            return [];
        }
        $tipos = [];
        $aliado = EquiposServicio::porAlias('RECURSO', (string) $recuId);
        if ($aliado && ($t = DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $aliado)->value('MTTI_ID'))) {
            $tipos[] = (int) $t;
        }
        $desc = static::normal((string) DB::table('RECURSOS')->where('RECU_ID', $recuId)->value('RECU_DESCRIPCION'));
        if ($desc !== '') {
            foreach (DB::table('MTTO_TIPOS')->select('MTTI_ID', 'MTTI_NOMBRE', 'MTTI_CLAVE')->get() as $t) {
                $palabra = explode(' ', static::normal($t->MTTI_NOMBRE))[0] ?? '';
                if (strlen($palabra) >= 4 && preg_match('/\b'.preg_quote($palabra, '/').'\b/', $desc)) {
                    $tipos[] = (int) $t->MTTI_ID;
                }
            }
        }

        return array_values(array_unique($tipos));
    }

    /** Máquinas que se pueden elegir para un recurso: [{id, texto «GUA-01 · GUADAÑA 2T GUA-01», lectura, aliado}] (aliado = la enlazada al recurso). */
    public static function maquinasDeRecurso(int $recuId): array
    {
        $tipos = static::tiposDeRecurso($recuId);
        $aliado = EquiposServicio::porAlias('RECURSO', (string) $recuId);
        if (! $tipos && ! $aliado) {
            return [];
        }

        return ActivoFicha::query()
            ->where(fn ($q) => $q->whereIn('MTTI_ID', $tipos ?: [0])->when($aliado, fn ($q) => $q->orWhere('ACFI_ID', $aliado)))
            ->where('ACFI_ESTADO', '<>', 'BAJA')
            ->orderBy('ACFI_CODIGO')
            ->get(['ACFI_ID', 'ACFI_CODIGO', 'ACFI_DESCRIPCION', 'ACFI_LECTURAACTUAL'])
            ->map(fn ($f) => ['id' => (int) $f->ACFI_ID, 'texto' => $f->ACFI_CODIGO.' · '.$f->ACFI_DESCRIPCION,
                'lectura' => $f->ACFI_LECTURAACTUAL !== null ? (float) $f->ACFI_LECTURAACTUAL : null,
                'aliado' => (int) $f->ACFI_ID === (int) $aliado])
            ->all();
    }

    /** Mapa RECU_ID => máquinas (ver maquinasDeRecurso) de los recursos de maquinaria (formulario de apuntamiento). */
    public static function maquinasPorRecurso(): array
    {
        if (! static::disponible()) {
            return [];
        }
        try {
            $r = [];
            foreach (DB::table('RECURSOS')->whereNull('RECU_FECHAELIMINADO')->where('RECU_TIPO', 'MAQUINARIA')->pluck('RECU_ID') as $id) {
                if ($m = static::maquinasDeRecurso((int) $id)) {
                    $r[$id] = $m;
                }
            }

            return $r;
        } catch (\Throwable $e) {
            Log::warning('Mantenimiento (fuentes) · máquinas por recurso: '.$e->getMessage());

            return [];
        }
    }

    /**
     * Horómetro anterior de una máquina para validar el apuntamiento: el mayor entre sus apuntamientos
     * y su lectura actual del maestro; si no hay ninguno, el del recurso ($porDefecto).
     */
    public static function metricaAnteriorMaquina(int $acfiId, $porDefecto)
    {
        try {
            $max = DB::table('APUNTAMIENTOS')->where('ACFI_ID', $acfiId)->whereNull('APUN_FECHAELIMINADO')->max('APUN_METRICAACTUAL');
            $actual = DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $acfiId)->value('ACFI_LECTURAACTUAL');
            $valores = array_map('floatval', array_filter([$max, $actual], fn ($x) => $x !== null));

            return $valores ? max($valores) : $porDefecto;
        } catch (\Throwable $e) {
            return $porDefecto;
        }
    }

    /** [ACFI_ID => «BUS-01 · AUTOBUS ACT456»] de los equipos que se miden en la unidad dada (HORAS | KM). */
    public static function equiposConMedidor(string $unidad): array
    {
        if (! static::disponible()) {
            return [];
        }
        try {
            return ActivoFicha::query()->leftJoin('MTTO_TIPOS', 'MTTO_TIPOS.MTTI_ID', '=', 'ACTIVOS_FICHAS.MTTI_ID')
                ->leftJoin('ACTIVOS_GRUPOS', 'ACTIVOS_GRUPOS.ACGR_ID', '=', 'ACTIVOS_FICHAS.ACGR_ID')
                ->where('ACFI_ESTADO', '<>', 'BAJA')
                ->whereRaw('coalesce("ACTIVOS_FICHAS"."ACFI_MEDIDOR", "MTTO_TIPOS"."MTTI_MEDIDOR", "ACTIVOS_GRUPOS"."ACGR_MEDIDOR") = ?', [$unidad])
                ->orderBy('ACFI_CODIGO')
                ->get(['ACTIVOS_FICHAS.ACFI_ID', 'ACFI_CODIGO', 'ACFI_DESCRIPCION'])
                ->mapWithKeys(fn ($f) => [$f->ACFI_ID => $f->ACFI_CODIGO.' · '.$f->ACFI_DESCRIPCION])->all();
        } catch (\Throwable $e) {
            Log::warning('Mantenimiento (fuentes) · equipos con medidor: '.$e->getMessage());

            return [];
        }
    }

    public static function normal(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', preg_replace('/[^A-Z0-9 ]/', ' ', strtoupper(Str::ascii($s)))));
    }

    /* =====================================================================
       Lecturas
       ===================================================================== */

    /**
     * Registra la lectura en los equipos dados y borra la del mismo origen en equipos que ya no
     * corresponden (cambió la embarcación, el vehículo o la máquina del registro).
     */
    protected static function lecturaEn(array $acfis, $valor, $fecha, string $origen, int $origenId, ?string $unidad): int
    {
        $n = 0;
        $valor = LecturasServicio::numero($valor);
        if ($valor !== null && $valor > 0) {
            foreach ($acfis as $acfi) {
                // Los hijos (motores) ya vienen en $acfis: sin propagación del núcleo para no repetir trabajo.
                LecturasServicio::registrar($acfi, $valor, $fecha, $origen, $origenId, $unidad, ['propagar' => false]);
                $n += in_array(LecturasServicio::$ultimoEstado, ['VALIDA', 'ADVERTENCIA', 'DESCARTADA'], true) ? 1 : 0;
            }
        } else {
            $acfis = [];
        }
        $sobran = DB::table('MTTO_LECTURAS')->where('MTLE_ORIGEN', $origen)->where('MTLE_ORIGENID', $origenId)
            ->whereNotIn('ACFI_ID', $acfis ?: [0])->pluck('ACFI_ID')->unique();
        foreach ($sobran as $acfi) {
            LecturasServicio::eliminarPorOrigen($origen, $origenId, (int) $acfi);
        }

        return $n;
    }

    public static function quitarLecturas(string $origen, int $origenId): void
    {
        static::seguro("quitar lecturas $origen #$origenId", fn () => LecturasServicio::eliminarPorOrigen($origen, $origenId));
    }

    /** Viaje fluvial: horómetro de la embarcación → embarcación y motores que se miden en horas. */
    public static function tiempoFluvial(TiempoFluvial $m): ?int
    {
        return static::seguro('viaje fluvial #'.$m->TIFL_ID, function () use ($m) {
            $acfi = static::acfiEmbarcacion($m->TIFL_EMBARCACION);
            $equipos = $acfi ? static::conHijos($acfi, 'HORAS') : [];

            return static::lecturaEn($equipos, $m->TIFL_METRICA_ACTUAL, $m->TIFL_FECHA_INICIO, 'FLUVIAL', (int) $m->TIFL_ID, 'HORAS');
        });
    }

    public static function tanqueo(Tanqueo $m): ?int
    {
        return static::seguro('tanqueo #'.$m->TANQ_ID, function () use ($m) {
            $acfi = static::acfiVehiculo($m->VEHI_ID);

            return static::lecturaEn($acfi ? [$acfi] : [], $m->TANQ_KMACTUAL, $m->TANQ_FECHAHORA, 'TANQUEO', (int) $m->TANQ_ID, 'KM');
        });
    }

    /** Reporte de ruta: km final (o inicial mientras la ruta no se cierra). */
    public static function preoperacional(Preoperacional $m): ?int
    {
        return static::seguro('preoperacional #'.$m->PREO_ID, function () use ($m) {
            $acfi = static::acfiVehiculo($m->VEHI_ID);
            $final = LecturasServicio::numero($m->PREO_KMFINAL);
            $valor = $final && $final > 0 ? $final : $m->PREO_KMINICIAL;
            $hora = $final && $final > 0 ? ($m->PREO_HORAFINRUTA ?: $m->PREO_HORAINICIORUTA) : $m->PREO_HORAINICIORUTA;
            $fecha = static::fechaHora($m->PREO_FECHA, $hora);

            return static::lecturaEn($acfi ? [$acfi] : [], $valor, $fecha, 'PREOPERACIONAL', (int) $m->PREO_ID, 'KM');
        });
    }

    /** Apuntamiento agrícola: horómetro de la máquina usada (o la enlazada al recurso). */
    public static function apuntamiento(Apuntamiento $m): ?int
    {
        return static::seguro('apuntamiento #'.$m->APUN_ID, function () use ($m) {
            $acfi = static::acfiApuntamiento($m);
            $fecha = $m->APUN_FECHAHASTA ?: $m->APUN_FECHA;

            return static::lecturaEn($acfi ? [$acfi] : [], $m->APUN_METRICAACTUAL, $fecha, 'APUNTAMIENTO', (int) $m->APUN_ID, null);
        });
    }

    protected static function fechaHora($fecha, $hora): ?Carbon
    {
        if (! $fecha) {
            return null;
        }
        $f = $fecha instanceof \DateTimeInterface ? Carbon::instance($fecha) : Carbon::parse(substr((string) $fecha, 0, 10));
        if ($hora && preg_match('/^(\d{1,2}):(\d{2})(?::(\d{2}))?/', (string) $hora, $h)) {
            $f = $f->copy()->setTime((int) $h[1], (int) $h[2], (int) ($h[3] ?? 0));
        }

        return $f;
    }

    /* =====================================================================
       Órdenes de trabajo correctivas
       ===================================================================== */

    /** OT ya creada (aunque se haya borrado) para un origen. */
    public static function otDeOrigen(string $origen, int $origenId): ?int
    {
        $id = DB::table('ORDENES_TRABAJOS')->where('ORTR_ORIGEN', $origen)->where('ORTR_ORIGENID', $origenId)->value('ORTR_ID');

        return $id ? (int) $id : null;
    }

    /**
     * Crea la OT con Programador::crearOt (núcleo) una sola vez por origen: si ya existe (aunque la
     * hayan borrado) no se vuelve a crear. $datos: descripcion, tipo, prioridad, falla, observaciones, fechaEstimada.
     */
    public static function crearOt(int $acfiId, string $origen, int $origenId, array $datos): ?OrdenTrabajo
    {
        if (static::otDeOrigen($origen, $origenId) || ! ActivoFicha::query()->whereKey($acfiId)->exists()) {
            return null;
        }
        $ot = ProgramadorServicio::crearOt([
            'acfi_id' => $acfiId,
            'descripcion' => mb_strtoupper($datos['descripcion']),
            'tipo' => $datos['tipo'] ?? 'CORRECTIVO',
            'origen' => $origen,
            'origen_id' => $origenId,
            'prioridad' => $datos['prioridad'] ?? 'MEDIA',
            'fecha_estimada' => $datos['fechaEstimada'] ?? now(),
            'falla' => $datos['falla'] ?? null,
            'creado_por' => 'SISTEMA',
        ]);
        if (! empty($datos['observaciones']) && ! $ot->ORTR_OBSERVACIONES) {
            $ot->forceFill(['ORTR_OBSERVACIONES' => mb_substr($datos['observaciones'], 0, 300)])->save();
        }

        return $ot;
    }

    public static function estadoOperativo(int $acfiId, string $estado): void
    {
        EquiposServicio::cambiarEstado($acfiId, $estado);
    }

    /** Incidente de transporte mecánico (o daño no leve) → OT CORRECTIVO del vehículo. */
    public static function incidente(Incidente $m): ?int
    {
        return static::seguro('incidente #'.$m->INCI_ID, function () use ($m) {
            $tipo = mb_strtoupper(trim((string) $m->INCI_TIPO));
            $grav = mb_strtoupper(trim((string) $m->INCI_GRAVEDAD));
            $aplica = in_array($tipo, static::INCIDENTES_MECANICOS, true) || (in_array($tipo, static::INCIDENTES_DANO, true) && $grav !== 'LEVE');
            if (! $aplica || ! ($acfi = static::acfiVehiculo($m->VEHI_ID))) {
                return null;
            }
            $prioridad = match ($grav) {
                'ALTA' => 'ALTA', 'LEVE' => 'BAJA', default => 'MEDIA'
            };
            $placa = DB::table('VEHICULOS')->where('VEHI_ID', $m->VEHI_ID)->value('VEHI_PLACA');
            $base = $m->INCI_FECHA ? Carbon::parse($m->INCI_FECHA) : now();
            $ot = static::crearOt($acfi, 'INCIDENTE', (int) $m->INCI_ID, [
                'descripcion' => 'Correctivo por incidente '.$tipo.' ('.$grav.') del vehículo '.$placa,
                'prioridad' => $prioridad,
                'falla' => trim($tipo.': '.$m->INCI_DESCRIPCION.($m->INCI_LUGAR ? ' · Lugar: '.$m->INCI_LUGAR : '')),
                'observaciones' => 'Creada automáticamente desde el incidente #'.$m->INCI_ID.'.',
                'fechaEstimada' => $base->max(now()->startOfDay())->addDays(match ($prioridad) {
                    'ALTA' => 1, 'MEDIA' => 3, default => 7
                }),
            ]);
            if ($ot && $grav === 'ALTA') {
                static::estadoOperativo($acfi, 'FUERA DE SERVICIO');
            }

            return $ot?->ORTR_ID;
        });
    }

    /**
     * Indisponibilidad fluvial por mantenimiento (MTTO_CORR / MTTO_PREV) → OT de la embarcación
     * y estado EN MANTENIMIENTO mientras dure (al cerrar la OT, el núcleo la libera).
     */
    public static function indisponibilidad(TiempoFluvialIndisponibilidad $m): ?int
    {
        return static::seguro('indisponibilidad fluvial #'.$m->TIFL_ID, function () use ($m) {
            $causal = strtoupper((string) $m->TIFL_CAUSAL_INDISPONIBILIDAD);
            if (! in_array($causal, ['MTTO_CORR', 'MTTO_PREV'], true) || ! ($acfi = static::acfiEmbarcacion($m->TIFL_EMBARCACION))) {
                return null;
            }
            $vigente = ! $m->TIFL_FECHA_FIN || Carbon::parse($m->TIFL_FECHA_FIN)->isFuture();
            $preventivo = $causal === 'MTTO_PREV';
            $ot = null;
            if (! static::otDeOrigen('INDISPONIBILIDAD', (int) $m->TIFL_ID)) {
                $emb = static::textoSelector('TIFL_EMBARCACION', $m->TIFL_EMBARCACION) ?: $m->TIFL_EMBARCACION;
                $mtto = static::textoSelector('TIFL_CAUSAL_MANTENIMIENTO', $m->TIFL_CAUSAL_MANTENIMIENTO);
                $ot = static::crearOt($acfi, 'INDISPONIBILIDAD', (int) $m->TIFL_ID, [
                    'descripcion' => ($preventivo ? 'Mantenimiento preventivo' : 'Mantenimiento correctivo').' de la embarcación '.$emb.($mtto ? ': '.$mtto : ''),
                    'tipo' => $preventivo ? 'PREVENTIVO' : 'CORRECTIVO',
                    'prioridad' => $preventivo ? 'MEDIA' : 'ALTA',
                    'falla' => $preventivo ? null : (trim(($mtto ?: '').($m->TIFL_OBSERVACIONES ? ' · '.$m->TIFL_OBSERVACIONES : ''), ' ·') ?: null),
                    'observaciones' => 'Creada automáticamente desde la indisponibilidad fluvial #'.$m->TIFL_ID.' ('
                        .Carbon::parse($m->TIFL_FECHA_INICIO)->format('d/m/Y H:i').' a '.($m->TIFL_FECHA_FIN ? Carbon::parse($m->TIFL_FECHA_FIN)->format('d/m/Y H:i') : '—').').',
                    'fechaEstimada' => $m->TIFL_FECHA_FIN ?: now(),
                ]);
            }
            if ($vigente) {
                $abierta = DB::table('ORDENES_TRABAJOS')->where('ORTR_ORIGEN', 'INDISPONIBILIDAD')->where('ORTR_ORIGENID', $m->TIFL_ID)
                    ->whereNull('ORTR_FECHAELIMINADO')->whereNull('ORTR_FECHACIERRE')->exists();
                if ($abierta) {
                    static::estadoOperativo($acfi, 'EN MANTENIMIENTO');
                }
            }

            return $ot?->ORTR_ID;
        });
    }

    public static function textoSelector(string $selector, ?string $valor): ?string
    {
        if (! $valor) {
            return null;
        }

        return DB::table('SELECTORES_OPCIONES')->join('SELECTORES', 'SELECTORES.SELE_ID', '=', 'SELECTORES_OPCIONES.SELE_ID')
            ->where('SELE_NAME', $selector)->where('SEOP_VALUE', $valor)->value('SEOP_TEXT');
    }

    /* =====================================================================
       Checklist preoperacional de montacargas (trámite con campo MONTACARGA)
       ===================================================================== */

    /** ¿El trámite es el checklist de montacargas? (tiene campos MONTACARGA y HOROMETROINICIO). */
    public static function esTramiteMontacargas($tramId): bool
    {
        if (! $tramId) {
            return false;
        }

        return static::$cacheTramites[$tramId] ??= DB::table('TRAMITESCAMPOS')->join('TRAMITESFASES', 'TRAMITESFASES.TRFA_ID', '=', 'TRAMITESCAMPOS.TRFA_ID')
            ->where('TRAMITESFASES.TRAM_ID', $tramId)->whereNull('TRAMITESCAMPOS.TRCA_FECHAELIMINADO')
            ->whereIn('TRCA_NAME', ['MONTACARGA', 'HOROMETROINICIO'])->distinct()->count('TRCA_NAME') === 2;
    }

    /** Lista de placas del campo MONTACARGA de los trámites de checklist. */
    public static function placasMontacargas(): array
    {
        $placas = [];
        foreach (DB::table('TRAMITESCAMPOS')->where('TRCA_NAME', 'MONTACARGA')->whereNull('TRCA_FECHAELIMINADO')->pluck('TRCA_DATASTATIC') as $lista) {
            foreach (explode(',', (string) $lista) as $p) {
                if (($p = strtoupper(trim($p))) !== '') {
                    $placas[$p] = $p;
                }
            }
        }

        return array_values($placas);
    }

    /**
     * Lee los datos del radicado: horómetros → lecturas CHECKLIST; ítems con X → OT CORRECTIVO
     * (con $crearOt = false solo lecturas: carga histórica).
     */
    public static function checklistMontacargas(TramiteRadicado|int $radicado, bool $crearOt = true): ?array
    {
        $trraId = $radicado instanceof TramiteRadicado ? $radicado->TRRA_ID : $radicado;

        return static::seguro('checklist montacargas radicado #'.$trraId, function () use ($trraId, $crearOt) {
            $tramId = DB::table('TRAMITESRADICADOS')->where('TRRA_ID', $trraId)->value('TRAM_ID');
            if (! static::esTramiteMontacargas($tramId)) {
                return null;
            }
            $datos = DB::table('TRAMITESDATOS')->join('TRAMITESCAMPOS', 'TRAMITESCAMPOS.TRCA_ID', '=', 'TRAMITESDATOS.TRCA_ID')
                ->where('TRAMITESDATOS.TRRA_ID', $trraId)->whereNull('TRAMITESDATOS.TRDA_FECHAELIMINADO')
                ->orderBy('TRAMITESDATOS.TRDA_ID')
                ->get(['TRAMITESDATOS.TRDA_ID', 'TRAMITESDATOS.TRDA_VALOR', 'TRAMITESDATOS.TRDA_FECHACREADO', 'TRCA_NAME', 'TRCA_LABEL', 'TRCA_DATASTATIC']);
            $por = fn (string $n) => $datos->firstWhere('TRCA_NAME', $n);
            $placa = $por('MONTACARGA')?->TRDA_VALOR;
            $acfi = static::acfiMontacarga($placa);
            if (! $acfi) {
                return ['lecturas' => 0, 'ot' => null];
            }
            $dia = $por('PREO_FECHA')?->TRDA_VALOR;
            $lecturas = 0;
            foreach (['HOROMETROINICIO', 'PREO_HOROMETROFIN'] as $campo) {
                if ($d = $por($campo)) {
                    $creado = Carbon::parse($d->TRDA_FECHACREADO);
                    $fecha = $dia && $campo === 'HOROMETROINICIO' ? static::fechaHora($dia, $creado->format('H:i:s')) : $creado;
                    $lecturas += static::lecturaEn([$acfi], $d->TRDA_VALOR, $fecha, 'CHECKLIST', (int) $d->TRDA_ID, 'HORAS');
                }
            }

            $fallas = $datos->filter(fn ($d) => strtoupper(trim((string) $d->TRDA_VALOR)) === 'X' && str_contains(strtoupper((string) $d->TRCA_DATASTATIC), 'X'))
                ->unique('TRCA_LABEL');
            $ot = null;
            if ($crearOt && $fallas->isNotEmpty()) {
                $critica = $fallas->contains(fn ($d) => in_array($d->TRCA_NAME, static::CHECKLIST_CRITICOS, true));
                $obs = trim(implode(' · ', array_filter([$por('PREO_OBSERVACIONESINICIO')?->TRDA_VALOR, $por('PREO_OBSERVACIONESFIN')?->TRDA_VALOR])));
                $ot = static::crearOt($acfi, 'CHECKLIST', (int) $trraId, [
                    'descripcion' => 'Correctivo por checklist preoperacional del montacargas '.strtoupper((string) $placa).': '.$fallas->pluck('TRCA_LABEL')->implode(', '),
                    'prioridad' => $critica ? 'ALTA' : 'MEDIA',
                    'falla' => 'Ítems con X en el checklist: '.$fallas->pluck('TRCA_LABEL')->implode(', ').($obs !== '' ? '. Observaciones: '.$obs : ''),
                    'observaciones' => 'Creada automáticamente desde el trámite radicado #'.$trraId.'.',
                    'fechaEstimada' => now()->addDays($critica ? 1 : 3),
                ])?->ORTR_ID;
                if ($ot && $critica) {
                    static::estadoOperativo($acfi, 'FUERA DE SERVICIO');
                }
            }

            return ['lecturas' => $lecturas, 'ot' => $ot];
        });
    }
}

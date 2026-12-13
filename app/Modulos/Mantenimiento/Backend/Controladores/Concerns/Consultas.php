<?php

namespace App\Modulos\Mantenimiento\Backend\Controladores\Concerns;

use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Consultas de lectura compartidas por las pantallas de Mantenimiento.
 *
 * Las reglas (calcular estados, crear OT, cerrar…) viven en los servicios del módulo;
 * aquí solo se arman listas para mostrar: equipos con su tipo, grupo y semáforo,
 * rutinas próximas, costos. Se leen las tablas del propio módulo y las de Activos que
 * este módulo extiende (ACTIVOS_FICHAS, ORDENES_TRABAJOS, MANTENIMIENTOS_INSUMOS).
 */
trait Consultas
{
    /** Estados de la programación, en orden de gravedad. */
    public static array $ESTADOS = [
        'VENCIDO' => ['label' => 'Vencido', 'color' => 'var(--danger)', 'icon' => 'fas fa-circle-exclamation', 'clase' => 'is-vencido'],
        'PROXIMO' => ['label' => 'Próximo', 'color' => 'var(--warning)', 'icon' => 'fas fa-clock', 'clase' => 'is-proximo'],
        'AL DIA' => ['label' => 'Al día', 'color' => 'var(--success)', 'icon' => 'fas fa-circle-check', 'clase' => 'is-aldia'],
        'SIN DATOS' => ['label' => 'Sin datos', 'color' => 'var(--muted)', 'icon' => 'fas fa-circle-question', 'clase' => 'is-sindatos'],
    ];

    public static array $OPERATIVOS = [
        'OPERATIVO' => ['label' => 'Operativo', 'color' => 'var(--success)', 'icon' => 'fas fa-circle-play'],
        'EN MANTENIMIENTO' => ['label' => 'En mantenimiento', 'color' => 'var(--warning)', 'icon' => 'fas fa-screwdriver-wrench'],
        'FUERA DE SERVICIO' => ['label' => 'Fuera de servicio', 'color' => 'var(--danger)', 'icon' => 'fas fa-circle-stop'],
    ];

    public static array $TIPOS_OT = [
        'PREVENTIVO' => ['label' => 'Preventivo', 'icon' => 'fas fa-calendar-check', 'color' => '#0b7fab'],
        'CORRECTIVO' => ['label' => 'Correctivo', 'icon' => 'fas fa-wrench', 'color' => '#c8343a'],
        'INSPECCION' => ['label' => 'Inspección', 'icon' => 'fas fa-magnifying-glass', 'color' => '#7956ad'],
        'LEGAL' => ['label' => 'Legal', 'icon' => 'fas fa-scale-balanced', 'color' => '#996b00'],
    ];

    /**
     * Áreas operativas → grupos de activos (para el filtro «Área» y los accesos directos).
     * Sin Tecnología: los equipos de TI y su mantenimiento viven solo en Tecnología › Infraestructura (Inventario TI).
     */
    public static array $AREAS = [
        'fluvial' => ['label' => 'Fluvial', 'icon' => 'fas fa-ship', 'grupos' => ['EMBARCACIONES', 'MOTORES']],
        'transporte' => ['label' => 'Transporte', 'icon' => 'fas fa-bus', 'grupos' => ['VEHICULOS']],
        'cargues' => ['label' => 'Cargues', 'icon' => 'fas fa-dolly', 'grupos' => ['MONTACARGAS']],
        'agricola' => ['label' => 'Agrícola', 'icon' => 'fas fa-tractor', 'grupos' => ['MAQUINARIA AGRICOLA', 'HERRAMIENTA MENOR', 'MAQUINARIA AMARILLA']],
        'instalaciones' => ['label' => 'Instalaciones', 'icon' => 'fas fa-building', 'grupos' => ['INSTALACIONES', 'INMUEBLES']],
    ];

    /** ¿Puede el usuario «ver», «gestionar» o «admin»? */
    protected function puede(string $nivel): bool
    {
        $u = auth()->user();
        if (! $u) {
            return false;
        }
        $orden = ['ver' => ['mantenimiento-ver', 'mantenimiento-gestionar', 'mantenimiento-admin'], 'gestionar' => ['mantenimiento-gestionar', 'mantenimiento-admin'], 'admin' => ['mantenimiento-admin']];
        foreach ($orden[$nivel] ?? [] as $p) {
            try {
                if ($u->can($p)) {
                    return true;
                }
            } catch (\Throwable $e) {
            }
        }

        return method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['admin', 'owner']);
    }

    /** Medidor efectivo del equipo en SQL: el del equipo, si no el del tipo, si no el del grupo. */
    protected function sqlMedidor(): string
    {
        return 'COALESCE(NULLIF("f"."ACFI_MEDIDOR", \'\'), "t"."MTTI_MEDIDOR", "g"."ACGR_MEDIDOR", \'NINGUNO\')';
    }

    /** Equipos (activos no eliminados) con tipo, grupo, ubicación, responsable y especificaciones básicas. */
    protected function equipos(bool $incluirBaja = false): Builder
    {
        $q = DB::table('ACTIVOS_FICHAS as f')
            ->leftJoin('MTTO_TIPOS as t', 't.MTTI_ID', '=', 'f.MTTI_ID')
            ->leftJoin('ACTIVOS_GRUPOS as g', 'g.ACGR_ID', '=', 'f.ACGR_ID')
            ->leftJoin('ACTIVOS_LOCACIONES as l', 'l.ACLO_ID', '=', 'f.ACLO_ID')
            ->leftJoin('TERCEROS as r', 'r.TERC_ID', '=', 'f.TERC_ID')
            ->leftJoin('MTTO_ESPECIFICACIONES as s', 's.ACFI_ID', '=', 'f.ACFI_ID')
            ->leftJoin('ACTIVOS_FICHAS as p', 'p.ACFI_ID', '=', 'f.ACFI_PADRE_ID')
            ->whereNull('f.ACFI_FECHAELIMINADO')
            ->where(fn ($w) => EquiposServicio::sinTecnologia($w, 'f.ACGR_ID')) // los equipos de TI son de Infraestructura
            ->select([
                'f.ACFI_ID', 'f.ACFI_CODIGO', 'f.ACFI_DESCRIPCION', 'f.ACFI_MARCA', 'f.ACFI_MODELO', 'f.ACFI_SERIAL', 'f.ACFI_ESTADO',
                'f.ACFI_ESTADOOPERATIVO', 'f.ACFI_LECTURAACTUAL', 'f.ACFI_FECHALECTURA', 'f.ACFI_PADRE_ID', 'f.MTTI_ID', 'f.ACGR_ID', 'f.ACLO_ID', 'f.TERC_ID',
                'f.ACFI_FECHACOMPRA', 'f.ACFI_FOTO',
                't.MTTI_NOMBRE', 't.MTTI_ICONO', 't.MTTI_CLAVE', 'g.ACGR_DESCRIPCION', 'l.ACLO_DESCRIPCION', 'r.TERC_NOMBRE',
                's.MTES_PLACA', 's.MTES_MATRICULA', 's.MTES_MOTORMARCA', 's.MTES_MOTORMODELO', 's.MTES_POTENCIA',
                'p.ACFI_CODIGO as PADRE_CODIGO', 'p.ACFI_DESCRIPCION as PADRE_DESCRIPCION',
            ])
            ->selectRaw($this->sqlMedidor().' as "MEDIDOR"');
        if (! $incluirBaja) {
            $q->where(fn ($w) => $w->whereNull('f.ACFI_ESTADO')->orWhere('f.ACFI_ESTADO', '!=', 'BAJA'));
        }

        return $q;
    }

    /** Aplica los filtros comunes (?grupo=A,B &area= &ubicacion= &tipo= &q=) a la consulta de equipos. */
    protected function filtrar(Builder $q, array $f): Builder
    {
        $grupos = collect(explode(',', (string) ($f['grupo'] ?? '')))->map(fn ($g) => mb_strtoupper(trim($g)))->filter()->values();
        if (! empty($f['area']) && isset(static::$AREAS[$f['area']])) {
            $grupos = $grupos->merge(static::$AREAS[$f['area']]['grupos']);
        }
        if ($grupos->isNotEmpty()) {
            $q->whereIn(DB::raw('UPPER("g"."ACGR_DESCRIPCION")'), $grupos->unique()->all());
        }
        if (! empty($f['ubicacion'])) {
            $q->where('f.ACLO_ID', (int) $f['ubicacion']);
        }
        if (! empty($f['tipo'])) {
            $q->where('f.MTTI_ID', (int) $f['tipo']);
        }
        if (! empty($f['q'])) {
            $t = '%'.mb_strtoupper(trim($f['q'])).'%';
            $q->where(fn ($w) => $w->whereRaw('UPPER("f"."ACFI_CODIGO") LIKE ?', [$t])->orWhereRaw('UPPER("f"."ACFI_DESCRIPCION") LIKE ?', [$t])
                ->orWhereRaw('UPPER(COALESCE("s"."MTES_PLACA", \'\')) LIKE ?', [$t])->orWhereRaw('UPPER(COALESCE("f"."ACFI_SERIAL", \'\')) LIKE ?', [$t]));
        }

        return $q;
    }

    /** Programación (rutinas activas) de un conjunto de equipos, con el nombre de la rutina. */
    protected function programacion(?Collection $acfiIds = null): Builder
    {
        $q = DB::table('MTTO_PROGRAMACION as pr')
            ->join('MTTO_PLANES as pl', 'pl.MTPL_ID', '=', 'pr.MTPL_ID')
            ->join('ACTIVOS_FICHAS as f', 'f.ACFI_ID', '=', 'pr.ACFI_ID')
            ->leftJoin('MTTO_TIPOS as t', 't.MTTI_ID', '=', 'f.MTTI_ID')
            ->leftJoin('ACTIVOS_GRUPOS as g', 'g.ACGR_ID', '=', 'f.ACGR_ID')
            ->whereNull('f.ACFI_FECHAELIMINADO')->whereNull('pl.MTPL_FECHAELIMINADO')
            ->where('pl.MTPL_ACTIVO', true)
            ->where(fn ($w) => EquiposServicio::sinTecnologia($w, 'f.ACGR_ID'))
            ->where(fn ($w) => $w->whereNull('f.ACFI_ESTADO')->orWhere('f.ACFI_ESTADO', '!=', 'BAJA'))
            ->select(['pr.*', 'pl.MTPL_NOMBRE', 'pl.MTPL_TIPO', 'pl.MTPL_CADAHORAS', 'pl.MTPL_CADAKM', 'pl.MTPL_CADADIAS', 'pl.MTPL_PRIORIDAD',
                'f.ACFI_CODIGO', 'f.ACFI_DESCRIPCION', 'f.ACFI_LECTURAACTUAL', 'f.ACLO_ID', 't.MTTI_ICONO', 't.MTTI_NOMBRE', 'g.ACGR_DESCRIPCION'])
            ->selectRaw($this->sqlMedidor().' as "MEDIDOR"');
        if ($acfiIds !== null) {
            $q->whereIn('pr.ACFI_ID', $acfiIds->all() ?: [0]);
        }

        return $q;
    }

    /** Peor estado por equipo y su rutina más urgente. [acfiId => (object){estado, rutina, falta, porcentaje, conteos}] */
    protected function semaforoPorEquipo(Collection $acfiIds): Collection
    {
        $orden = array_flip(array_keys(static::$ESTADOS));

        return $this->programacion($acfiIds)->get()->groupBy('ACFI_ID')->map(function ($rs) use ($orden) {
            $peor = $rs->sortBy([fn ($a, $b) => ($orden[$a->MTPR_ESTADO] ?? 9) <=> ($orden[$b->MTPR_ESTADO] ?? 9), fn ($a, $b) => (float) $b->MTPR_PORCENTAJE <=> (float) $a->MTPR_PORCENTAJE])->first();

            return (object) [
                'estado' => $peor->MTPR_ESTADO, 'rutina' => $peor->MTPL_NOMBRE, 'falta' => $this->falta($peor), 'porcentaje' => $peor->MTPR_PORCENTAJE,
                'conteos' => $rs->countBy('MTPR_ESTADO')->all(), 'total' => $rs->count(),
            ];
        });
    }

    /** Texto «faltan 12 h · 5 días» / «vencido hace 40 km» de una fila de programación. */
    protected function falta(object $p): string
    {
        $u = ['HORAS' => 'h', 'KM' => 'km'][$p->MEDIDOR ?? ''] ?? '';
        $partes = [];
        $l = $p->MTPR_FALTALECTURA ?? null;
        if ($l === null && ($p->MTPR_PROXIMALECTURA ?? null) !== null && ($p->ACFI_LECTURAACTUAL ?? null) !== null) {
            $l = (float) $p->MTPR_PROXIMALECTURA - (float) $p->ACFI_LECTURAACTUAL;
        }
        if ($l !== null && $u) {
            $partes[] = ($l < 0 ? 'pasado ' : '').static::num(abs((float) $l)).' '.$u;
        }
        $d = $p->MTPR_FALTADIAS ?? null;
        if ($d === null && ! empty($p->MTPR_PROXIMAFECHA)) {
            $d = (int) now()->startOfDay()->diffInDays(Carbon::parse($p->MTPR_PROXIMAFECHA), false);
        }
        // Fecha estimada por el uso que quedó en el pasado sin estar vencida (lecturas viejas): no se muestra.
        if ($d !== null && (int) $d < 0 && ! empty($p->MTPR_ESTIMADA) && ($p->MTPR_ESTADO ?? '') !== 'VENCIDO') {
            $d = null;
        }
        if ($d !== null) {
            $d = (int) $d;
            $partes[] = $d < 0 ? 'hace '.abs($d).' '.(abs($d) === 1 ? 'día' : 'días') : ($d === 0 ? 'hoy' : $d.' '.($d === 1 ? 'día' : 'días')).(! empty($p->MTPR_ESTIMADA) ? ' (estimado)' : '');
        }
        if (! $partes) {
            return ($p->MTPR_ESTADO ?? '') === 'SIN DATOS' ? 'Falta la lectura o el último mantenimiento' : '';
        }
        $vencido = ($p->MTPR_ESTADO ?? '') === 'VENCIDO';

        return ($vencido ? 'Vencido · ' : 'Faltan ').implode(' · ', $partes);
    }

    /**
     * Costo de mantenimiento por OT: repuestos + mano de obra. [ORTR_ID => valor]
     * Las órdenes de compra de Activos salen de los mismos insumos (una por proveedor), así que
     * se toma el mayor entre insumos y compras para no contar dos veces.
     */
    protected function costosPorOt(Collection $otIds): Collection
    {
        if ($otIds->isEmpty()) {
            return collect();
        }
        $ins = DB::table('MANTENIMIENTOS_INSUMOS')->whereNull('MAIN_FECHAELIMINADO')->whereIn('ORTR_ID', $otIds->all())
            ->groupBy('ORTR_ID')->selectRaw('"ORTR_ID", SUM(COALESCE("MAIN_VALORTOTAL", COALESCE("MAIN_VALORUNITARIO",0) * COALESCE("MAIN_CANTIDAD",0))) as v')->pluck('v', 'ORTR_ID');
        $oc = DB::table('ORDENES_COMPRAS')->whereNull('ORCO_FECHAELIMINADO')->whereIn('ORTR_ID', $otIds->all())
            ->groupBy('ORTR_ID')->selectRaw('"ORTR_ID", SUM(COALESCE("ORCO_VALOR",0)) as v')->pluck('v', 'ORTR_ID');
        $mo = DB::table('ORDENES_TRABAJOS')->whereIn('ORTR_ID', $otIds->all())->pluck('ORTR_COSTOMANOOBRA', 'ORTR_ID');

        return $otIds->mapWithKeys(fn ($id) => [$id => max((float) ($ins[$id] ?? 0), (float) ($oc[$id] ?? 0)) + (float) ($mo[$id] ?? 0)]);
    }

    /** Estado de la OT para el tablero de mantenimiento: pendiente, en ejecución o cerrada. */
    protected static function etapaOt(object $o): string
    {
        if (! empty($o->ORTR_FECHACIERRE)) {
            return 'cerrada';
        }
        if (($o->ORTR_ESTADO ?? '') === 'RECHAZADA') {
            return 'cerrada';
        }

        return ($o->ORTR_ESTADO ?? 'EN PROCESO') === 'EN PROCESO' && empty($o->ORTR_FECHAEJECUCION) ? 'pendiente' : 'ejecucion';
    }

    protected function ots(): Builder
    {
        return DB::table('ORDENES_TRABAJOS as o')
            ->join('ACTIVOS_FICHAS as f', 'f.ACFI_ID', '=', 'o.ACFI_ID')
            ->leftJoin('MTTO_TIPOS as t', 't.MTTI_ID', '=', 'f.MTTI_ID')
            ->leftJoin('ACTIVOS_GRUPOS as g', 'g.ACGR_ID', '=', 'f.ACGR_ID')
            ->leftJoin('MTTO_PLANES as pl', 'pl.MTPL_ID', '=', 'o.MTPL_ID')
            ->whereNull('o.ORTR_FECHAELIMINADO')
            ->select(['o.*', 'f.ACFI_CODIGO', 'f.ACFI_DESCRIPCION', 'f.ACLO_ID', 'f.ACFI_ESTADOOPERATIVO', 't.MTTI_ICONO', 't.MTTI_NOMBRE', 'g.ACGR_DESCRIPCION', 'pl.MTPL_NOMBRE'])
            ->selectRaw($this->sqlMedidor().' as "MEDIDOR"');
    }

    protected function grupos(): Collection
    {
        // sin los grupos de tecnología: esos equipos se registran en Tecnología › Infraestructura
        return DB::table('ACTIVOS_GRUPOS')->whereNull('ACGR_FECHAELIMINADO')->where(fn ($q) => $q->whereNull('ACGR_TECNOLOGIA')->orWhere('ACGR_TECNOLOGIA', false))
            ->orderBy('ACGR_DESCRIPCION')->get(['ACGR_ID', 'ACGR_DESCRIPCION', 'ACGR_MEDIDOR']);
    }

    protected function ubicaciones(): Collection
    {
        return DB::table('ACTIVOS_LOCACIONES')->whereNull('ACLO_FECHAELIMINADO')->orderBy('ACLO_DESCRIPCION')->pluck('ACLO_DESCRIPCION', 'ACLO_ID');
    }

    protected function tipos(bool $soloActivos = true): Collection
    {
        $q = DB::table('MTTO_TIPOS as t')->leftJoin('ACTIVOS_GRUPOS as g', 'g.ACGR_ID', '=', 't.ACGR_ID')->whereNull('t.MTTI_FECHAELIMINADO')
            ->select(['t.*', 'g.ACGR_DESCRIPCION'])->orderBy('t.MTTI_ORDEN')->orderBy('t.MTTI_NOMBRE');
        if ($soloActivos) {
            $q->where('t.MTTI_ACTIVO', true);
        }

        return $q->get()->map(function ($t) {
            $t->campos = json_decode($t->MTTI_CAMPOS ?? '[]', true) ?: [];

            return $t;
        });
    }

    protected static function num($v, int $dec = 0): string
    {
        if ($v === null || $v === '') {
            return '—';
        }
        $v = (float) $v;
        if ($dec === 0 && abs($v - round($v)) > 0.001 && abs($v) < 100) {
            $dec = 1;
        }

        return number_format($v, $dec, ',', '.');
    }

    protected static function pesos($v): string
    {
        return '$ '.number_format((float) $v, 0, ',', '.');
    }

    protected static function unidad(?string $medidor): string
    {
        return ['HORAS' => 'h', 'KM' => 'km'][$medidor ?? ''] ?? '';
    }

    /** ¿Ya corrió la migración del módulo? (las pantallas muestran un aviso en vez de fallar). */
    protected function listo(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasTable('MTTO_PROGRAMACION');
    }

    /** Datos compartidos por todas las vistas del módulo. */
    protected function comunes(): array
    {
        return [
            'ESTADOS' => static::$ESTADOS, 'OPERATIVOS' => static::$OPERATIVOS, 'TIPOS_OT' => static::$TIPOS_OT, 'AREAS' => static::$AREAS,
            'gestiona' => $this->puede('gestionar'), 'administra' => $this->puede('admin'),
        ];
    }
}

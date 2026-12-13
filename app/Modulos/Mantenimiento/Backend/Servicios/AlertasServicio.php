<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios;

use App\Models\User;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajo;
use App\Modulos\Mantenimiento\Backend\Correos\ResumenDiarioMail;
use App\Modulos\Mantenimiento\Backend\Modelos\Lectura;
use App\Modulos\Mantenimiento\Backend\Modelos\Programacion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

/**
 * Alertas de mantenimiento: el semáforo (vencidos, próximos, al día, sin datos), las OT
 * abiertas, los equipos parados y los documentos por vencer, para los tableros, el
 * indicador del área y el correo diario a cada responsable.
 */
class AlertasServicio
{
    /**
     * Grupos de activos (ACGR_DESCRIPCION) de cada área operativa. Sin Tecnología: los equipos de TI y su mantenimiento
     * viven solo en Tecnología › Infraestructura; aquí se excluyen los grupos ACGR_TECNOLOGIA.
     */
    public const AREAS = [
        'fluvial' => ['EMBARCACIONES', 'MOTORES'],
        'transporte' => ['VEHICULOS'],
        'agricola' => ['MAQUINARIA AGRICOLA', 'HERRAMIENTA MENOR'],
        'cargues' => ['MONTACARGAS'],
        'instalaciones' => ['INSTALACIONES'],
    ];

    /** Roles que reciben y ven el mantenimiento de su área. */
    public const ROLES_AREA = [
        'coordfluvial' => 'fluvial', 'superfluvial' => 'fluvial',
        'coordagricola' => 'agricola', 'superagricola' => 'agricola',
    ];

    /**
     * Resumen para tableros y correo.
     *
     * $filtros: area (clave de AREAS), acgr_id (int|int[]), mtti_id, acfi_id (int|int[]), dias (ventana de próximos, 30).
     * Con $u, si no es de mantenimiento ni admin, se limita a las áreas de sus roles.
     */
    public static function resumen(?User $u = null, array $filtros = []): array
    {
        $grupos = static::gruposFiltro($u, $filtros);
        $acfi = isset($filtros['acfi_id']) ? (array) $filtros['acfi_id'] : null;
        $dias = (int) ($filtros['dias'] ?? 30);
        $hoy = ProgramadorServicio::hoy();

        $equipos = DB::table('ACTIVOS_FICHAS as f')->whereNull('f.ACFI_FECHAELIMINADO')->where('f.ACFI_ESTADO', '<>', 'BAJA')
            ->where(fn ($q) => EquiposServicio::sinTecnologia($q, 'f.ACGR_ID'))
            ->where(fn ($q) => $q->whereNotNull('f.MTTI_ID')->orWhereExists(fn ($s) => $s->select(DB::raw(1))->from('MTTO_PLANES as p')
                ->whereColumn('p.ACFI_ID', 'f.ACFI_ID')->whereNull('p.MTPL_FECHAELIMINADO')))
            ->when($grupos !== null, fn ($q) => $q->whereIn('f.ACGR_ID', $grupos))
            ->when($acfi, fn ($q) => $q->whereIn('f.ACFI_ID', $acfi))
            ->when(! empty($filtros['mtti_id']), fn ($q) => $q->where('f.MTTI_ID', $filtros['mtti_id']));
        $ids = (clone $equipos)->pluck('f.ACFI_ID');
        $porEstadoOp = (clone $equipos)->select('f.ACFI_ESTADOOPERATIVO', DB::raw('count(*) as n'))->groupBy('f.ACFI_ESTADOOPERATIVO')->pluck('n', 'ACFI_ESTADOOPERATIVO');

        $progs = Programacion::query()->whereIn('ACFI_ID', $ids)
            ->whereHas('plan', fn ($q) => $q->where('MTPL_ACTIVO', true))
            ->with(['plan', 'equipo'])->get();
        $conteos = array_fill_keys(Programacion::ESTADOS, 0);
        foreach ($progs as $p) {
            $conteos[$p->MTPR_ESTADO] = ($conteos[$p->MTPR_ESTADO] ?? 0) + 1;
        }
        $limite = $hoy->copy()->addDays($dias);
        $vencidos = $progs->where('MTPR_ESTADO', 'VENCIDO')->sortByDesc('MTPR_PORCENTAJE')->values();
        $proximos = $progs->filter(fn ($p) => $p->MTPR_ESTADO === 'PROXIMO'
            || ($p->MTPR_ESTADO === 'AL DIA' && $p->MTPR_PROXIMAFECHA && $p->MTPR_PROXIMAFECHA->lte($limite)))
            ->sortBy(fn ($p) => $p->MTPR_PROXIMAFECHA?->timestamp ?? PHP_INT_MAX)->values();

        $ots = OrdenTrabajo::query()->abiertas()->whereIn('ACFI_ID', $ids);
        $otPorTipo = (clone $ots)->select('ORTR_TIPO', DB::raw('count(*) as n'))->groupBy('ORTR_TIPO')->pluck('n', 'ORTR_TIPO')->all();

        $docs = DB::table('ACTIVOSFICHAS_DOCUMENTOS as d')->join('ACTIVOS_FICHAS as f', 'f.ACFI_ID', '=', 'd.ACFI_ID')
            ->leftJoin('DOCUMENTOS as t', 't.DOCU_ID', '=', 'd.DOCU_ID')
            ->whereNull('d.ACFD_FECHAELIMINADO')->whereNotNull('d.ACFD_FECHAVENCIMIENTO')->whereIn('d.ACFI_ID', $ids)
            ->where('d.ACFD_FECHAVENCIMIENTO', '<=', $limite->toDateString())
            ->orderBy('d.ACFD_FECHAVENCIMIENTO')->limit(50)
            ->get(['d.ACFI_ID', 'f.ACFI_CODIGO', 'f.ACFI_DESCRIPCION', 't.DOCU_TIPO', 'd.ACFD_FECHAVENCIMIENTO'])
            ->map(fn ($d) => ['acfi_id' => $d->ACFI_ID, 'codigo' => $d->ACFI_CODIGO, 'equipo' => $d->ACFI_DESCRIPCION, 'documento' => $d->DOCU_TIPO,
                'vence' => $d->ACFD_FECHAVENCIMIENTO, 'vencido' => $d->ACFD_FECHAVENCIMIENTO < $hoy->toDateString()])->all();

        return [
            'conteos' => $conteos,
            'equipos' => $ids->count(),
            'operativos' => (int) ($porEstadoOp['OPERATIVO'] ?? 0),
            'en_mantenimiento' => (int) ($porEstadoOp['EN MANTENIMIENTO'] ?? 0),
            'fuera_servicio' => (int) ($porEstadoOp['FUERA DE SERVICIO'] ?? 0),
            'vencidos' => $vencidos->take(100)->map(fn ($p) => static::item($p))->all(),
            'proximos' => $proximos->take(100)->map(fn ($p) => static::item($p))->all(),
            'ot_abiertas' => (clone $ots)->count(),
            'ot_por_tipo' => $otPorTipo,
            'ot_atrasadas' => (clone $ots)->where('ORTR_FECHAESTIMADA', '<', $hoy->toDateString())->count(),
            'costo_mes' => ReportesServicio::costoTotal($hoy->copy()->startOfMonth(), $hoy->copy()->endOfMonth(), $ids->all()),
            'lecturas_raras' => Lectura::query()->whereIn('ACFI_ID', $ids)->whereIn('MTLE_ESTADO', ['ADVERTENCIA', 'DESCARTADA'])
                ->where('MTLE_FECHA', '>=', $hoy->copy()->subDays(30))->count(),
            'documentos' => $docs,
            'calculado' => $progs->max('MTPR_CALCULADO')?->toDateTimeString(),
        ];
    }

    /** Fila de una rutina para listas, tableros y correo. */
    public static function item(Programacion $p): array
    {
        $f = $p->equipo;

        return [
            'mtpr_id' => $p->MTPR_ID, 'acfi_id' => $p->ACFI_ID, 'codigo' => $f?->ACFI_CODIGO, 'equipo' => $f?->ACFI_DESCRIPCION,
            'acgr_id' => $f?->ACGR_ID, 'mtpl_id' => $p->MTPL_ID, 'plan' => $p->plan?->MTPL_NOMBRE, 'tipo_plan' => $p->plan?->MTPL_TIPO,
            'prioridad' => $p->plan?->MTPL_PRIORIDAD, 'estado' => $p->MTPR_ESTADO, 'porcentaje' => $p->MTPR_PORCENTAJE,
            'falta' => ProgramadorServicio::textoFalta($p), 'proxima_fecha' => $p->MTPR_PROXIMAFECHA?->toDateString(),
            'proxima_lectura' => $p->MTPR_PROXIMALECTURA, 'estimada' => (bool) $p->MTPR_ESTIMADA, 'ortr_id' => $p->ORTR_ID,
        ];
    }

    /**
     * Correo diario: a cada destinatario solo lo suyo (rol mantenimiento = todo; roles de
     * área = su área; responsable del equipo = sus equipos). No envía si no hay nada.
     *
     * @param  array  $otsNuevas  salida de Programador::generarOts()['creadas']
     * @return array{enviados:int, destinatarios:string[], errores:int}
     */
    public static function enviarDiario(array $otsNuevas = []): array
    {
        $r = ['enviados' => 0, 'destinatarios' => [], 'errores' => 0];
        foreach (static::destinatarios() as $correo => $d) {
            $filtros = $d['todos'] ? [] : array_filter(['acgr_id' => $d['grupos'] ?: null, 'acfi_id' => $d['equipos'] ?: null]);
            if (! $d['todos'] && ! $filtros) {
                continue;
            }
            if (! $d['todos'] && ! empty($d['grupos']) && ! empty($d['equipos'])) {
                // grupos del área + equipos a cargo: se unen
                $extra = DB::table('ACTIVOS_FICHAS')->whereIn('ACGR_ID', $d['grupos'])->pluck('ACFI_ID')->all();
                $filtros = ['acfi_id' => array_values(array_unique(array_merge($extra, $d['equipos'])))];
            }
            $res = static::resumen(null, $filtros);
            $ids = isset($filtros['acfi_id']) ? (array) $filtros['acfi_id'] : null;
            $nuevas = array_values(array_filter($otsNuevas, fn ($o) => $d['todos'] || ($ids && in_array($o['acfi_id'], $ids)) || (! $ids && in_array(DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $o['acfi_id'])->value('ACGR_ID'), $d['grupos']))));
            if (! $res['vencidos'] && ! $res['proximos'] && ! $nuevas && ! array_filter($res['documentos'], fn ($x) => $x['vencido'])) {
                continue;
            }
            try {
                Mail::to($correo)->send(new ResumenDiarioMail($res, $nuevas, $d['nombre'] ?? null));
                $r['enviados']++;
                $r['destinatarios'][] = $correo;
            } catch (\Throwable $e) {
                $r['errores']++;
                Log::warning('Mantenimiento: no se pudo enviar el resumen a '.$correo.': '.$e->getMessage());
            }
        }

        return $r;
    }

    /** @return array<string, array{nombre:?string, todos:bool, grupos:int[], equipos:int[]}> */
    public static function destinatarios(): array
    {
        $out = [];
        $add = function (?string $correo, ?string $nombre, bool $todos = false, array $grupos = [], array $equipos = []) use (&$out) {
            $correo = strtolower(trim((string) $correo));
            if (! filter_var($correo, FILTER_VALIDATE_EMAIL)) {
                return;
            }
            $o = $out[$correo] ?? ['nombre' => $nombre, 'todos' => false, 'grupos' => [], 'equipos' => []];
            $o['todos'] = $o['todos'] || $todos;
            $o['grupos'] = array_values(array_unique(array_merge($o['grupos'], $grupos)));
            $o['equipos'] = array_values(array_unique(array_merge($o['equipos'], $equipos)));
            $out[$correo] = $o;
        };
        foreach (static::usuariosConRol(['mantenimiento']) as $u) {
            $add($u->email, $u->name, true);
        }
        foreach ((array) config('mantenimiento.correo_copia', []) as $c) {
            $add($c, null, true);
        }
        foreach (static::ROLES_AREA as $rol => $area) {
            $grupos = static::gruposDeArea($area);
            foreach (static::usuariosConRol([$rol]) as $u) {
                $add($u->email, $u->name, false, $grupos);
            }
        }
        // Responsable del equipo (TERC_ID → usuario por cédula)
        DB::table('ACTIVOS_FICHAS as f')->join('TERCEROS as t', 't.TERC_ID', '=', 'f.TERC_ID')->join('users as u', 'u.cedula', '=', 't.TERC_IDENTIFICACION')
            ->whereNull('f.ACFI_FECHAELIMINADO')->whereNull('u.USER_FECHAELIMINADO')->where('f.ACFI_ESTADO', '<>', 'BAJA')
            ->where(fn ($q) => EquiposServicio::sinTecnologia($q, 'f.ACGR_ID'))
            ->where(fn ($q) => $q->whereNotNull('f.MTTI_ID')->orWhereExists(fn ($s) => $s->select(DB::raw(1))->from('MTTO_PLANES as p')->whereColumn('p.ACFI_ID', 'f.ACFI_ID')))
            ->get(['u.email', 'u.name', 'f.ACFI_ID'])
            ->each(fn ($x) => $add($x->email, $x->name, false, [], [(int) $x->ACFI_ID]));
        // Responsables asignados en Mantenimiento › Responsables (por equipo o por grupo; varios por rotación)
        foreach (RequerimientosServicio::destinatarios() as $d) {
            $add($d['email'], $d['name'], false, [], $d['acfi']);
        }

        return $out;
    }

    /** Ids de ACTIVOS_GRUPOS de un área. */
    public static function gruposDeArea(string $area): array
    {
        $nombres = static::AREAS[$area] ?? [];
        $ids = DB::table('ACTIVOS_GRUPOS')->whereIn(DB::raw('UPPER("ACGR_DESCRIPCION")'), $nombres ?: [''])
            ->where(fn ($q) => $q->whereNull('ACGR_TECNOLOGIA')->orWhere('ACGR_TECNOLOGIA', false))->pluck('ACGR_ID')->all();

        return array_map('intval', $ids);
    }

    /** null = sin restricción de grupo. */
    protected static function gruposFiltro(?User $u, array $filtros): ?array
    {
        $grupos = null;
        if (! empty($filtros['area'])) {
            $grupos = static::gruposDeArea($filtros['area']);
        }
        if (! empty($filtros['acgr_id'])) {
            $g = array_map('intval', (array) $filtros['acgr_id']);
            $grupos = $grupos === null ? $g : array_values(array_intersect($grupos, $g));
        }
        if ($u && ! static::veTodo($u)) {
            $areas = [];
            foreach (static::ROLES_AREA as $rol => $area) {
                if ($u->hasRole($rol)) {
                    $areas[] = $area;
                }
            }
            if ($areas) {
                $propios = array_merge(...array_map(fn ($a) => static::gruposDeArea($a), $areas));
                $grupos = $grupos === null ? $propios : array_values(array_intersect($grupos, $propios));
            }
        }

        return $grupos;
    }

    protected static function veTodo(User $u): bool
    {
        try {
            return $u->hasAnyRole(['owner', 'admin', 'mantenimiento']) || $u->can('mantenimiento-gestionar');
        } catch (\Throwable $e) {
            return false;
        }
    }

    protected static function usuariosConRol(array $roles)
    {
        $existentes = DB::table('roles')->whereIn('name', $roles)->pluck('name')->all();
        if (! $existentes) {
            return collect();
        }
        try {
            return User::role($existentes)->whereNotNull('email')->get(['id', 'name', 'email']);
        } catch (\Throwable $e) {
            return collect();
        }
    }
}

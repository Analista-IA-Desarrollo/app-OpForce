<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios;

use App\Models\User;
use App\Modulos\Mantenimiento\Backend\Modelos\Programacion;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Mantenimiento → Compras: «lo que hay que pedir».
 *
 * Cuando una rutina de un equipo (no de TI) entra en «Próximo» o «Vencido», sus responsables y el área de
 * compras lo ven (campana, correo diario y la pantalla Requerimientos). El responsable toca «Pedir a compras»
 * y la solicitud de compra se abre llena (repuestos del plan, observación con el equipo, la rutina y cuándo
 * vence, prioridad y fecha requerida). La solicitud queda ligada a la rutina (CMP_SOLICITUDES.SOLI_ORIGEN /
 * SOLI_ORIGENID = MTPR_ID) y todos los responsables ven su avance. Cuando el mantenimiento se hace (OT
 * cerrada o «Ya se hizo»), la rutina vuelve a contar sola y el ciclo se repite.
 *
 * Quién:
 *  - gestor (ve y configura todo): admin/owner, mantenimiento-gestionar/admin, compras-gestionar/admin;
 *  - responsable: usuarios en MTTO_RESPONSABLES (por equipo o por grupo) y, por compatibilidad, el
 *    responsable de la ficha del activo (TERC_ID ↔ users.cedula). Ve, pide y configura solo lo suyo.
 */
class RequerimientosServicio
{
    public const ORIGEN = 'MANTENIMIENTO';

    /** Estados de la solicitud de compra, en palabras del responsable. */
    public const ESTADOS_COMPRA = [
        'pendiente' => ['label' => 'En compras', 'icon' => 'fas fa-inbox', 'color' => '#996b00'],
        'en_pedido' => ['label' => 'Con el proveedor', 'icon' => 'fas fa-truck-fast', 'color' => '#0b7fab'],
        'completada' => ['label' => 'Recibido', 'icon' => 'fas fa-circle-check', 'color' => '#008358'],
        'cancelada' => ['label' => 'Cancelada', 'icon' => 'fas fa-ban', 'color' => '#6d7580'],
    ];

    public static function listo(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasTable('MTTO_RESPONSABLES') && Schema::hasTable('MTTO_PROGRAMACION');
    }

    public static function enlazaCompras(): bool
    {
        static $ok = null;

        return $ok ??= Schema::hasTable('CMP_SOLICITUDES') && Schema::hasColumn('CMP_SOLICITUDES', 'SOLI_ORIGEN');
    }

    protected static function can(User $u, string $permiso): bool
    {
        try {
            return $u->can($permiso);
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function esCompras(User $u): bool
    {
        return static::can($u, 'compras-gestionar') || static::can($u, 'compras-admin');
    }

    /** Ve y configura todo: admin, mantenimiento (gestionar/admin) y compras (gestionar/admin). */
    public static function esGestor(User $u): bool
    {
        return $u->hasAnyRole(['admin', 'owner']) || static::esCompras($u)
            || static::can($u, 'mantenimiento-gestionar') || static::can($u, 'mantenimiento-admin');
    }

    /** Puede entrar al módulo: permisos de mantenimiento, gestor o responsable de algún equipo. */
    public static function puedeVer(User $u): bool
    {
        return static::esGestor($u) || static::can($u, 'mantenimiento-ver') || static::equiposACargo($u) !== [];
    }

    /** Puede ajustar el plan, pedir a compras y asignar responsables de ese equipo. */
    public static function puedeConfigurar(User $u, int $acfiId): bool
    {
        return static::esGestor($u) || in_array($acfiId, static::equiposACargo($u), true);
    }

    /** Ids de los equipos a cargo del usuario (asignados directo, por grupo y como responsable de la ficha). */
    public static function equiposACargo(User $u): array
    {
        static $cache = [];
        if (isset($cache[$u->id])) {
            return $cache[$u->id];
        }
        $ids = collect();
        if (Schema::hasTable('MTTO_RESPONSABLES')) {
            $filas = DB::table('MTTO_RESPONSABLES')->whereNull('MTRE_FECHAELIMINADO')->where('USER_ID', $u->id)->get(['ACFI_ID', 'ACGR_ID']);
            $ids = $ids->merge($filas->pluck('ACFI_ID')->filter());
            $grupos = $filas->pluck('ACGR_ID')->filter()->values();
            if ($grupos->isNotEmpty()) {
                $ids = $ids->merge(DB::table('ACTIVOS_FICHAS')->whereIn('ACGR_ID', $grupos)->whereNull('ACFI_FECHAELIMINADO')->pluck('ACFI_ID'));
            }
        }
        if ($u->cedula) {
            $ids = $ids->merge(DB::table('ACTIVOS_FICHAS as f')->join('TERCEROS as t', 't.TERC_ID', '=', 'f.TERC_ID')
                ->where('t.TERC_IDENTIFICACION', $u->cedula)->whereNull('f.ACFI_FECHAELIMINADO')->pluck('f.ACFI_ID'));
        }

        return $cache[$u->id] = $ids->map(fn ($i) => (int) $i)->unique()->values()->all();
    }

    /** null = todos los equipos; array = solo esos. */
    public static function alcance(User $u, bool $soloMios = false): ?array
    {
        return static::esGestor($u) && ! $soloMios ? null : static::equiposACargo($u);
    }

    /**
     * Rutinas por atender (Próximo / Vencido) de los equipos del alcance, con su solicitud de compra del ciclo
     * actual (si ya se pidió) y sus responsables.
     *
     * @return Collection<int, object>
     */
    public static function pendientes(?array $acfiIds, array $estados = ['VENCIDO', 'PROXIMO']): Collection
    {
        if ($acfiIds === []) {
            return collect();
        }
        $progs = Programacion::query()
            ->with(['plan', 'equipo'])
            ->whereIn('MTPR_ESTADO', $estados)
            ->whereHas('plan', fn ($q) => $q->where('MTPL_ACTIVO', true))
            ->whereHas('equipo', fn ($q) => $q->where('ACFI_ESTADO', '<>', 'BAJA')->where(fn ($w) => EquiposServicio::sinTecnologia($w, 'ACGR_ID')))
            ->when($acfiIds !== null, fn ($q) => $q->whereIn('ACFI_ID', $acfiIds))
            ->get();
        if ($progs->isEmpty()) {
            return collect();
        }

        $solicitudes = static::solicitudes($progs);
        $responsables = static::responsablesDe($progs->pluck('ACFI_ID')->unique()->all());
        $grupos = DB::table('ACTIVOS_GRUPOS')->whereIn('ACGR_ID', $progs->pluck('equipo.ACGR_ID')->filter()->unique())->pluck('ACGR_DESCRIPCION', 'ACGR_ID');

        return $progs->map(function (Programacion $p) use ($solicitudes, $responsables, $grupos) {
            $f = $p->equipo;
            $sol = $solicitudes[$p->MTPR_ID] ?? null;

            return (object) [
                'id' => $p->MTPR_ID, 'acfi_id' => $p->ACFI_ID, 'mtpl_id' => $p->MTPL_ID,
                'codigo' => $f?->ACFI_CODIGO, 'equipo' => $f?->ACFI_DESCRIPCION, 'grupo' => Str::title(Str::lower((string) ($grupos[$f?->ACGR_ID] ?? ''))),
                'plan' => $p->plan?->MTPL_NOMBRE, 'tipo_plan' => $p->plan?->MTPL_TIPO, 'prioridad' => $p->plan?->MTPL_PRIORIDAD,
                'estado' => $p->MTPR_ESTADO, 'porcentaje' => (float) $p->MTPR_PORCENTAJE, 'falta' => ProgramadorServicio::textoFalta($p),
                'proxima_fecha' => $p->MTPR_PROXIMAFECHA, 'proxima_lectura' => $p->MTPR_PROXIMALECTURA, 'ultima_fecha' => $p->MTPR_ULTIMAFECHA,
                'ortr_id' => $p->ORTR_ID, 'repuestos' => static::repuestos($p->plan?->MTPL_REPUESTOS),
                'responsables' => $responsables[$p->ACFI_ID] ?? [],
                'solicitud' => $sol,
                'prog' => $p,
            ];
        })->sortBy(fn ($r) => [$r->solicitud && $r->solicitud->abierta ? 1 : 0, $r->estado === 'VENCIDO' ? 0 : 1, -$r->porcentaje])->values();
    }

    /**
     * Solicitud de compra del ciclo actual de cada rutina: la más reciente creada desde la rutina después
     * del último mantenimiento. Si se canceló, se puede pedir otra.
     *
     * @return array<int, object>
     */
    public static function solicitudes(Collection $progs): array
    {
        if (! static::enlazaCompras() || $progs->isEmpty()) {
            return [];
        }
        $filas = DB::table('CMP_SOLICITUDES as s')
            ->where('s.SOLI_ORIGEN', static::ORIGEN)->whereIn('s.SOLI_ORIGENID', $progs->pluck('MTPR_ID'))->whereNull('s.SOLI_FECHAELIMINADO')
            ->orderByDesc('s.SOLI_FECHACREADO')
            ->get(['s.SOLI_ID', 's.SOLI_NUMERO', 's.SOLI_ORIGENID', 's.SOLI_ESTADO', 's.SOLI_FECHACREADO', 's.SOLI_FECHAMODIFICADO', 's.SOLI_NOMBRE', 's.USER_ID', 's.SOLI_MOTIVO']);
        $ultimas = $progs->keyBy('MTPR_ID');
        $out = [];
        foreach ($filas as $s) {
            $p = $ultimas[$s->SOLI_ORIGENID] ?? null;
            if (! $p || isset($out[$s->SOLI_ORIGENID])) {
                continue;
            }
            if ($p->MTPR_ULTIMAFECHA && Carbon::parse($s->SOLI_FECHACREADO)->lt($p->MTPR_ULTIMAFECHA)) {
                continue; // de un ciclo anterior (el mantenimiento ya se hizo después)
            }
            $out[$s->SOLI_ORIGENID] = $s;
        }
        if (! $out) {
            return [];
        }
        $notas = DB::table('CMP_NOTAS')->whereIn('SOLI_ID', array_map(fn ($s) => $s->SOLI_ID, $out))->where('NOTA_TIPO', 'respuesta')->whereNull('NOTA_FECHAELIMINADO')
            ->orderByDesc('NOTA_FECHACREADO')->get(['SOLI_ID', 'NOTA_TEXTO', 'NOTA_FECHACREADO'])->unique('SOLI_ID')->keyBy('SOLI_ID');
        $verUrl = Route::has('compras.solicitudes.show');
        foreach ($out as $k => $s) {
            $e = static::ESTADOS_COMPRA[$s->SOLI_ESTADO] ?? static::ESTADOS_COMPRA['pendiente'];
            $n = $notas[$s->SOLI_ID] ?? null;
            $out[$k] = (object) [
                'id' => $s->SOLI_ID, 'codigo' => 'SOL-'.str_pad((string) $s->SOLI_NUMERO, 4, '0', STR_PAD_LEFT), 'estado' => $s->SOLI_ESTADO,
                'label' => $e['label'], 'icon' => $e['icon'], 'color' => $e['color'], 'abierta' => $s->SOLI_ESTADO !== 'cancelada',
                'fecha' => Carbon::parse($s->SOLI_FECHACREADO), 'por' => Str::title(Str::lower((string) $s->SOLI_NOMBRE)), 'user_id' => (int) $s->USER_ID,
                'respuesta' => $n ? Str::limit(Str::squish((string) $n->NOTA_TEXTO), 180) : null, 'respuesta_fecha' => $n ? Carbon::parse($n->NOTA_FECHACREADO) : null,
                'motivo' => $s->SOLI_MOTIVO, 'url' => $verUrl ? route('compras.solicitudes.show', $s->SOLI_ID) : null,
            ];
        }

        return $out;
    }

    /** @return array<int, array<int, array{id:int, nombre:string, por_grupo:bool}>> responsables por equipo */
    public static function responsablesDe(array $acfiIds): array
    {
        if (! $acfiIds || ! Schema::hasTable('MTTO_RESPONSABLES')) {
            return [];
        }
        $grupoDe = DB::table('ACTIVOS_FICHAS')->whereIn('ACFI_ID', $acfiIds)->pluck('ACGR_ID', 'ACFI_ID');
        $filas = DB::table('MTTO_RESPONSABLES as r')->join('users as u', 'u.id', '=', 'r.USER_ID')
            ->whereNull('r.MTRE_FECHAELIMINADO')->whereNull('u.USER_FECHAELIMINADO')
            ->where(fn ($q) => $q->whereIn('r.ACFI_ID', $acfiIds)->orWhereIn('r.ACGR_ID', $grupoDe->filter()->unique()->values()))
            ->orderBy('u.name')->get(['r.ACFI_ID', 'r.ACGR_ID', 'u.id', 'u.name', 'u.username']);
        $out = [];
        foreach ($acfiIds as $id) {
            $g = $grupoDe[$id] ?? null;
            foreach ($filas as $f) {
                if ((int) $f->ACFI_ID === (int) $id || ($f->ACGR_ID && $g && (int) $f->ACGR_ID === (int) $g)) {
                    $out[$id][$f->id] = ['id' => (int) $f->id, 'nombre' => Str::title(Str::lower((string) ($f->name ?: $f->username))), 'por_grupo' => ! $f->ACFI_ID];
                }
            }
            $out[$id] = array_values($out[$id] ?? []);
        }

        return $out;
    }

    /** Usuarios con correo de los responsables de cada equipo (para el correo diario). @return array<int, array{email:string,name:string,acfi:int[]}> */
    public static function destinatarios(): array
    {
        if (! Schema::hasTable('MTTO_RESPONSABLES')) {
            return [];
        }
        $out = [];
        $filas = DB::table('MTTO_RESPONSABLES as r')->join('users as u', 'u.id', '=', 'r.USER_ID')
            ->whereNull('r.MTRE_FECHAELIMINADO')->whereNull('u.USER_FECHAELIMINADO')->get(['u.id', 'u.email', 'u.name', 'r.ACFI_ID', 'r.ACGR_ID']);
        $porGrupo = [];
        foreach ($filas->pluck('ACGR_ID')->filter()->unique() as $g) {
            $porGrupo[$g] = DB::table('ACTIVOS_FICHAS')->where('ACGR_ID', $g)->whereNull('ACFI_FECHAELIMINADO')->pluck('ACFI_ID')->map(fn ($i) => (int) $i)->all();
        }
        foreach ($filas as $f) {
            $o = $out[$f->id] ?? ['email' => (string) $f->email, 'name' => (string) $f->name, 'acfi' => []];
            $o['acfi'] = array_values(array_unique(array_merge($o['acfi'], $f->ACFI_ID ? [(int) $f->ACFI_ID] : ($porGrupo[$f->ACGR_ID] ?? []))));
            $out[$f->id] = $o;
        }

        return array_values($out);
    }

    /** Repuestos del plan como [{descripcion, cantidad, unidad}] (acepta texto o JSON). */
    public static function repuestos($valor): array
    {
        $r = is_array($valor) ? $valor : (json_decode((string) $valor, true) ?: []);

        return array_values(array_filter(array_map(function ($x) {
            if (is_string($x)) {
                return ['descripcion' => trim($x), 'cantidad' => 1, 'unidad' => null];
            }
            $d = trim((string) ($x['descripcion'] ?? $x['nombre'] ?? ''));

            return $d === '' ? null : ['descripcion' => $d, 'cantidad' => max(0.01, (float) ($x['cantidad'] ?? 1)), 'unidad' => $x['unidad'] ?? null];
        }, $r)));
    }

    /**
     * Datos para abrir la solicitud de compra ya llena (los lee Compras desde la sesión «compras.prefill»).
     * Compras no conoce a Mantenimiento: solo recibe productos, observación, prioridad, fecha y la referencia.
     */
    public static function prefill(object $r, User $u): array
    {
        $p = $r->prog;
        $plan = $p->plan;
        $f = $p->equipo;
        $unidad = $plan && $plan->MTPL_CADAKM && ! $plan->MTPL_CADAHORAS ? 'km' : 'h';
        $prox = array_filter([
            $p->MTPR_PROXIMAFECHA ? $p->MTPR_PROXIMAFECHA->format('d/m/Y').($p->MTPR_ESTIMADA ? ' (estimado)' : '') : null,
            $p->MTPR_PROXIMALECTURA !== null ? ProgramadorServicio::num($p->MTPR_PROXIMALECTURA).' '.$unidad : null,
        ]);
        $tareas = array_values(array_filter((array) ($plan?->MTPL_TAREAS ?? [])));
        $nombres = implode(', ', array_map(fn ($x) => $x['nombre'], $r->responsables));
        $tipo = ['PREVENTIVO' => 'preventivo', 'INSPECCION' => 'de inspección', 'LEGAL' => 'legal'][$plan?->MTPL_TIPO] ?? 'preventivo';

        $obs = collect([
            'Mantenimiento '.$tipo.' «'.$r->plan.'» del equipo '.$r->codigo.' · '.$r->equipo.($r->grupo ? ' ('.$r->grupo.')' : '').'.',
            ($r->estado === 'VENCIDO' ? '' : 'Próximo a vencer. ').$r->falta.($prox ? ' · Límite: '.implode(' · ', $prox) : '').'.',
            $plan ? 'Intervalo: '.$plan->intervalo_texto.'.' : null,
            $tareas ? 'Tareas: '.Str::limit(implode('; ', $tareas), 500).'.' : null,
            $nombres ? 'Responsables del equipo: '.$nombres.'.' : null,
            'Solicitado desde Mantenimiento por '.Str::title(Str::lower((string) ($u->name ?: $u->username))).'.',
        ])->filter()->implode("\n");

        $items = array_map(fn ($x) => ['descripcion' => Str::limit($x['descripcion'].($x['unidad'] ? ' ('.$x['unidad'].')' : '').' · '.$r->codigo, 290, ''), 'cantidad' => $x['cantidad']], $r->repuestos);
        if (! $items) {
            $items[] = ['descripcion' => Str::limit('Servicio de mantenimiento: '.$r->plan.' · '.$r->codigo.' '.$r->equipo, 290, ''), 'cantidad' => 1];
        }
        $hoy = ProgramadorServicio::hoy();
        $fecha = $p->MTPR_PROXIMAFECHA && $p->MTPR_PROXIMAFECHA->gt($hoy) ? $p->MTPR_PROXIMAFECHA->toDateString() : $hoy->toDateString();

        return [
            'token' => Str::random(24),
            'creado' => now()->timestamp,
            'origen' => static::ORIGEN,
            'origen_id' => $r->id,
            'titulo' => $r->plan.' · '.$r->codigo.' '.$r->equipo,
            'modulo' => 'Mantenimiento',
            'icono' => 'fa-screwdriver-wrench',
            'referencia' => Str::limit('Mantenimiento · '.$r->codigo.' '.$r->equipo.' · '.$r->plan, 300, ''),
            'url' => route('mtto.requerimientos.index').'#req-'.$r->id,
            'volver' => url()->previous(),
            'prioridad' => $r->estado === 'VENCIDO' || $r->prioridad === 'ALTA' ? 'alta' : 'media',
            'fecha' => $fecha,
            'observaciones' => Str::limit($obs, 1990, ''),
            'items' => $items,
            'fuera_ventana' => true,
        ];
    }
}

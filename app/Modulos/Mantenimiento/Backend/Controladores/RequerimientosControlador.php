<?php

namespace App\Modulos\Mantenimiento\Backend\Controladores;

use App\Modulos\Mantenimiento\Backend\Controladores\Concerns\Consultas;
use App\Modulos\Mantenimiento\Backend\Modelos\Responsable;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposServicio;
use App\Modulos\Mantenimiento\Backend\Servicios\RequerimientosServicio as R;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * Mantenimiento · Requerimientos: lo que se acerca o se venció y hay que pedir a compras, con el seguimiento
 * de cada solicitud; y Responsables: quién está a cargo de cada equipo o grupo (uno o varios).
 */
class RequerimientosControlador extends Controller
{
    use Consultas;

    public function index(Request $request)
    {
        $u = $request->user();
        abort_unless(R::listo(), 503, 'Falta ejecutar las migraciones de Mantenimiento (php artisan migrate).');
        abort_unless(R::puedeVer($u), 403);

        $gestor = R::esGestor($u);
        $mios = R::equiposACargo($u);
        $ver = $gestor && $request->query('ver') !== 'mios' ? 'todos' : 'mios';
        $filas = R::pendientes($ver === 'todos' ? null : $mios);

        $q = trim((string) $request->query('q', ''));
        if ($q !== '') {
            $n = Str::lower(Str::ascii($q));
            $filas = $filas->filter(fn ($r) => Str::contains(Str::lower(Str::ascii($r->codigo.' '.$r->equipo.' '.$r->plan.' '.$r->grupo.' '.collect($r->responsables)->pluck('nombre')->implode(' '))), $n))->values();
        }
        $porPedir = $filas->filter(fn ($r) => ! $r->solicitud || ! $r->solicitud->abierta)->values();
        $enCurso = $filas->filter(fn ($r) => $r->solicitud && $r->solicitud->abierta)->values();

        return view('mantenimiento::requerimientos.index', $this->comunes() + [
            'porPedir' => $porPedir, 'enCurso' => $enCurso, 'ver' => $ver, 'q' => $q,
            'gestor' => $gestor, 'esCompras' => R::esCompras($u), 'misEquipos' => count($mios),
            'conCompras' => R::enlazaCompras() && Route::has('compras.solicitudes.create'),
            'vencidos' => $filas->where('estado', 'VENCIDO')->count(),
            'puede' => fn (int $acfi) => R::puedeConfigurar($u, $acfi),
        ]);
    }

    /** Abre la solicitud de compra ya llena para esa rutina. */
    public function solicitar(Request $request, int $programacion)
    {
        $u = $request->user();
        abort_unless(R::listo() && R::enlazaCompras() && Route::has('compras.solicitudes.create'), 503, 'Falta ejecutar las migraciones de Compras y Mantenimiento.');
        $acfi = (int) DB::table('MTTO_PROGRAMACION')->where('MTPR_ID', $programacion)->value('ACFI_ID');
        abort_unless($acfi && R::puedeConfigurar($u, $acfi), 403, 'Solo los responsables del equipo, mantenimiento o compras pueden pedirlo.');

        $r = R::pendientes([$acfi], ['VENCIDO', 'PROXIMO', 'AL DIA', 'SIN DATOS'])->firstWhere('id', $programacion);
        abort_unless($r, 404);
        if ($r->solicitud && $r->solicitud->abierta) {
            flash_alert('Ya se pidió a compras: '.$r->solicitud->codigo.' ('.Str::lower($r->solicitud->label).', por '.$r->solicitud->por.').', 'info');

            return redirect()->to(route('mtto.requerimientos.index').'#req-'.$r->id);
        }
        $request->session()->put('compras.prefill', R::prefill($r, $u));

        return redirect()->route('compras.solicitudes.create');
    }

    /* ---------------- Responsables ---------------- */

    public function responsables(Request $request)
    {
        $u = $request->user();
        abort_unless(R::listo(), 503, 'Falta ejecutar las migraciones de Mantenimiento (php artisan migrate).');
        abort_unless(R::puedeVer($u), 403);
        $gestor = R::esGestor($u);
        $mios = R::equiposACargo($u);

        $asignaciones = DB::table('MTTO_RESPONSABLES as r')->join('users as us', 'us.id', '=', 'r.USER_ID')
            ->leftJoin('ACTIVOS_FICHAS as f', 'f.ACFI_ID', '=', 'r.ACFI_ID')
            ->leftJoin('ACTIVOS_GRUPOS as g', 'g.ACGR_ID', '=', DB::raw('COALESCE("r"."ACGR_ID", "f"."ACGR_ID")'))
            ->whereNull('r.MTRE_FECHAELIMINADO')->whereNull('us.USER_FECHAELIMINADO')
            ->when(! $gestor, fn ($q) => $q->where(fn ($w) => $w->whereIn('r.ACFI_ID', $mios ?: [0])->orWhere('r.USER_ID', $u->id)))
            ->orderBy('us.name')->orderBy('g.ACGR_DESCRIPCION')->orderBy('f.ACFI_CODIGO')
            ->get(['r.MTRE_ID', 'r.USER_ID', 'r.ACFI_ID', 'r.ACGR_ID', 'r.MTRE_CREADOPOR', 'r.MTRE_FECHACREADO', 'us.name', 'us.username', 'us.email',
                'f.ACFI_CODIGO', 'f.ACFI_DESCRIPCION', 'g.ACGR_DESCRIPCION']);
        $porUsuario = $asignaciones->groupBy('USER_ID');

        $equipos = EquiposServicio::consulta()->when(! $gestor, fn ($q) => $q->whereIn('ACFI_ID', $mios ?: [0]))
            ->orderBy('ACFI_CODIGO')->limit(3000)->get(['ACFI_ID', 'ACFI_CODIGO', 'ACFI_DESCRIPCION', 'ACGR_ID']);
        $grupos = $gestor ? DB::table('ACTIVOS_GRUPOS')->whereIn('ACGR_ID', EquiposServicio::consulta()->select('ACGR_ID')->distinct())
            ->orderBy('ACGR_DESCRIPCION')->get(['ACGR_ID', 'ACGR_DESCRIPCION']) : collect();
        $usuarios = DB::table('users')->whereNull('USER_FECHAELIMINADO')->orderBy('name')->limit(3000)->get(['id', 'name', 'username', 'email']);

        return view('mantenimiento::requerimientos.responsables', $this->comunes() + [
            'porUsuario' => $porUsuario, 'equipos' => $equipos, 'grupos' => $grupos, 'usuarios' => $usuarios,
            'gestor' => $gestor, 'yo' => $u->id, 'puede' => fn (?int $acfi) => $acfi ? R::puedeConfigurar($u, $acfi) : $gestor,
        ]);
    }

    public function asignar(Request $request)
    {
        $u = $request->user();
        abort_unless(R::listo(), 503);
        $d = $request->validate([
            'usuarios' => ['required', 'array', 'min:1', 'max:30'],
            'usuarios.*' => ['integer', 'exists:users,id'],
            'alcance' => ['required', 'in:equipo,grupo'],
            'equipos' => ['required_if:alcance,equipo', 'array', 'max:500'],
            'equipos.*' => ['integer'],
            'grupo' => ['required_if:alcance,grupo', 'nullable', 'integer'],
        ], [], ['usuarios' => 'responsables', 'equipos' => 'equipos', 'grupo' => 'grupo']);

        $nuevos = 0;
        DB::transaction(function () use ($d, $u, &$nuevos) {
            $destinos = $d['alcance'] === 'grupo'
                ? [['ACGR_ID' => (int) $d['grupo'], 'ACFI_ID' => null]]
                : array_map(fn ($id) => ['ACFI_ID' => (int) $id, 'ACGR_ID' => null], array_unique($d['equipos'] ?? []));
            foreach ($destinos as $dest) {
                abort_unless($dest['ACGR_ID'] ? R::esGestor($u) : R::puedeConfigurar($u, $dest['ACFI_ID']), 403, 'Solo puedes asignar responsables a tus equipos.');
                foreach (array_unique($d['usuarios']) as $uid) {
                    $existe = Responsable::query()->where('USER_ID', $uid)->where('ACFI_ID', $dest['ACFI_ID'])->where('ACGR_ID', $dest['ACGR_ID'])->exists();
                    if (! $existe) {
                        Responsable::create(['USER_ID' => $uid] + $dest);
                        $nuevos++;
                    }
                }
            }
        });
        flash_alert($nuevos ? 'Responsables asignados ('.$nuevos.').' : 'Esas personas ya estaban asignadas.', $nuevos ? 'success' : 'info');

        return back();
    }

    public function quitar(Request $request, int $responsable)
    {
        $u = $request->user();
        $r = Responsable::query()->findOrFail($responsable);
        abort_unless($r->ACGR_ID ? R::esGestor($u) : R::puedeConfigurar($u, (int) $r->ACFI_ID), 403);
        $r->delete();
        flash_alert('Responsable quitado.', 'success');

        return back();
    }
}

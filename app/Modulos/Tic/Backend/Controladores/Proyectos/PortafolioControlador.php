<?php

namespace App\Modulos\Tic\Backend\Controladores\Proyectos;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\Proyecto;
use App\Modulos\Tic\Backend\Modelos\ProyectoNota;
use App\Modulos\Tic\Backend\Modelos\Tarea;
use App\Modulos\Tic\Backend\Servicios\Proyectos\AnalisisProyectosServicio;
use App\Modulos\Tic\Backend\Servicios\Proyectos\DesarrolloServicio;
use App\Modulos\Tic\Backend\Servicios\Proyectos\ProyectosServicio;
use App\Modulos\Tic\Backend\Servicios\Proyectos\RequerimientosServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Plataforma TI · Proyectos (§3.5): portafolio con estado y fase derivada (D7), ficha, formulario con ROI en vivo,
 * cuadro de ROI del portafolio, requerimientos y comentarios. Reemplaza a ProyectosControlador (kanban por fase de Tic).
 */
class PortafolioControlador extends Controller
{
    use AutorizaProyectos;

    public function __construct()
    {
        $this->middleware('auth');
    }

    protected static function empresa(Request $r): string
    {
        return in_array($r->query('empresa'), PlataformaTiCatalogo::EMPRESAS, true) ? $r->query('empresa') : '';
    }

    public function index(Request $request)
    {
        $this->exigirVer();
        $empresa = self::empresa($request);
        $estado = in_array($request->query('estado'), PlataformaTiCatalogo::ESTADOS_PROYECTO, true) ? $request->query('estado') : '';
        $hoy = ProyectosServicio::hoy();
        $todos = Proyecto::query()->with('tareas')->when($empresa, fn ($q) => $q->where('TIPR_EMPRESA', $empresa))->get();
        $nombres = ProyectosServicio::nombres($todos->pluck('TIPR_RESPONSABLE')->all());
        $filas = $todos->map(fn ($p) => [
            'p' => $p, 'n' => $p->tareas->count(), 'hechas' => $p->tareas->where('TIPT_ESTADO', 'Hecha')->count(),
            'avance' => ProyectosServicio::avance($p, $p->tareas), 'atras' => ProyectosServicio::atrasado($p, $hoy),
            'responsable' => $nombres[$p->TIPR_RESPONSABLE] ?? ($p->TIPR_RESPONSABLECORREO ?: null),
        ])->sort(fn ($a, $b) => ($b['atras'] <=> $a['atras']) ?: strcmp($a['p']->TIPR_FECHAFINPLAN?->format('Y-m-d') ?? '9', $b['p']->TIPR_FECHAFINPLAN?->format('Y-m-d') ?? '9'))->values();
        $activos = $filas->filter(fn ($f) => in_array($f['p']->TIPR_ESTADO, ProyectosServicio::ACTIVOS, true));
        $cap = $this->capacidades();

        return view('tic::pti-proyectos.index', $cap + [
            'filas' => $estado ? $filas->filter(fn ($f) => $f['p']->TIPR_ESTADO === $estado)->values() : $filas,
            'conteoEstado' => $filas->countBy(fn ($f) => $f['p']->TIPR_ESTADO)->all(),
            'kpi' => ['total' => $filas->count(), 'activos' => $activos->count(), 'atrasados' => $filas->where('atras', true)->count(),
                'avance' => $activos->count() ? (int) round($activos->avg('avance')) : 0],
            'roi' => $cap['costos'] ? (new AnalisisProyectosServicio)->portafolio($empresa) : null,
            'empresa' => $empresa, 'estado' => $estado, 'hoy' => $hoy,
        ]);
    }

    protected function formulario(Proyecto $p)
    {
        $equipo = ProyectosServicio::equipo();
        if ($p->TIPR_RESPONSABLE && ! $equipo->has((int) $p->TIPR_RESPONSABLE)) {
            $equipo->put((int) $p->TIPR_RESPONSABLE, ['nombre' => (ProyectosServicio::nombres([$p->TIPR_RESPONSABLE])[$p->TIPR_RESPONSABLE] ?? 'Usuario '.$p->TIPR_RESPONSABLE).' (fuera del equipo)', 'email' => '']);
        }

        return view('tic::pti-proyectos.form', $this->capacidades() + ['p' => $p, 'equipo' => $equipo]);
    }

    public function create(Request $request)
    {
        $this->exigirEditar();
        $emp = self::empresa($request) ?: PlataformaTiCatalogo::EMPRESAS[0];

        return $this->formulario(new Proyecto(['TIPR_EMPRESA' => $emp, 'TIPR_ESTADO' => 'Planeado', 'TIPR_PRIORIDAD' => 'media', 'TIPR_LINEA' => 'Desarrollo', 'TIPR_HORIZONTEMESES' => 12]));
    }

    public function edit(Proyecto $proyecto)
    {
        $this->exigirEditar();

        return $this->formulario($proyecto);
    }

    public function store(Request $request)
    {
        $this->exigirEditar();
        $p = (new ProyectosServicio)->guardarProyecto($request->all());
        flash_alert('Proyecto '.$p->codigo.' guardado.', 'success');

        return redirect()->route('tic.pti.proyectos.show', $p->TIPR_ID);
    }

    public function update(Request $request, Proyecto $proyecto)
    {
        $this->exigirEditar();
        (new ProyectosServicio)->guardarProyecto($request->all(), $proyecto);
        flash_alert('Proyecto '.$proyecto->codigo.' guardado.', 'success');

        return redirect()->route('tic.pti.proyectos.show', $proyecto->TIPR_ID);
    }

    public function destroy(Proyecto $proyecto)
    {
        $this->exigirAdmin();
        $cod = $proyecto->codigo;
        (new ProyectosServicio)->borrarProyecto($proyecto);
        flash_alert('Proyecto '.$cod.' eliminado con sus tareas.', 'success');

        return redirect()->route('tic.pti.proyectos.index');
    }

    public function show(Proyecto $proyecto)
    {
        $this->exigirVer();
        $cap = $this->capacidades();
        $hoy = ProyectosServicio::hoy();
        $tareas = Tarea::where('TIPR_ID', $proyecto->TIPR_ID)->orderBy('TIPT_ORDEN')->orderBy('TIPT_ID')->get();
        $an = new AnalisisProyectosServicio;
        $dev = collect((new DesarrolloServicio($an))->calcular($cap['costos'])['proyectos'])->firstWhere('_id', $proyecto->TIPR_ID);
        $notas = ProyectoNota::where(fn ($q) => $q->where('TIPR_ID', $proyecto->TIPR_ID)->orWhereIn('TIPT_ID', $tareas->pluck('TIPT_ID')))->orderByDesc('TIPN_FECHACREADO')->orderByDesc('TIPN_ID')->get();
        $ids = array_merge([$proyecto->TIPR_RESPONSABLE], $tareas->pluck('TIPT_RESPONSABLE')->all());

        return view('tic::pti-proyectos.show', $cap + [
            'p' => $proyecto, 'tareas' => $tareas, 'notas' => $notas, 'nombres' => ProyectosServicio::nombres($ids), 'hoy' => $hoy,
            'avance' => ProyectosServicio::avance($proyecto, $tareas), 'atrasado' => ProyectosServicio::atrasado($proyecto, $hoy),
            'horasTarea' => $an->horasPorTarea(), 'dev' => $dev, 'req' => RequerimientosServicio::lista($proyecto),
            'roi' => $cap['costos'] ? $an->roiProyecto($proyecto->TIPR_ID) : null,
            'equipo' => ProyectosServicio::equipo(), 'fases' => ProyectosServicio::fases(),
            'proyectosLista' => Proyecto::orderBy('TIPR_ID')->get(['TIPR_ID', 'TIPR_CODIGOPTI', 'TIPR_NOMBRE']),
        ]);
    }

    /** ROI en vivo del formulario (api_roiProyecto): proyecto guardado o borrador nuevo. Admin y Gerencia. */
    public function roi(Request $request, ?Proyecto $proyecto = null)
    {
        $this->exigirCostos();
        $r = (new AnalisisProyectosServicio)->roiProyecto($proyecto?->TIPR_ID, $request->only(['BeneficioMensual', 'MinutosTarea', 'VecesMes', 'CostoDirecto', 'CostoMensual', 'HorizonteMeses', 'Obligatorio', 'Estado']));
        abort_if($r === null, 404, 'No encontré el proyecto.');

        return response()->json($r);
    }

    /** Comentario del proyecto o de una de sus tareas (api_addComentario). */
    public function comentar(Request $request, Proyecto $proyecto)
    {
        $this->exigirEditar();
        $tarea = $request->filled('tarea') ? Tarea::where('TIPR_ID', $proyecto->TIPR_ID)->find((int) $request->input('tarea')) : null;
        (new ProyectosServicio)->nota($proyecto, $tarea, (string) $request->input('texto'), ! $request->boolean('interna'));
        flash_alert('Comentario guardado.', 'success');

        return redirect()->to(route('tic.pti.proyectos.show', $proyecto->TIPR_ID).'#comentarios');
    }
}

<?php

namespace App\Modulos\Tic\Backend\Controladores\Proyectos;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\Proyecto;
use App\Modulos\Tic\Backend\Modelos\Tarea;
use App\Modulos\Tic\Backend\Servicios\Proyectos\AnalisisProyectosServicio;
use App\Modulos\Tic\Backend\Servicios\Proyectos\ProyectosServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Plataforma TI · Tablero de tareas (§3.5, tableroTareas html:3203-3253): una columna por estado, filtros por proyecto,
 * responsable y compañía; se mueven arrastrando (o desde la ventana de la tarea en el celular). Tareas sueltas incluidas.
 */
class TareasControlador extends Controller
{
    use AutorizaProyectos;

    public function __construct()
    {
        $this->middleware('auth');
    }

    /** Datos de una tarea para la ventana de edición (JS). */
    public static function json(Tarea $t, array $horas = [], array $nombres = []): array
    {
        return (new ProyectosServicio)->datosTarea($t) + [
            'id' => $t->TIPT_ID, 'codigo' => $t->codigo, 'horasReal' => $horas[$t->TIPT_ID] ?? 0,
            'responsableNombre' => $nombres[$t->TIPT_RESPONSABLE] ?? ($t->TIPT_RESPONSABLECORREO ?: ''),
            'Cierre' => $t->TIPT_FECHAHECHA?->format('Y-m-d'), 'Inicio' => $t->TIPT_FECHAINICIO?->format('Y-m-d'),
        ];
    }

    public function tablero(Request $request)
    {
        $this->exigirVer();
        $empresa = in_array($request->query('empresa'), PlataformaTiCatalogo::EMPRESAS, true) ? $request->query('empresa') : '';
        $proy = (int) $request->query('proyecto');
        $resp = (int) $request->query('responsable');
        $hoy = ProyectosServicio::hoy();
        $tareas = Tarea::query()->with('proyecto:TIPR_ID,TIPR_CODIGOPTI,TIPR_NOMBRE')
            ->when($empresa, fn ($q) => $q->where('TIPT_EMPRESA', $empresa))
            ->when($proy, fn ($q) => $q->where('TIPR_ID', $proy))
            ->when($resp, fn ($q) => $q->where('TIPT_RESPONSABLE', $resp))
            ->get()->sortBy(fn ($t) => $t->TIPT_FECHALIMITE?->format('Y-m-d') ?? '9');
        $nombres = ProyectosServicio::nombres($tareas->pluck('TIPT_RESPONSABLE')->all());
        $horas = (new AnalisisProyectosServicio($hoy))->horasPorTarea();

        return view('tic::pti-proyectos.tablero', $this->capacidades() + [
            'columnas' => collect(PlataformaTiCatalogo::ESTADOS_TAREA)->mapWithKeys(fn ($e) => [$e => $tareas->where('TIPT_ESTADO', $e)->values()]),
            'datos' => $tareas->mapWithKeys(fn ($t) => [$t->TIPT_ID => self::json($t, $horas, $nombres)]),
            'nombres' => $nombres, 'hoy' => $hoy, 'empresa' => $empresa, 'proyecto' => $proy, 'responsable' => $resp,
            'proyectosLista' => Proyecto::when($empresa, fn ($q) => $q->where('TIPR_EMPRESA', $empresa))->orderBy('TIPR_ID')->get(['TIPR_ID', 'TIPR_CODIGOPTI', 'TIPR_NOMBRE', 'TIPR_ESTADO']),
            'equipo' => ProyectosServicio::equipo(), 'fases' => ProyectosServicio::fases(),
        ]);
    }

    protected function respuesta(Request $request, Tarea $t, string $msg)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'mensaje' => $msg, 'tarea' => self::json($t->fresh(), [], ProyectosServicio::nombres([$t->TIPT_RESPONSABLE])),
                'proyectoEstado' => $t->TIPR_ID ? Proyecto::whereKey($t->TIPR_ID)->value('TIPR_ESTADO') : null]);
        }
        flash_alert($msg, 'success');

        return back();
    }

    public function store(Request $request)
    {
        $this->exigirEditar();
        $t = (new ProyectosServicio)->guardarTarea($request->all());

        return $this->respuesta($request, $t, 'Tarea '.$t->codigo.' creada.');
    }

    public function update(Request $request, Tarea $tarea)
    {
        $this->exigirEditar();
        $t = (new ProyectosServicio)->guardarTarea($request->all(), $tarea);

        return $this->respuesta($request, $t, 'Tarea '.$t->codigo.' guardada.');
    }

    /** Cambia el estado desde el tablero. */
    public function mover(Request $request, Tarea $tarea)
    {
        $this->exigirEditar();
        $request->validate(['estado' => 'required|in:'.implode(',', PlataformaTiCatalogo::ESTADOS_TAREA)], ['estado.in' => 'Estado no válido.']);
        $t = (new ProyectosServicio)->moverTarea($tarea, $request->input('estado'));

        return $this->respuesta($request, $t, 'Tarea '.$t->codigo.' en «'.$t->TIPT_ESTADO.'».');
    }

    public function destroy(Request $request, Tarea $tarea)
    {
        $this->exigirAdmin();
        $cod = $tarea->codigo;
        (new ProyectosServicio)->borrarTarea($tarea);
        if ($request->expectsJson()) {
            return response()->json(['ok' => true, 'mensaje' => 'Tarea '.$cod.' eliminada.']);
        }
        flash_alert('Tarea '.$cod.' eliminada.', 'success');

        return back();
    }
}

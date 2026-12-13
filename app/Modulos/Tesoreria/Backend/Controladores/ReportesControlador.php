<?php

namespace App\Modulos\Tesoreria\Backend\Controladores;

use App\Modulos\Tesoreria\Backend\Modelos\Fuente;
use App\Modulos\Tesoreria\Backend\Modelos\Reporte;
use App\Modulos\Tesoreria\Backend\Servicios\ConstructorConsultaServicio;
use App\Modulos\Tesoreria\Backend\Servicios\MovimientosServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ReportesHojasServicio;
use App\Modulos\Tesoreria\Backend\Servicios\ReportesPlantillasServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Constructor de reportes de Tesorería: lista, editor visual, visor, guardar/duplicar/borrar, fijar y plantillas.
 * Los datos de la tabla y las exportaciones están en ReportesDatosController.
 */
class ReportesControlador extends Controller
{
    public function __construct(private ConstructorConsultaServicio $consulta, private MovimientosServicio $movimientos) {}

    public function index(Request $request)
    {
        $u = $request->user();
        $reportes = Reporte::visiblesPara($u)->with('duenio:id,name,username')->orderByDesc('FIRE_FIJADO')->orderBy('FIRE_NOMBRE')->get();
        abort_unless($u->can('fin-ver') || $u->can('fin-reportes') || $reportes->isNotEmpty(), 403);

        return view('tesoreria::reportes.index', [
            'mios' => $reportes->where('USER_ID', $u->id)->values(),
            'compartidos' => $reportes->where('USER_ID', '!=', $u->id)->values(),
            'plantillas' => ReportesPlantillasServicio::todas(),
            'puedeCrear' => $u->can('fin-reportes'),
            'hayDatos' => (bool) $this->movimientos->cargaActiva(),
        ]);
    }

    public function crear(Request $request)
    {
        $config = ['filas' => ['grupo1'], 'columnas' => 'mes', 'valores' => [['campo' => 'saldo', 'op' => 'suma']]];
        $nombre = 'Reporte nuevo';
        $descripcion = '';
        $plantilla = null;
        if ($clave = $request->query('plantilla')) {
            $p = ReportesPlantillasServicio::todas()[$clave] ?? abort(404);
            [$config, $nombre, $descripcion, $plantilla] = [$p['config'], $p['nombre'], $p['descripcion'], $clave];
        } elseif ($id = $request->query('copiar')) {
            $r = Reporte::findOrFail($id);
            abort_unless($r->puedeVer($request->user()), 403);
            [$config, $nombre, $descripcion] = [$r->FIRE_CONFIG, $r->FIRE_NOMBRE.' (copia)', $r->FIRE_DESCRIPCION];
        }
        $reporte = new Reporte([
            'FIRE_NOMBRE' => $nombre, 'FIRE_DESCRIPCION' => $descripcion, 'FIRE_CONFIG' => $this->consulta->normalizar($config),
            'FIRE_VISIBILIDAD' => 'privado', 'FIRE_ROLES' => [], 'FIRE_FIJADO' => false, 'FIRE_PLANTILLA' => $plantilla,
        ]);

        return $this->editor($reporte);
    }

    public function editar(Request $request, Reporte $reporte)
    {
        abort_unless($reporte->puedeEditar($request->user()), 403, 'Solo el dueño del reporte (o un administrador de Tesorería) puede editarlo. Use «Duplicar» para hacer su propia versión.');

        return $this->editor($reporte);
    }

    protected function editor(Reporte $reporte)
    {
        return view('tesoreria::reportes.editor', $this->datosPantalla($reporte) + [
            'roles' => DB::table('roles')->orderBy('name')->get(['name', 'display_name'])->map(fn ($r) => ['name' => $r->name, 'label' => $r->display_name ?: $r->name])->all(),
            'visibilidades' => Reporte::VISIBILIDADES,
        ]);
    }

    public function ver(Request $request, Reporte $reporte)
    {
        $u = $request->user();
        abort_unless($reporte->puedeVer($u), 403, 'Este reporte no está compartido con usted. Pídale al dueño que lo comparta.');

        return view('tesoreria::reportes.ver', $this->datosPantalla($reporte) + [
            'puedeEditar' => $reporte->puedeEditar($u),
            'puedeCrear' => $u->can('fin-reportes'),
            'puedeFiltrarTodo' => $u->can('fin-ver') || $u->can('fin-reportes'),
        ]);
    }

    protected function datosPantalla(Reporte $reporte): array
    {
        $config = $this->consulta->normalizar($reporte->FIRE_CONFIG ?: []);
        $anios = $this->movimientos->anios($config['fuente']);

        return [
            'reporte' => $reporte,
            'config' => $config,
            'campos' => $this->consulta->camposParaEditor($config['fuente']),
            'anios' => $anios,
            'companias' => $this->movimientos->companias($config['fuente']),
            'opciones' => [
                'operaciones' => ConstructorConsultaServicio::OPERACIONES, 'signos' => ConstructorConsultaServicio::SIGNOS,
                'formatos' => ConstructorConsultaServicio::FORMATOS, 'graficas' => ConstructorConsultaServicio::GRAFICAS,
            ],
        ];
    }

    public function guardar(Request $request)
    {
        $datos = $this->validar($request);
        $reporte = Reporte::create($datos + ['USER_ID' => $request->user()->id, 'FIRE_PLANTILLA' => $request->input('plantilla') ?: null]);

        return response()->json(['ok' => true, 'id' => $reporte->FIRE_ID, 'url' => route('fin.reportes.ver', $reporte), 'editar' => route('fin.reportes.editar', $reporte), 'mensaje' => 'Reporte guardado.']);
    }

    public function actualizar(Request $request, Reporte $reporte)
    {
        abort_unless($reporte->puedeEditar($request->user()), 403);
        $reporte->update($this->validar($request));

        return response()->json(['ok' => true, 'id' => $reporte->FIRE_ID, 'url' => route('fin.reportes.ver', $reporte), 'editar' => route('fin.reportes.editar', $reporte), 'mensaje' => 'Cambios guardados.']);
    }

    protected function validar(Request $request): array
    {
        $request->validate([
            'nombre' => 'required|string|max:120',
            'descripcion' => 'nullable|string|max:500',
            'config' => 'required|array',
            'visibilidad' => 'required|in:'.implode(',', array_keys(Reporte::VISIBILIDADES)),
            'roles' => 'nullable|array|max:30',
            'roles.*' => 'string|max:100',
            'fijado' => 'nullable|boolean',
        ], [], ['nombre' => 'nombre del reporte']);
        $config = $this->consulta->normalizar($request->input('config'));
        if ($err = $this->consulta->erroresFormulas($config)) {
            abort(response()->json(['ok' => false, 'mensaje' => 'Revise la fórmula «'.$config['calculos'][array_key_first($err)]['nombre'].'»: '.reset($err)], 422));
        }
        $roles = array_values(array_intersect((array) $request->input('roles', []), DB::table('roles')->pluck('name')->all()));
        if ($request->input('visibilidad') === 'roles' && ! $roles) {
            abort(response()->json(['ok' => false, 'mensaje' => 'Elija al menos un rol que pueda ver el reporte, o cambie «Quién lo ve».'], 422));
        }

        return [
            'FIRE_NOMBRE' => trim($request->input('nombre')),
            'FIRE_DESCRIPCION' => $request->input('descripcion'),
            'FIRE_CONFIG' => $config,
            'FIFU_ID' => Fuente::where('FIFU_CLAVE', $config['fuente'])->value('FIFU_ID'),
            'FIRE_VISIBILIDAD' => $request->input('visibilidad'),
            'FIRE_ROLES' => $roles,
            'FIRE_FIJADO' => $request->boolean('fijado'),
        ];
    }

    public function duplicar(Request $request, Reporte $reporte)
    {
        abort_unless($reporte->puedeVer($request->user()) && $request->user()->can('fin-reportes'), 403);
        $copia = $reporte->replicate(['FIRE_CREADOPOR', 'FIRE_FECHACREADO', 'FIRE_MODIFICADOPOR', 'FIRE_FECHAMODIFICADO']);
        $copia->fill(['FIRE_NOMBRE' => mb_substr($reporte->FIRE_NOMBRE.' (copia)', 0, 120), 'USER_ID' => $request->user()->id, 'FIRE_VISIBILIDAD' => 'privado', 'FIRE_FIJADO' => false, 'FIRE_ROLES' => []]);
        $copia->save();

        flash_alert('Se creó una copia privada. Ajústela y guarde.', 'success');

        return redirect()->route('fin.reportes.editar', $copia);
    }

    public function eliminar(Request $request, Reporte $reporte)
    {
        abort_unless($reporte->puedeEditar($request->user()), 403);
        $reporte->delete();

        flash_alert('Reporte «'.$reporte->FIRE_NOMBRE.'» eliminado.', 'success');

        return redirect()->route('fin.reportes.index');
    }

    public function fijar(Request $request, Reporte $reporte)
    {
        abort_unless($reporte->puedeEditar($request->user()), 403);
        $reporte->update(['FIRE_FIJADO' => ! $reporte->FIRE_FIJADO]);

        flash_alert($reporte->FIRE_FIJADO ? 'Reporte fijado en el inicio de Tesorería.' : 'Reporte quitado del inicio de Tesorería.', 'success');

        return back();
    }

    public function plantillas(Request $request)
    {
        $n = ReportesPlantillasServicio::crearPara($request->user()->id, $this->consulta);

        flash_alert($n ? "Se crearon $n reportes a partir de las plantillas (compartidos con el equipo de Tesorería)." : 'Ya tenía todos los reportes de las plantillas.', 'success');

        return redirect()->route('fin.reportes.index');
    }

    /** Crea (o actualiza) un reporte por cada pestaña del libro de Tesorería (config/tesoreria-hojas.php). */
    public function hojas(Request $request)
    {
        [$c, $a] = ReportesHojasServicio::crearPara($request->user()->id, $this->consulta);

        flash_alert("Reportes de las hojas del libro: $c nuevos y $a actualizados (compartidos con el equipo de Tesorería).", 'success');

        return redirect()->route('fin.reportes.index');
    }
}

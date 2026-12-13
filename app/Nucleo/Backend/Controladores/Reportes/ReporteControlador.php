<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Modelos\Report;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Arr;

class ReporteControlador extends Controller
{
    /** Reportes que comparten el mismo filtro: nombre del reporte => formulario común (Vistas/reportes/forms). */
    protected const FORMULARIOS = [
        'TiemposServicios' => 'rango-fechas',
        'detailIndisponibilidadesFluviales' => 'rango-fechas',
        'detailTiemposFluviales' => 'rango-fechas',
        'summaryTiemposFluviales' => 'rango-fechas',
        'tanqueos' => 'rango-fechas',
        'tiemposRutas' => 'rango-fechas',
        'FrecuenciaRutas' => 'rango-fechas',
        'Novedades' => 'rango-fechas',
        'ProductividadAuxiliares' => 'rango-fechas',
        'TiemposCargues' => 'rango-fechas',
        'DotacionesInventariosEntradas' => 'rango-fechas',
        'DotacionesInventariosSalidas' => 'rango-fechas',
        'AsistenciasJornadasCargues' => 'rango-fechas',
        'detailTramites' => 'rango-fechas',
        'detalleCargue' => 'rango-fechas',
        'getDeptCiudades' => 'sin-filtros',
        'avanceOrdenesServicio' => 'rango-fechas-cliente',
        'avanceOrdenesServicioRecurso' => 'rango-fechas-cliente',
        'detailApuntamientos' => 'rango-fechas-cliente',
        'indicadorEficiencia' => 'rango-fechas-cliente',
    ];

    protected $class = Report::class;

    protected $data = null;

    public function __construct()
    {
        $this->middleware('auth');
        $this->middleware('permission:reportes');
        $this->data = parent::getRequest();
    }

    /**
     * Muestra una lista de los registros.
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $reports = $this->getReports();

        $arrReports = [];
        foreach ($reports as $i => $value) {
            $arrReports[$value['REPO_TAG']][$value['REPO_NAME']] = $value['REPO_TITLE'];
        }

        return view('nucleo::reportes.index', compact('reports', 'arrReports'));
    }

    /**
     * Retorna una vista en json para que sea renderizada por Jquery
     *
     * @return Response json
     */
    public function viewForm($nameForm)
    {
        // Auditoría 2026-12: el formulario es el del reporte (REPO_NAME): mismo filtro por rol que index.
        abort_unless(is_string($nameForm) && preg_match('/^[A-Za-z0-9_-]{1,100}$/', $nameForm), 404);
        $this->autorizarReporte($nameForm);

        $vista = 'nucleo::reportes.forms.'.(static::FORMULARIOS[$nameForm] ?? 'formRep'.$nameForm);
        abort_unless(view()->exists($vista), 404);

        return response()->json(view($vista)->render());
    }

    /**
     * Retorna una vista en json para que sea renderizada por Jquery
     *
     * @param  string  $REPO_NAME
     * @return Response json
     */
    public function getData($REPO_NAME)
    {
        $report = Report::where('REPO_NAME', $REPO_NAME)->firstOrFail();
        $this->autorizarReporte($REPO_NAME);
        [$controller, $action] = explode('@', $report->REPO_CONTROLLER);
        $controller = '\\App\\Http\\Controllers\\Reportes\\'.$controller;

        return (new $controller)->$action($report->REPO_CHART_COLUMN, $report->REPO_CHART_TYPE);
    }

    /**
     *  Se construye una respuesta json con los datos para construir el datatable en la vista.
     *
     * @param  QueryBuilder  $query
     * @param  string  $columnChart
     * @return Response json
     */
    protected function buildJson($query, $columnChart = null, ?array $columnsExclude = null)
    {
        $colletion = $query instanceof Builder ? $query->get() : $query;
        $keys = $data = [];

        if (! $colletion->isEmpty()) {
            $keys = array_keys($colletion->first()->toArray());

            if (count((array) $columnsExclude) > 0) {
                foreach ($columnsExclude as $column) {
                    unset($keys[array_search($column, $keys)]);
                }

                $data = array_map(function ($arr) use ($columnsExclude) {
                    foreach ($columnsExclude as $column) {
                        unset($arr[$column]);
                    }

                    return Arr::flatten($arr);
                }, $colletion->toArray());
            } else {
                $data = array_map(function ($arr) {
                    return Arr::flatten($arr);
                }, $colletion->toArray());
            }

            return response()->json(compact('keys', 'data', 'columnChart'));
        } else {
            return response()->json(['data' => 0]);
        }
    }

    /**
     * Auditoría 2026-12: antes bastaba el permiso genérico «reportes» para pedir cualquier reporte por nombre.
     * Ahora el rol del usuario debe tener el reporte (report_role) y estar habilitado; admin/owner sin filtro.
     */
    protected function autorizarReporte(string $nombre): void
    {
        $user = \Auth::guard('web')->user();
        if ($user && $user->hasAnyRole(['admin', 'owner'])) {
            return;
        }
        $rolesIds = $user ? $user->roles->pluck('id')->toArray() : [];
        $ok = Report::where('REPO_NAME', $nombre)
            ->where('REPO_ENABLE', true)
            ->whereHas('roles', fn ($q) => $q->whereIn('id', $rolesIds))
            ->exists();
        abort_unless($ok, 403, 'Su rol no tiene acceso a este reporte.');
    }

    /**
     *  Obtener los reportes a los cuales tiene permiso el rol del usuario.
     *
     * @return Response json
     */
    private function getReports()
    {
        $user = \Auth::guard('web')->user();
        $rolesIds = $user->roles->pluck('id')->toArray();
        $reports = Report::whereHas('roles', function ($query) use ($rolesIds) {
            $query->whereIn('id', $rolesIds);
        })
            ->where('REPO_ENABLE', true)
            ->orderBy('REPO_TAG')
            ->orderBy('REPO_TITLE')
            ->get();

        return $reports->toArray();
    }
}

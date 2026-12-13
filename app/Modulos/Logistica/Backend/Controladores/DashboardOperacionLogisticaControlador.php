<?php

namespace App\Modulos\Logistica\Backend\Controladores;

use App\Modulos\Logistica\Backend\Modelos\TiempoServicio;
use App\Modulos\Tableros\Backend\Controladores\DashboardControlador;

class DashboardOperacionLogisticaControlador extends DashboardControlador
{
    protected $class = Logistico::class;

    public function __construct()
    {
        parent::__construct();
        $this->route = $this->route.'.dashboard';
    }

    /**
     * Página principal del sistema
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $path = $this->nameClass;

        return view($this->vista.'.dashboard', compact('path') + $this->arrayCharts());
    }

    /**
     * Retorna los valores para las tabletas.
     *
     * @return Response
     */
    public function arrayCharts()
    {
        $panels = [
            [
                'id' => '1', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Viajes del Mes', 'func' => 'countCantidadViajes',
                'color' => 'blue', 'icon' => 'bus',
            ], [
                'id' => '2', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Cargue / Descargue', 'func' => 'countViajesCategoria',
                'color' => 'blue', 'icon' => 'bus',
            ], [
                'id' => '3', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Tiempo Promedio (m)', 'func' => 'sumPromedioTiempoViajes',
                'color' => 'gray', 'icon' => 'stopwatch',
            ], [
                'id' => '4', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Viajes a Tiempo', 'func' => 'countViajesCalificacionOk',
                'color' => 'green', 'icon' => 'check-circle',
            ], [
                'id' => '5', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Viajes con Retraso', 'func' => 'countViajesCalificacionNc',
                'color' => 'red', 'icon' => 'times-circle',
            ], [
                'id' => '6', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Promedio Retraso', 'func' => 'sumPromedioTiempoViajesRetraso',
                'color' => 'yellow', 'icon' => 'clock',
            ], [
                'id' => '7', 'tab' => 0, 'type' => 'chart',
                'title' => 'Viajes x Destino (Cargue)',
                'column' => 'col-xs-12 col-md-8',
                'chart' => [
                    'url' => $this->nameClass.'/countViajesPorDestino',
                    'title' => 'Viajes x Destino (Cargue)',
                    'columnX' => 'TISE_DESTINO',
                    'columnY' => 'cantidad',
                    'type' => 'bar',
                ],
            ], [
                'id' => '8', 'tab' => 0, 'type' => 'chart',
                'title' => 'Viajes x Origen (Descargue)',
                'column' => 'col-xs-12 col-md-8',
                'chart' => [
                    'url' => $this->nameClass.'/countViajesPorDestinoDescargue',
                    'title' => 'Viajes x Origen (Descargue)',
                    'columnX' => 'TISE_ORIGEN',
                    'columnY' => 'cantidad',
                    'type' => 'bar',
                ],
            ], [
                'id' => '9', 'tab' => 0, 'type' => 'chart',
                'title' => 'Viajes x Turno',
                'column' => 'col-xs-8 col-md-4',
                'chart' => [
                    'url' => $this->nameClass.'/countViajesPorTurno',
                    'title' => 'Viajes x Turno',
                    'columnX' => 'TISE_TURNO',
                    'columnY' => 'cantidad',
                    'type' => 'bar',
                ],
            ], [
                'id' => '10', 'tab' => 0, 'type' => 'chart',
                'title' => 'Tiempo Promedio x Turno',
                'column' => 'col-xs-8 col-md-4',
                'chart' => [
                    'url' => $this->nameClass.'/sumTiempoPromedioPorTurno',
                    'title' => 'Viajes x Turno',
                    'columnX' => 'TISE_TURNO',
                    'columnY' => 'cantidad',
                    'type' => 'bar',
                ],
            ], [
                'id' => '11', 'tab' => 0, 'type' => 'chart',
                'title' => 'Representación Viajes x Turno (%)',
                'column' => 'col-xs-8 col-md-4',
                'chart' => [
                    'url' => $this->nameClass.'/sumViajesPromedioPorTurno',
                    'title' => 'Proporción de Viajes x Turno',
                    'columnX' => 'TISE_TURNO',
                    'columnY' => 'cantidad',
                    'type' => 'pie',
                ],
            ],
        ];

        $tabs = [
            'O. Logística',
        ];

        return compact('panels', 'tabs');
    }

    /**
     * Retorna los valores para las tabletas.
     *
     * @return Response
     */
    public function getDataPills()
    {
        $data = [
            'countCantidadViajes' => $this->countCantidadViajes(),
            'countViajesCategoria' => $this->countViajesCategoria(),
            'sumPromedioTiempoViajes' => $this->sumPromedioTiempoViajes(),
            'countViajesCalificacionOk' => $this->countViajesCalificacionOk(),
            'countViajesCalificacionNc' => $this->countViajesCalificacionNc(),
            'sumPromedioTiempoViajesRetraso' => $this->sumPromedioTiempoViajesRetraso(),
            'countViajesPorDestino' => $this->countViajesPorDestino(),
            'countViajesPorDestinoDescargue' => $this->countViajesPorDestinoDescargue(),
            'countViajesPorTurno' => $this->countViajesPorTurno(),
            'sumTiempoPromedioPorTurno' => $this->sumTiempoPromedioPorTurno(),
            'sumViajesPromedioPorTurno' => $this->sumViajesPromedioPorTurno(),
        ];

        return response()->json([
            'status' => 'OK',
            'data' => $data,
        ]);
    }

    /**
     * Cuenta la cantidad de viajes realizados en el mes en curso
     *
     * @return int
     */
    public function countCantidadViajes()
    {
        $query = TiempoServicio::addFilters($this->filters);

        return $query->count();
    }

    /**
     * Cuenta la cantidad de viajes realizados en el mes en curso
     *
     * @return string
     */
    public function countViajesCategoria()
    {
        $dataCargue = TiempoServicio::addFilters($this->filters)
            ->where('TISE_PROCESO', 'CARGUE');

        $dataDescargue = TiempoServicio::addFilters($this->filters)
            ->where('TISE_PROCESO', 'DESCARGUE');

        return $dataCargue->count().' / '.$dataDescargue->count();
    }

    /**
     * Determina el tiempo promedio de los viajes realizados en el mes en curso
     *
     * @return string
     */
    public function sumPromedioTiempoViajes()
    {
        $dataCargue = TiempoServicio::addFilters($this->filters)
            ->where('TISE_PROCESO', 'CARGUE')
            ->avg('TISE_METRICA');

        $dataDescargue = TiempoServicio::addFilters($this->filters)
            ->where('TISE_PROCESO', 'DESCARGUE')
            ->avg('TISE_METRICA');

        return round($dataCargue, 1).' / '.round($dataDescargue, 1);
    }

    /**
     * Determina la cantidad de viajes a tiempo (calificación OK)
     *
     * @return Response
     */
    private function countViajesCalificacionOk()
    {
        $dataCargue = TiempoServicio::addFilters($this->filters)
            ->where('TISE_CALIFICACION', 'OK')->where('TISE_PROCESO', 'CARGUE')->count();

        $dataDescargue = TiempoServicio::addFilters($this->filters)
            ->where('TISE_CALIFICACION', 'OK')->where('TISE_PROCESO', 'DESCARGUE')->count();

        return $dataCargue.' / '.$dataDescargue;
    }

    /**
     * Determina la cantidad de viajes a destiempo (calificación NC)
     *
     * @return Response
     */
    private function countViajesCalificacionNc()
    {
        $dataCargue = TiempoServicio::addFilters($this->filters)
            ->where('TISE_CALIFICACION', 'NC')->where('TISE_PROCESO', 'CARGUE')->count();

        $dataDescargue = TiempoServicio::addFilters($this->filters)
            ->where('TISE_CALIFICACION', 'NC')->where('TISE_PROCESO', 'DESCARGUE')->count();

        return $dataCargue.' / '.$dataDescargue;
    }

    /**
     * Determina el tiempo promedio de los viajes con retraso
     *
     * @return Response
     */
    private function sumPromedioTiempoViajesRetraso()
    {
        $dataCargue = TiempoServicio::addFilters($this->filters)
            ->where('TISE_PROCESO', 'CARGUE')
            ->where('TISE_CALIFICACION', 'NC')
            ->avg('TISE_METRICA');

        $dataDescargue = TiempoServicio::addFilters($this->filters)
            ->where('TISE_PROCESO', 'DESCARGUE')
            ->where('TISE_CALIFICACION', 'NC')
            ->avg('TISE_METRICA');

        return round($dataCargue, 1).' / '.round($dataDescargue, 1);
    }

    /**
     * Viajes por Destino
     *
     * @return json
     */
    public function countViajesPorDestino()
    {
        $query = TiempoServicio::select([
            'TISE_DESTINO',
            \DB::raw('count(*) as CANTIDAD'),
        ])
            ->addFilters($this->filters)
            ->where('TISE_PROCESO', 'CARGUE')
            ->groupBy('TISE_DESTINO')
            ->orderBy(\DB::raw('CANTIDAD'), 'DESC');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Viajes por Destino
     *
     * @return json
     */
    public function countViajesPorDestinoDescargue()
    {
        $query = TiempoServicio::select([
            'TISE_ORIGEN',
            \DB::raw('count(*) as CANTIDAD'),
        ])
            ->addFilters($this->filters)
            ->where('TISE_PROCESO', 'DESCARGUE')
            ->groupBy('TISE_ORIGEN')
            ->orderBy(\DB::raw('CANTIDAD'), 'DESC');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Viajes por Turno
     *
     * @return json
     */
    public function countViajesPorTurno()
    {
        $query = TiempoServicio::join('TURNOS', 'TIEMPOSSERVICIOS.TISE_TURNO', '=', 'TURNOS.TURN_CODIGO')
            ->select([
                'TISE_TURNO',
                'TURNOS.TURN_COLOR as COLOR',
                \DB::raw('count(*) as CANTIDAD'),
            ])
            ->addFilters($this->filters)
            ->groupBy(['TISE_TURNO', 'TURN_COLOR'])
            ->orderBy('TISE_TURNO');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Tiempo de estancia promedio de Viajes por Turno (en andén)
     *
     * @return json
     */
    public function sumTiempoPromedioPorTurno()
    {

        $query = TiempoServicio::join('TURNOS', 'TIEMPOSSERVICIOS.TISE_TURNO', '=', 'TURNOS.TURN_CODIGO')
            ->select([
                'TISE_TURNO',
                'TURNOS.TURN_COLOR as COLOR',
                \DB::raw('round((sum("TISE_METRICA")::NUMERIC / count(*)), 2) as CANTIDAD'),
            ])
            ->addFilters($this->filters)
            ->groupBy(['TISE_TURNO', 'TURN_COLOR'])
            ->orderBy('TISE_TURNO');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Viajes promedio por Turno
     *
     * @return json
     */
    public function sumViajesPromedioPorTurno()
    {
        $startOfMonth = $this->filters['fechaIni'];
        $endOfMonth = $this->filters['fechaFin'];

        $sqlCount = '(SELECT COUNT(*) FROM "TIEMPOSSERVICIOS" WHERE "TISE_FECHAMEDICION" between '.
        "'".$startOfMonth."'".' and '."'".$endOfMonth."'".' and "TISE_FECHAELIMINADO" IS NULL)::NUMERIC';

        $query = TiempoServicio::join('TURNOS', 'TIEMPOSSERVICIOS.TISE_TURNO', '=', 'TURNOS.TURN_CODIGO')
            ->select([
                'TISE_TURNO',
                'TURNOS.TURN_COLOR as COLOR',
                \DB::raw('round((count("TISE_TURNO")::NUMERIC / '.$sqlCount.')*100, 2) as CANTIDAD'),
            ])
            ->whereBetween('TISE_FECHAMEDICION', [$startOfMonth, $endOfMonth])
            ->groupBy(['TISE_TURNO', 'TURN_COLOR'])
            ->orderBy('TISE_TURNO');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }
}

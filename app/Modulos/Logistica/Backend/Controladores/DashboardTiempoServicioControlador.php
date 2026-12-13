<?php

namespace App\Modulos\Logistica\Backend\Controladores;

use App\Modulos\Logistica\Backend\Modelos\TiempoServicio;

class DashboardTiempoServicioControlador extends DashboardOperacionLogisticaControlador
{
    protected $class = TiempoServicio::class;

    public function __construct()
    {
        parent::__construct();
        $this->route = 'dashboard';
    }

    /**
     * Página principal del sistema
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $tiempoLimite = (int) getGlobalParameter('META_MINUTOS_FEMSA', 60);

        $stats = $this->stats()->original['data'];

        return view($this->vista.'.tiemposservicios', compact('tiempoLimite', 'stats') + $this->arrayCharts());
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
                'id' => '101', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Viajes del Mes', 'func' => 'countCantidadViajes',
                'color' => 'darkblue', 'icon' => 'bus',
            ], [
                'id' => '102', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Cargue / Descargue', 'func' => 'countViajesCategoria',
                'color' => 'blue', 'icon' => 'bus',
            ], [
                'id' => '103', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Tiempo Promedio (m)', 'func' => 'sumPromedioTiempoViajes',
                'color' => 'gray', 'icon' => 'stopwatch',
            ], [
                'id' => '104', 'tab' => 0, 'type' => 'chart',
                'title' => 'Turnos Tiempo Media',
                'column' => 'col-xs-12 col-md-12',
                'chart' => [
                    'url' => null,
                    'title' => 'Turnos Tiempo Media',
                    'stack' => 'TISE_TURNO',
                    'columnX' => 'TISE_FECHAMEDICION',
                    'columnY' => 'mediana',
                    'type' => 'line',
                ],
            ],
        ];

        $tabs = [
            'Tiempos Servicio',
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
        ];

        return response()->json([
            'status' => 'OK',
            'data' => $data,
        ]);
    }

    /**
     * Viajes promedio por Turno
     *
     * @return json
     */
    public function media()
    {
        $startOfMonth = $this->filters['fechaIni'];
        $endOfMonth = $this->filters['fechaFin'];

        $query = TiempoServicio::select([
            \DB::raw('TO_CHAR("TISE_FECHAMEDICION", \'DD-MM\') as "TISE_FECHAMEDICION"'),
            'TISE_TURNO',
            \DB::raw('ROUND(CAST(PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY "TISE_METRICA") AS NUMERIC), 0) AS mediana'),
        ])->whereBetween('TISE_FECHAMEDICION', [$startOfMonth, $endOfMonth])
            ->whereNotNull('TISE_FINJORNADA')
            ->groupBy('TISE_FECHAMEDICION', 'TISE_TURNO')
            ->orderBy('TISE_FECHAMEDICION')
            ->orderBy('TISE_TURNO');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Estadisticas (min, avg, y max) promedio por Turno
     *
     * @return json
     */
    public function stats()
    {
        $startOfMonth = $this->filters['fechaIni'];
        $endOfMonth = $this->filters['fechaFin'];

        $query = TiempoServicio::select([
            'TISE_TURNO as turno',
            \DB::raw('COUNT(*) as count'),
            \DB::raw('MIN("TISE_METRICA") as min'),
            \DB::raw('ROUND(AVG("TISE_METRICA")::numeric, 2) as avg'),
            \DB::raw('ROUND(CAST(PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY "TISE_METRICA") AS NUMERIC), 0) AS mediana'),
            \DB::raw('MAX("TISE_METRICA") as max'),
        ])->whereBetween('TISE_FECHAMEDICION', [$startOfMonth, $endOfMonth])
            ->whereNotNull('TISE_FINJORNADA')
            ->groupBy('TISE_TURNO')
            ->orderBy('TISE_TURNO');

        return response()->json([
            'status' => 'OK',
            'data' => $query->get(),
        ]);
    }
}

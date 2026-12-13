<?php

namespace App\Modulos\Transporte\Backend\Controladores;

use App\Modulos\Tableros\Backend\Controladores\DashboardControlador;
use App\Modulos\Transporte\Backend\Modelos\TransporteSecundario;

class DashboardTransporteSecundarioControlador extends DashboardControlador
{
    // Auditoría 2026-12: sin $class el permiso del tablero (DashboardControlador) no se aplicaba: solo «auth»
    protected $class = TransporteSecundario::class;

    public function __construct()
    {
        parent::__construct();
        $this->route = $this->route.'.transporte-secundario';
    }

    /**
     * Página principal del sistema
     *
     * @return Response
     */
    public function index($trash = false)
    {
        $tiempoLimite = (int) getGlobalParameter('META_MINUTOS_T2', 60);

        $statsWeek = $this->stats()->original['data'];

        $avances = $this->avanceAnden();

        return view($this->vista.'.transporte-secundario', compact('statsWeek', 'tiempoLimite', 'avances') + $this->arrayCharts());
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
                'id' => '201', 'tab' => '1', 'type' => 'pill-sm',
                'title' => 'Rutas', 'func' => 'countCantidadRutas',
                'color' => 'darkblue', 'icon' => 'truck',
            ], [
                'id' => '202', 'tab' => '1', 'type' => 'pill-sm',
                'title' => 'Cumplimiento', 'func' => 'countCumplimiento',
                'color' => 'blue', 'icon' => 'truck-fast',
            ], [
                'id' => '203', 'tab' => '1', 'type' => 'pill-sm',
                'title' => 'Tiempo Promedio (m)', 'func' => 'sumPromedioTiempo',
                'color' => 'gray', 'icon' => 'stopwatch',
            ], [
                'id' => '104', 'tab' => '1', 'type' => 'chart',
                'title' => 'Media Tiempo por Andén',
                'column' => 'col-xs-12 col-md-12',
                'chart' => [
                    'url' => null,
                    'title' => ' Media Tiempo por Andén',
                    'stack' => 'TRSE_ANDEN',
                    'columnX' => 'TRSE_FECHA',
                    'columnY' => 'mediana',
                    'type' => 'line',
                ],
            ],
        ];

        return compact('panels') + ['route' => $this->route];
    }

    /**
     * Retorna los valores para las tabletas.
     *
     * @return Response
     */
    public function getDataPills()
    {
        $data = [
            'countCantidadRutas' => $this->countCantidadRutas(),
            'countCumplimiento' => $this->countCumplimiento(),
            'sumPromedioTiempo' => $this->sumPromedioTiempo(),
        ];

        return response()->json([
            'status' => 'OK',
            'data' => $data,
        ]);
    }

    /**
     * Determina el tiempo promedio de los viajes realizados en el mes en curso
     *
     * @return string
     */
    private function countCantidadRutas()
    {
        $cant = TransporteSecundario::addFilters($this->filters)
            ->select(\DB::raw('COUNT(DISTINCT "TRSE_RUTA") as count'))
            ->value('count');

        return $cant;
    }

    /**
     * Determina el tiempo promedio de los viajes realizados en el mes en curso
     *
     * @return string
     */
    private function countCumplimiento()
    {
        $tiempoLimite = (int) getGlobalParameter('META_MINUTOS_T2', 60);
        $cantLimite = TransporteSecundario::addFilters($this->filters)
            ->where('TRSE_TIEMPO', '<=', $tiempoLimite)
            ->count();

        $cantTotal = TransporteSecundario::addFilters($this->filters)
            ->count();

        $pct = $cantTotal > 0 ? round($cantLimite / $cantTotal * 100, 1) : 0;

        return $pct.'%';
    }

    /**
     * Determina el tiempo promedio de los viajes realizados en el mes en curso
     *
     * @return string
     */
    private function sumPromedioTiempo()
    {
        $tiempo = TransporteSecundario::addFilters($this->filters)
            ->avg('TRSE_TIEMPO');

        return round($tiempo, 1);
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

        $query = TransporteSecundario::select([
            \DB::raw('TO_CHAR("TRSE_FECHA_CARGUE", \'DD-MM\') as "TRSE_FECHA"'),
            'TRSE_ANDEN',
            \DB::raw('ROUND(CAST(PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY "TRSE_TIEMPO") AS NUMERIC), 0) AS mediana'),
        ])->whereBetween('TRSE_FECHA_CARGUE', [$startOfMonth, $endOfMonth])
            ->whereNotNull('TRSE_FECHA_FIN')
            ->groupBy('TRSE_FECHA_CARGUE', 'TRSE_ANDEN')
            ->orderBy('TRSE_FECHA_CARGUE')
            ->orderBy('TRSE_ANDEN');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Estadisticas (min, avg, y max) promedio por Andén
     *
     * @return json
     */
    public function stats()
    {
        $startOfMonth = $this->filters['fechaIni'];
        $endOfMonth = $this->filters['fechaFin'];

        $query = TransporteSecundario::select([
            'TRSE_ANDEN as anden',
            \DB::raw('COUNT(*) as count'),
            \DB::raw('MIN("TRSE_TIEMPO") as min'),
            \DB::raw('ROUND(AVG("TRSE_TIEMPO")::numeric, 2) as avg'),
            \DB::raw('ROUND(CAST(PERCENTILE_CONT(0.5) WITHIN GROUP (ORDER BY "TRSE_TIEMPO") AS NUMERIC), 0) AS mediana'),
            \DB::raw('MAX("TRSE_TIEMPO") as max'),
        ])->whereBetween('TRSE_FECHA_CARGUE', [$startOfMonth, $endOfMonth])
            ->whereNotNull('TRSE_FECHA_FIN')
            ->groupBy('TRSE_ANDEN')
            ->orderBy('TRSE_ANDEN');

        return response()->json([
            'status' => 'OK',
            'data' => $query->get(),
        ]);
    }

    /**
     * Porcentaje de avance por Andén
     *
     * @return json
     */
    public function avanceAnden()
    {
        $startOfMonth = $this->filters['fechaIni'];
        $endOfMonth = today();

        $header = TransporteSecundario::select([
            'TRSE_FECHA_CARGUE as fecha',
            'TRSE_ANDEN as anden',
            \DB::raw('COUNT(*) as total'),
            \DB::raw('COUNT(CASE WHEN "TRSE_FECHA_FIN" IS NOT NULL THEN 1 END) as terminadas'),
        ])
            ->whereBetween('TRSE_FECHA_CARGUE', [$startOfMonth, $endOfMonth])
            ->whereExists(function ($query) {
                $query->select(\DB::raw(1))
                    ->from('TRANSPORTES_SECUNDARIOS as tt')
                    ->whereRaw('tt."TRSE_FECHA_CARGUE" = "TRANSPORTES_SECUNDARIOS"."TRSE_FECHA_CARGUE"')
                    ->whereNull('tt.TRSE_FECHA_FIN');
            })
            ->groupBy(['TRSE_FECHA_CARGUE', 'TRSE_ANDEN'])
            ->orderBy('TRSE_FECHA_CARGUE')
            ->orderBy('TRSE_ANDEN')
            ->get()
            ->groupBy(['fecha', 'anden'])
            ->map(function ($andenes) {
                // Mapear cada anden y calcular el porcentaje
                return $andenes->map(function ($ruta) {
                    $ruta = $ruta->first();
                    $ruta->porcentaje = $ruta->total > 0
                        ? ($ruta->terminadas / $ruta->total) * 100
                        : 0; // Evitar división por cero

                    if ($ruta->porcentaje < 50) {
                        $ruta->bgclass = 'danger';
                    } elseif ($ruta->porcentaje < 100) {
                        $ruta->bgclass = 'warning';
                    } else {
                        $ruta->bgclass = 'success';
                    }

                    return $ruta;
                });
            });

        $ctrT2 = new TransporteSecundarioControlador;
        $body = [];
        foreach ($header as $fecha => $andenes) {
            $body[$fecha] = $ctrT2->getDataControl($fecha);
        }

        return compact('header', 'body');
    }
}

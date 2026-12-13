<?php

namespace App\Modulos\Agricola\Backend\Controladores;

use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Agricola\Backend\Modelos\OrdenServicio;
use App\Modulos\Tableros\Backend\Controladores\DashboardControlador;
use Carbon\Carbon;

class DashboardApuntamientoControlador extends DashboardControlador
{
    protected $class = Agricola::class;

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
                'title' => '$ Sin Fact.', 'func' => 'sumTodosApuntamientosSinPreFact',
                'color' => 'red', 'icon' => 'money-check',
            ], [
                'id' => '2', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Apunt. del Mes', 'func' => 'countCantidadApuntamientos',
                'color' => 'blue', 'icon' => 'money-check',
            ], [
                'id' => '3', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Sin Fact del Mes.', 'func' => 'sumApuntamientosSinPreFact',
                'color' => 'yellow', 'icon' => 'money-check',
            ], [
                'id' => '4', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'O.S del Mes.', 'func' => 'countOrdenesServicioMes',
                'color' => 'gray', 'icon' => 'briefcase',
            ], [
                'id' => '5', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Apunt. de Hoy', 'func' => 'countCantidadApuntamientosHoy',
                'color' => 'blue', 'icon' => 'briefcase',
            ], [
                'id' => '6', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Clientes del Mes', 'func' => 'countCantidadClientesMes',
                'color' => 'green', 'icon' => 'briefcase',
            ], [
                'id' => '11', 'tab' => 0, 'type' => 'chart',
                'title' => 'Fact. x Cliente (Mes)',
                'column' => 'col-xs-8 col-md-4',
                'chart' => [
                    'url' => $this->nameClass.'/sumFactClienteMes',
                    'title' => 'Fact. x Cliente (Mes)',
                    'columnX' => 'CLIE_NOMBRECOMERCIAL',
                    'columnY' => 'cantidad',
                    'type' => 'pie',
                ],
            ], [
                'id' => '13', 'tab' => 0, 'type' => 'chart',
                'title' => 'Fact. x Recurso (Mes)',
                'column' => 'col-xs-12 col-md-8',
                'chart' => [
                    'url' => $this->nameClass.'/sumFactRecursoMes',
                    'title' => 'Fact. x Recurso (Mes)',
                    'columnX' => 'RECU_DESCRIPCION',
                    'columnY' => 'cantidad',
                    'type' => 'bar',
                ],
            ], [
                'id' => '14', 'tab' => 0, 'type' => 'chart',
                'title' => 'Fact. x Tipo (Mes)',
                'column' => 'col-xs-8 col-md-4',
                'chart' => [
                    'url' => $this->nameClass.'/sumFactTipoMes',
                    'title' => 'Fact. x Tipo (Mes)',
                    'columnX' => 'RECU_TIPO',
                    'columnY' => 'cantidad',
                    'type' => 'pie',
                ],
            ], [
                'id' => '15', 'tab' => 0, 'type' => 'chart',
                'title' => 'Rentabilidad Proyectada (Mes)',
                'column' => 'col-xs-12 col-md-8',
                'chart' => [
                    'url' => $this->nameClass.'/sumFactRentabilidadMes',
                    'title' => 'Rentabilidad Proyectada (Mes)',
                    'columnX' => 'CLIE_NOMBRECOMERCIAL',
                    'columnY' => 'cantidad',
                    'type' => 'bar',
                ],
            ],
        ];

        $tabs = [
            'Rendimientos',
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
            'countCantidadApuntamientos' => $this->countCantidadApuntamientos(),
            'sumApuntamientosSinPreFact' => $this->sumApuntamientosSinPreFact(),
            'sumTodosApuntamientosSinPreFact' => $this->sumTodosApuntamientosSinPreFact(),
            'countOrdenesServicioMes' => $this->countOrdenesServicioMes(),
            'countCantidadApuntamientosHoy' => $this->countCantidadApuntamientosHoy(),
            'countCantidadClientesMes' => $this->countCantidadClientesMes(),
        ];

        return response()->json([
            'status' => 'OK',
            'data' => $data,
        ]);
    }

    /**
     * Cuenta la cantidad de apuntamientos realizados en el mes en curso
     *
     * @return int
     */
    public function countCantidadApuntamientos()
    {
        $query = Apuntamiento::addFilters($this->filters);

        return $query->count();
    }

    /**
     * Suma el valor de pendientes por facturar en el mes en curso
     *
     * @return int
     */
    public function sumApuntamientosSinPreFact()
    {
        $data = Apuntamiento::addFilters($this->filters)->whereNull('PRFA_ID')->sum('APUN_VALORVENTA');

        return '$ '.number_abbreviate($data);
    }

    /**
     * Suma el valor de pendientes por facturar desde siempre (para controlar que no haya pendientes)
     *
     * @return int
     */
    public function sumTodosApuntamientosSinPreFact()
    {
        $data = Apuntamiento::whereNull('PRFA_ID')->sum('APUN_VALORVENTA');

        return '$ '.number_abbreviate($data);
    }

    /**
     * Cuenta la cantidad de O.S realizados en el mes en curso
     *
     * @return int
     */
    public function countOrdenesServicioMes()
    {
        $query = OrdenServicio::addFilters($this->filters);

        return $query->count();
    }

    /**
     * Cuenta la cantidad de apuntamientos realizados hoy
     *
     * @return int
     */
    public function countCantidadApuntamientosHoy()
    {
        $query = Apuntamiento::where('APUN_FECHA', Carbon::now()->toDateString());

        return $query->count();
    }

    /**
     * Cuenta la cantidad de clientes con movimiento en el mes
     *
     * @return int
     */
    public function countCantidadClientesMes()
    {
        $data = Apuntamiento::addFilters($this->filters)
            ->join('ORDENESRECURSOS', 'ORDENESRECURSOS.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->distinct()->count('TARIFAS.CLIE_ID');

        return $data;
    }

    /**
     * Facturación por cliente en el mes
     *
     * @return json
     */
    public function sumFactClienteMes()
    {
        $startOfMonth = $this->filters['fechaIni'];
        $endOfMonth = $this->filters['fechaFin'];

        $sqlSum = '(SELECT SUM("APUN_VALORVENTA") FROM "APUNTAMIENTOS" 
            INNER JOIN "ORDENESRECURSOS" 
                ON "ORDENESRECURSOS"."ORRE_ID" = "APUNTAMIENTOS"."ORRE_ID"
            INNER JOIN "TARIFAS"
                ON "TARIFAS"."TARI_ID" = "ORDENESRECURSOS"."TARI_ID"
        WHERE "APUN_FECHA" between '.
        "'".$startOfMonth."'".' and '."'".$endOfMonth."'".' and "TARIFAS"."CLIE_ID" = "CL"."CLIE_ID" and "APUN_FECHAELIMINADO" IS NULL)::NUMERIC';

        $query = Apuntamiento::join('ORDENESRECURSOS', 'ORDENESRECURSOS.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->join('CLIENTES AS CL', 'CL.CLIE_ID', '=', 'TARIFAS.CLIE_ID')
            ->select([
                'CL.CLIE_NOMBRECOMERCIAL',
                \DB::raw($sqlSum.' as CANTIDAD'),
            ])
            ->whereBetween('APUN_FECHA', [$startOfMonth, $endOfMonth])
            ->groupBy(['CL.CLIE_ID', 'CL.CLIE_NOMBRECOMERCIAL', 'TARIFAS.CLIE_ID'])
            ->havingRaw($sqlSum.' > 0')
            ->orderBy(\DB::raw($sqlSum), 'DESC');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Facturación por servicio en el mes
     *
     * @return json
     */
    public function sumFactServicioMes()
    {
        $startOfMonth = $this->filters['fechaIni'];
        $endOfMonth = $this->filters['fechaFin'];

        $sqlSum = '(SELECT SUM("APUN_VALORVENTA") FROM "APUNTAMIENTOS" 
            INNER JOIN "ORDENESRECURSOS" 
                ON "ORDENESRECURSOS"."ORRE_ID" = "APUNTAMIENTOS"."ORRE_ID"
            INNER JOIN "TARIFAS"
                ON "TARIFAS"."TARI_ID" = "ORDENESRECURSOS"."TARI_ID"
        WHERE "APUN_FECHA" between '.
        "'".$startOfMonth."'".' and '."'".$endOfMonth."'".' and "TARIFAS"."SERV_ID" = "SR"."SERV_ID" and "APUN_FECHAELIMINADO" IS NULL)::NUMERIC';

        $query = Apuntamiento::join('ORDENESRECURSOS', 'ORDENESRECURSOS.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->join('SERVICIOS AS SR', 'SR.SERV_ID', '=', 'TARIFAS.SERV_ID')
            ->select([
                'SR.SERV_DESCRIPCION',
                \DB::raw($sqlSum.' as CANTIDAD'),
            ])
            ->whereBetween('APUN_FECHA', [$startOfMonth, $endOfMonth])
            ->groupBy(['SR.SERV_ID', 'SR.SERV_DESCRIPCION', 'TARIFAS.SERV_ID'])
            ->orderBy(\DB::raw($sqlSum), 'DESC');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Facturación por recurso en el mes
     *
     * @return json
     */
    public function sumFactRecursoMes()
    {
        $startOfMonth = $this->filters['fechaIni'];
        $endOfMonth = $this->filters['fechaFin'];

        $sqlSum = '(SELECT SUM("APUN_VALORVENTA") FROM "APUNTAMIENTOS" 
            INNER JOIN "ORDENESRECURSOS" 
                ON "ORDENESRECURSOS"."ORRE_ID" = "APUNTAMIENTOS"."ORRE_ID"
            INNER JOIN "TARIFAS"
                ON "TARIFAS"."TARI_ID" = "ORDENESRECURSOS"."TARI_ID"
        WHERE "APUN_FECHA" between '.
        "'".$startOfMonth."'".' and '."'".$endOfMonth."'".' and "TARIFAS"."RECU_ID" = "RE"."RECU_ID" and "APUN_FECHAELIMINADO" IS NULL)::NUMERIC';

        $query = Apuntamiento::join('ORDENESRECURSOS', 'ORDENESRECURSOS.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->join('RECURSOS AS RE', 'RE.RECU_ID', '=', 'TARIFAS.RECU_ID')
            ->select([
                'RE.RECU_DESCRIPCION',
                \DB::raw($sqlSum.' as CANTIDAD'),
            ])
            ->whereBetween('APUN_FECHA', [$startOfMonth, $endOfMonth])
            ->groupBy(['RE.RECU_ID', 'RE.RECU_DESCRIPCION', 'TARIFAS.RECU_ID'])
            ->orderBy(\DB::raw($sqlSum), 'DESC');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Facturación por tipo en el mes
     *
     * @return json
     */
    public function sumFactTipoMes()
    {
        $startOfMonth = $this->filters['fechaIni'];
        $endOfMonth = $this->filters['fechaFin'];

        $sqlSum = '(SELECT SUM("APUN_VALORVENTA") FROM "APUNTAMIENTOS" AS "AP" WHERE "AP"."APUN_FECHA" between '.
        "'".$startOfMonth."'".' and '."'".$endOfMonth."'".' and "AP"."APUN_TIPO" = "APUNTAMIENTOS"."APUN_TIPO" and "AP"."APUN_FECHAELIMINADO" IS NULL)::NUMERIC';

        $sqlSum = '(SELECT SUM("APUN_VALORVENTA") FROM "APUNTAMIENTOS" 
            INNER JOIN "ORDENESRECURSOS" 
                ON "ORDENESRECURSOS"."ORRE_ID" = "APUNTAMIENTOS"."ORRE_ID"
            INNER JOIN "TARIFAS"
                ON "TARIFAS"."TARI_ID" = "ORDENESRECURSOS"."TARI_ID"
            INNER JOIN "RECURSOS"
                ON "RECURSOS"."RECU_ID" = "TARIFAS"."RECU_ID"
        WHERE "APUN_FECHA" between '.
        "'".$startOfMonth."'".' and '."'".$endOfMonth."'".' and "RECURSOS"."RECU_TIPO" = "RE"."RECU_TIPO" and "APUN_FECHAELIMINADO" IS NULL)::NUMERIC';

        $query = Apuntamiento::join('ORDENESRECURSOS', 'ORDENESRECURSOS.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->join('RECURSOS AS RE', 'RE.RECU_ID', '=', 'TARIFAS.RECU_ID')
            ->select([
                'RE.RECU_TIPO',
                \DB::raw($sqlSum.' as CANTIDAD'),
            ])
            ->whereBetween('APUN_FECHA', [$startOfMonth, $endOfMonth])
            ->groupBy(['RE.RECU_TIPO'])
            ->orderBy(\DB::raw($sqlSum), 'DESC');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Rentabilidad proyectada por cliente en el mes
     *
     * @return json
     */
    public function sumFactRentabilidadMes()
    {
        $startOfMonth = $this->filters['fechaIni'];
        $endOfMonth = $this->filters['fechaFin'];

        $sqlSum = '((SELECT SUM("APUN_VALORVENTA") FROM "APUNTAMIENTOS" WHERE "APUN_FECHA" between '.
        "'".$startOfMonth."'".' and '."'".$endOfMonth."'".' and "CLIE_ID" = "CL"."CLIE_ID" and "APUN_FECHAELIMINADO" IS NULL)'.'- (SELECT SUM("APUN_VALORCOSTO") FROM "APUNTAMIENTOS" WHERE "APUN_FECHA" between '.
        "'".$startOfMonth."'".' and '."'".$endOfMonth."'".' and "CLIE_ID" = "CL"."CLIE_ID" and "APUN_FECHAELIMINADO" IS NULL))::NUMERIC';

        $sqlSum = '((SELECT SUM("APUN_VALORVENTA") FROM "APUNTAMIENTOS" 
            INNER JOIN "ORDENESRECURSOS" 
                ON "ORDENESRECURSOS"."ORRE_ID" = "APUNTAMIENTOS"."ORRE_ID"
            INNER JOIN "TARIFAS"
                ON "TARIFAS"."TARI_ID" = "ORDENESRECURSOS"."TARI_ID"
        WHERE "APUN_FECHA" between '.
        "'".$startOfMonth."'".' and '."'".$endOfMonth."'".' and "TARIFAS"."CLIE_ID" = "CL"."CLIE_ID" and "APUN_FECHAELIMINADO" IS NULL) -
        (SELECT SUM("APUN_VALORCOSTO") FROM "APUNTAMIENTOS" 
            INNER JOIN "ORDENESRECURSOS" 
                ON "ORDENESRECURSOS"."ORRE_ID" = "APUNTAMIENTOS"."ORRE_ID"
            INNER JOIN "TARIFAS"
                ON "TARIFAS"."TARI_ID" = "ORDENESRECURSOS"."TARI_ID"
        WHERE "APUN_FECHA" between '.
        "'".$startOfMonth."'".' and '."'".$endOfMonth."'".' and "TARIFAS"."CLIE_ID" = "CL"."CLIE_ID" and "APUN_FECHAELIMINADO" IS NULL))::NUMERIC';

        $query = Apuntamiento::join('ORDENESRECURSOS', 'ORDENESRECURSOS.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->join('CLIENTES AS CL', 'CL.CLIE_ID', '=', 'TARIFAS.CLIE_ID')
            ->select([
                'CL.CLIE_NOMBRECOMERCIAL',
                \DB::raw($sqlSum.' as CANTIDAD'),
            ])
            ->whereBetween('APUN_FECHA', [$startOfMonth, $endOfMonth])
            ->groupBy(['CL.CLIE_ID', 'CL.CLIE_NOMBRECOMERCIAL', 'TARIFAS.CLIE_ID'])
            ->orderBy(\DB::raw($sqlSum), 'DESC');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }
}

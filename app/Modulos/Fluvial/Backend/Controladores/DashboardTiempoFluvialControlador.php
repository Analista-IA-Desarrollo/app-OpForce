<?php

namespace App\Modulos\Fluvial\Backend\Controladores;

use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvial;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvialIndisponibilidad;
use App\Modulos\Tableros\Backend\Controladores\DashboardControlador;
use Illuminate\Database\Eloquent\Model;

class DashboardTiempoFluvialControlador extends DashboardControlador
{
    protected $class = Fluvial::class;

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
     * Establece los filtros recibidos desde el view.
     *
     * @return void
     */
    protected function setFilters()
    {
        parent::setFilters();

        // Procesar 'embarcaciones' si existe y tiene datos
        if (request()->filled('embarcaciones')) {
            $embarcaciones = request()->get('embarcaciones');
            if (is_array($embarcaciones) && ! empty($embarcaciones[0])) {
                $this->filters['embarcaciones'] = explode(',', $embarcaciones[0]);
            }
        }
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
                'id' => '18', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Personas', 'func' => 'sumPersonasViajesluvial',
                'color' => 'sky', 'icon' => 'users',
            ], [
                'id' => '19', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Semovientes', 'func' => 'sumSemovientesViajesluvial',
                'color' => 'gold', 'icon' => 'paw',
            ], [
                'id' => '20', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Motos', 'func' => 'sumMotosViajesluvial',
                'color' => 'graphite', 'icon' => 'motorcycle',
            ], [
                'id' => '21', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Remesas', 'func' => 'sumRemesasViajesluvial',
                'color' => 'emerald', 'icon' => 'shopping-cart',
            ], [
                'id' => '22', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Agrícolas', 'func' => 'sumAgricolasViajesluvial',
                'color' => 'forest', 'icon' => 'stroopwafel',
            ], [
                'id' => '23', 'tab' => 0, 'type' => 'pill-sm',
                'title' => 'Construcción', 'func' => 'sumConstruccionViajesluvial',
                'color' => 'gray', 'icon' => 'toolbox',
            ], [
                'id' => '17', 'tab' => 0, 'type' => 'pill-lg',
                'title' => 'Hora Operativas', 'func' => 'sumHorasViajesFluvial',
                'color' => 'blue', 'icon' => 'clock',
            ], [
                'id' => '24', 'tab' => 0, 'type' => 'pill-lg',
                'title' => 'Horas/Cant Indisponibilidad', 'func' => 'countIndisponibilidadFluvial',
                'color' => 'red', 'icon' => 'wrench',
            ], [
                'id' => '16', 'tab' => 0, 'type' => 'pill-lg',
                'title' => 'No. Viajes', 'func' => 'countCantidadViajesFluvial',
                'color' => 'deep-purple', 'icon' => 'ship',
            ], [
                'id' => '26', 'tab' => 0, 'type' => 'chart',
                'title' => 'Horas x Embarcación.',
                'column' => 'col-xs-12 col-md-6',
                'chart' => [
                    'url' => $this->nameClass.'/sumHorasFluvialesPorEmbarcacion',
                    'title' => 'Horas x Embarcación.',
                    'columnX' => 'EMBARCACION',
                    'columnY' => 'cantidad',
                    'type' => 'line',
                ],
            ], [
                'id' => '27', 'tab' => 0, 'type' => 'chart',
                'title' => 'Viajes x Embarcación.',
                'column' => 'col-xs-12 col-md-6',
                'chart' => [
                    'url' => $this->nameClass.'/countViajesFluvialesPorEmbarcacion',
                    'title' => 'Viajes x Embarcación.',
                    'columnX' => 'EMBARCACION',
                    'columnY' => 'cantidad',
                    'type' => 'line',
                ],
            ], [
                'id' => '28', 'tab' => 0, 'type' => 'chart',
                'title' => 'Total Transportados',
                'column' => 'col-xs-12 col-md-6',
                'chart' => [
                    'url' => $this->nameClass.'/sumTransportados',
                    'title' => 'Total de personas, semovientes, motos, remesas, productos agrícolas y productos de construcción',
                    'columnX' => 'TIPO',
                    'columnY' => 'cantidad',
                    'type' => 'bar',
                ],
            ], [
                'id' => '29', 'tab' => 0, 'type' => 'chart',
                'title' => 'Total Transportados x Mes',
                'column' => 'col-xs-12 col-md-6',
                'chart' => [
                    'url' => $this->nameClass.'/sumTransportadosMes',
                    'title' => 'Total de personas, semovientes, motos, remesas, productos agrícolas y productos de construcción por mes',
                    'columnX' => 'PERIODO',
                    'columnY' => 'cantidad',
                    'type' => 'bar',
                ],
            ],
        ];

        $tabs = [
            'Fluvial',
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
            'countCantidadViajesFluvial' => $this->countCantidadViajesFluvial(),
            'sumHorasViajesFluvial' => $this->sumHorasViajesFluvial(),
            'sumPersonasViajesluvial' => $this->sumPersonasViajesluvial(),
            'sumSemovientesViajesluvial' => $this->sumSemovientesViajesluvial(),
            'sumMotosViajesluvial' => $this->sumMotosViajesluvial(),
            'sumRemesasViajesluvial' => $this->sumRemesasViajesluvial(),
            'sumAgricolasViajesluvial' => $this->sumAgricolasViajesluvial(),
            'sumConstruccionViajesluvial' => $this->sumConstruccionViajesluvial(),
            'countIndisponibilidadFluvial' => $this->countIndisponibilidadFluvial(),
            'countViajesFluvialesPorEmbarcacion' => $this->countViajesFluvialesPorEmbarcacion(),
            'sumHorasFluvialesPorEmbarcacion' => $this->sumHorasFluvialesPorEmbarcacion(),
        ];

        return response()->json([
            'status' => 'OK',
            'data' => $data,
        ]);
    }

    /**
     * Cuenta la cantidad de viajes realizados en el periodo seleccionado
     *
     * @return int
     */
    public function countCantidadViajesFluvial()
    {
        $query = TiempoFluvial::addFilters($this->filters);

        return $query->count();
    }

    /**
     * Suma la cantidad de horas operativas de viajes realizados en el periodo seleccionado restando las horas
     *
     * @return int
     */
    public function sumHorasViajesFluvial()
    {
        $horas = TiempoFluvial::addFilters($this->filters)->select(\DB::raw('SUM("TIFL_METRICA_ACTUAL"::NUMERIC - "TIFL_METRICA_ANTERIOR"::NUMERIC) AS "HORAS_OPERATIVAS"'))
            ->where('TIFL_METRICA_ANTERIOR', '!=', 0)
            ->value('HORAS_OPERATIVAS') ?? 0;

        return $horas;
    }

    /**
     * Suma la cantidad de personas movilizadas en el periodo seleccionado
     *
     * @return int
     */
    public function sumPersonasViajesluvial()
    {
        $query = TiempoFluvial::addFilters($this->filters)->sum('TIFL_PERSONAS');

        return $query;
    }

    /**
     * Suma la cantidad de semovientes movilizadas en el periodo seleccionado
     *
     * @return int
     */
    public function sumSemovientesViajesluvial()
    {
        $query = TiempoFluvial::addFilters($this->filters)->sum('TIFL_SEMOVIENTES');

        return $query;
    }

    /**
     * Suma la cantidad de motos movilizadas en el periodo seleccionado
     *
     * @return int
     */
    public function sumMotosViajesluvial()
    {
        $query = TiempoFluvial::addFilters($this->filters)->sum('TIFL_MOTOS');

        return $query;
    }

    /**
     * Suma la cantidad de remesas movilizadas en el periodo seleccionado
     *
     * @return int
     */
    public function sumRemesasViajesluvial()
    {
        $data = TiempoFluvial::addFilters($this->filters)->sum('TIFL_REMESAS').' kg';

        return $data;
    }

    /**
     * Suma la cantidad de agricolas movilizadas en el periodo seleccionado
     *
     * @return int
     */
    public function sumAgricolasViajesluvial()
    {
        $data = TiempoFluvial::addFilters($this->filters)->sum('TIFL_AGRICOLAS').' kg';

        return $data;
    }

    /**
     * Suma la cantidad de construcción movilizadas en el periodo seleccionado
     *
     * @return int
     */
    public function sumConstruccionViajesluvial()
    {
        $data = TiempoFluvial::addFilters($this->filters)->sum('TIFL_CONSTRUCCION').' kg';

        return $data;
    }

    /**
     * Cuenta la cantidad de registros y suma las horas de indisponibilidad de las embarcaciones
     *
     * @return string
     */
    public function countIndisponibilidadFluvial()
    {
        $data = TiempoFluvialIndisponibilidad::addFilters($this->filters)
            ->selectRaw('
                COALESCE(SUM(ROUND((EXTRACT(EPOCH FROM ("TIFL_FECHA_FIN" - "TIFL_FECHA_INICIO")) / 3600)::NUMERIC, 0)), 0) AS total_horas,
                COALESCE(COUNT(*), 0) AS total_registros
            ')
            ->first();

        return $data->total_horas.'h / '.$data->total_registros;
    }

    /**
     * Cuenta la cantidad de viajes fluviales por embarcación
     *
     * @return json
     */
    public function countViajesFluvialesPorEmbarcacion()
    {

        $query = TiempoFluvial::join('SELECTORES_OPCIONES as EM', 'EM.SEOP_VALUE', '=', 'TIEMPOS_FLUVIALES.TIFL_EMBARCACION')
            ->select([
                'EM.SEOP_TEXT AS EMBARCACION',
                \DB::raw('count(*) as CANTIDAD'),
            ])
            ->addFilters($this->filters)
            ->groupBy('EM.SEOP_TEXT')
            ->orderByRaw('COUNT(*) DESC');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Suma las horas de viajes fluviales por embarcación
     *
     * @return json
     */
    public function sumHorasFluvialesPorEmbarcacion()
    {
        $query = TiempoFluvial::join('SELECTORES_OPCIONES as EM', 'EM.SEOP_VALUE', '=', 'TIEMPOS_FLUVIALES.TIFL_EMBARCACION')
            ->select([
                'EM.SEOP_TEXT AS EMBARCACION',
                \DB::raw('SUM("TIFL_METRICA_ACTUAL"::NUMERIC - "TIFL_METRICA_ANTERIOR"::NUMERIC) AS CANTIDAD'),
            ])
            ->addFilters($this->filters)
            ->where('TIFL_METRICA_ANTERIOR', '!=', 0)
            ->groupBy('EM.SEOP_TEXT')
            ->orderByRaw('SUM("TIFL_METRICA_ACTUAL"::NUMERIC - "TIFL_METRICA_ANTERIOR"::NUMERIC) DESC');

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($query->get()),
        ]);
    }

    /**
     * Variación total de personas, semovientes, motos, remesas, productos agrícolas y productos de construcción
     *
     * @return json
     */
    public function sumTransportados()
    {
        $sums = TiempoFluvial::addFilters($this->filters)
            ->select([
                \DB::raw('COALESCE(SUM("TIFL_PERSONAS"), 0) as "PERSONAS"'),
                \DB::raw('COALESCE(SUM("TIFL_SEMOVIENTES"), 0) as "SEMOVIENTES"'),
                \DB::raw('COALESCE(SUM("TIFL_MOTOS"), 0) as "MOTOS"'),
                \DB::raw('COALESCE(SUM("TIFL_REMESAS"), 0) as "REMESAS"'),
                \DB::raw('COALESCE(SUM("TIFL_AGRICOLAS"), 0) as "AGRICOLAS"'),
                \DB::raw('COALESCE(SUM("TIFL_CONSTRUCCION"), 0) as "CONSTRUCCION"'),
            ])->first();

        // Creamos una colección de modelos Eloquent "ficticios"

        $data = collect(array_keys($sums->getAttributes()))
            ->map(function ($key) use ($sums) {
                $cant = $sums->$key;

                return new class(['TIPO' => $key, 'cantidad' => $cant]) extends Model
                {
                    protected $attributes = [];

                    public function __construct(array $attributes = [])
                    {
                        $this->attributes = $attributes;
                    }

                    public function getAttribute($key)
                    {
                        return $this->attributes[$key] ?? null;
                    }

                    public function setAttribute($key, $value)
                    {
                        $this->attributes[$key] = $value;

                        return $this;
                    }
                };
            });

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($data),
        ]);
    }

    /**
     * Variación total de personas, semovientes, motos, remesas, productos agrícolas y productos de construcción
     *
     * @return json
     */
    public function sumTransportadosMes()
    {
        $query = TiempoFluvial::addFilters($this->filters)
            ->select([
                \DB::raw('TO_CHAR("TIFL_FECHA_INICIO", \'YYYY-MM\') AS "PERIODO"'),
                \DB::raw('
                COALESCE(SUM("TIFL_PERSONAS"), 0) + 
                COALESCE(SUM("TIFL_SEMOVIENTES"), 0) +
                COALESCE(SUM("TIFL_MOTOS"), 0) +
                COALESCE(SUM("TIFL_REMESAS"), 0) +
                COALESCE(SUM("TIFL_AGRICOLAS"), 0) +
                COALESCE(SUM("TIFL_CONSTRUCCION"), 0) AS "cantidad"
            '),
            ])
            ->orderBy('PERIODO')
            ->groupBy(\DB::raw('TO_CHAR("TIFL_FECHA_INICIO", \'YYYY-MM\')'));

        $data = $query->get()->each(function ($item) {
            [$year, $month] = explode('-', $item->PERIODO);

            $item->PERIODO = get_month_str($month).' '.$year;
        });

        return response()->json([
            'status' => 'OK',
            'data' => $this->setColor($data),
        ]);
    }
}

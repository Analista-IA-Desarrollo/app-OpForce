<?php

namespace App\Modulos\Tableros\Backend\Controladores;

use Carbon\Carbon;
use Illuminate\Routing\Controller as BaseController;

class DashboardControlador extends BaseController
{
    protected $route = 'dashboard';

    protected $vista = 'tableros::';

    protected $nameClass;

    protected $groupBy;

    /**
     * Array para realizar filtros en las consultas.
     */
    protected $filters;

    public function __construct()
    {
        $this->setFilters();
        $this->middleware('auth');
        if (property_exists($this, 'class')) {
            if (! isset($this->nameClass)) {
                $this->nameClass = strtolower(last(explode('\\', basename($this->class))));
            }
            $roles_or_permissions = [
                'admin',
                'dashboard-'.$this->nameClass,
                $this->nameClass.'-index',
                'app-dashboard-'.$this->nameClass,
            ];
            // Auditoría 2026-12: el permiso cubre todos los métodos (sum*/count*/stats/media), no solo index/getDataPills.
            $this->middleware('role_or_permission:'.implode('|', $roles_or_permissions));
        }

        $this->groupBy = ucfirst(strtolower(getGlobalParameter('DASHBOARD_GROUPBY', 'EMPLEADORES')));
    }

    /**
     * Página principal del sistema
     *
     * @return Response
     */
    public function index($trash = false) {}

    /**
     * Establece los filtros recibidos desde el view.
     *
     * @return void
     */
    protected function setFilters()
    {
        $this->filters = request()->only([
            'fechaIni',
            'fechaFin',
            'empl',
            'date',
        ]);

        // Procesar 'empl' si existe y tiene datos
        if (request()->filled('empl')) {
            $this->filters['empl'] = explode(',', $this->filters['empl'][0]);
        }

        // Manejar las fechas predefinidas (e.g., 'week', 'today')
        if (isset($this->filters['date'])) {
            switch ($this->filters['date']) {
                case 'month':
                    $this->filters['fechaIni'] = Carbon::today()->startOfMonth();
                    $this->filters['fechaFin'] = Carbon::today()->endOfMonth();
                    break;
                case 'week':
                    $this->filters['fechaIni'] = Carbon::today()->subDays(6);
                    $this->filters['fechaFin'] = Carbon::today()->subDays(1)->endOfDay();
                    break;
                case 'today':
                    $this->filters['fechaIni'] = Carbon::today();
                    $this->filters['fechaFin'] = Carbon::today()->endOfDay();
                    break;
                default:
                    break;
            }
        } else {
            // Si no hay fecha predefinida, asegurar que 'fechaIni' y 'fechaFin' tengan sentido
            $this->filters['fechaIni'] = $this->filters['fechaIni']
                                        ?? $this->filters['fechaFin']
                                        ?? Carbon::today()->startOfMonth();
            $this->filters['fechaFin'] = $this->filters['fechaFin']
                                        ?? Carbon::today()->endOfMonth();

            // Convertir a Carbon si es necesario
            $this->filters['fechaIni'] = $this->parseFecha($this->filters['fechaIni']);
            $this->filters['fechaFin'] = $this->parseFecha($this->filters['fechaFin'], true);
        }
    }

    /* Parsea una fecha y devuelve un objeto Carbon ajustado según las opciones.
    *
    * Admite fechas en formato 'Y-m' (año-mes) o cualquier fecha válida.
    *
    * - Si la fecha está en formato 'Y-m', devuelve el primer día del mes.
    * - Si `$endOfMonth` es true, devuelve el último día del mes en lugar del primero.
    * - Si la fecha está en un formato completo, la devuelve como un objeto Carbon.
    *
    * @param  string|\Carbon\Carbon  $fecha  Fecha a procesar (puede ser un string o una instancia de Carbon).
    * @param  bool  $endOfMonth  Indica si debe devolver el último día del mes (true) o el primero (false).
    * @return \Carbon\Carbon|null  Devuelve una instancia de Carbon o null si la fecha no es válida.
    */
    protected function parseFecha($fecha, $endOfMonth = false)
    {
        // Si ya es una instancia de Carbon, devolverla directamente
        if ($fecha instanceof Carbon) {
            return $fecha;
        }
        try {
            // Validar formato 'Y-m' (año-mes)
            if (preg_match('/^\d{4}-\d{2}$/', $fecha)) {
                $carbonFecha = Carbon::createFromFormat('Y-m', $fecha);

                return $endOfMonth ? $carbonFecha->endOfMonth() : $carbonFecha->startOfMonth();
            }

            // Validar una fecha completa
            if (Carbon::hasFormat($fecha, 'Y-m-d') || strtotime($fecha)) {
                return Carbon::parse($fecha);
            }
        } catch (\Exception $e) {
            // Manejar cualquier error y devolver null si no es válido
            return null;
        }

        // Si no pasa ninguna validación, devolver null
        return null;
    }

    /**
     * Definir el color para cada agrupación, con el fin de que siempre se maneje el mismo en todos los gráficos.
     *
     * @param  Collection<Model>  $collection
     * @return $collection
     */
    protected function setColor($collection)
    {
        $colorsInterpolate = getGlobalParameterToArray('DASHBOARD_COLORS_INTERPOLATE', null, ';');
        $countReg = count($collection);

        if ($collection->isNotEmpty()) {
            $collection = $collection->map(function ($item, $i) use ($colorsInterpolate, $countReg) {
                if (! isset($item->COLOR)) {
                    if (isset($colorsInterpolate) && count($colorsInterpolate) > 1) {
                        $color = interpolateColor($colorsInterpolate, $i, $countReg);
                    } else {
                        $color = getColor($item->ID ?? $i);
                    }
                    $item->setAttribute('COLOR', $color);
                }
                $item->offsetUnset('ID');

                return $item;
            });
        }

        return $collection;
    }
}

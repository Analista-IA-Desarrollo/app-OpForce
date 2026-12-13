<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use App\Modulos\Cargues\Backend\Modelos\CcCargueProducto;
use App\Modulos\Cargues\Backend\Modelos\CcCliente;
use App\Modulos\Cargues\Backend\Modelos\CcMuelle;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Modulos\Cargues\Backend\Modelos\CcProducto;
use App\Modulos\Cargues\Backend\Modelos\CcVehiculo;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use Yajra\DataTables\Facades\DataTables;

class CcCargueProductoControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.cargues-productos';

    protected $vista = 'cargues::cargues-productos';

    protected $class = CcCargueProducto::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $arrCargues = CcCargue::get()
            ->mapWithKeys(function ($cargue) {
                return [
                    $cargue->CARG_ID => 'Cargue #'.$cargue->CARG_ID,
                ];
            })
            ->toArray();

        $arrClientePorCargue = CcCargue::get()
            ->pluck('CLIENTE_ID', 'CARG_ID')
            ->toArray();

        $arrDestinoPorCargue = CcCargue::get()
            ->pluck('CARG_DESTINO', 'CARG_ID')
            ->toArray();

        $arrTipoActividadPorCargue = CcCargue::get()
            ->pluck('CARG_TIPO_ACTIVIDAD', 'CARG_ID')
            ->toArray();

        $arrClientes = CcCliente::get()
            ->pluck('CLIENTE_NOMBRE', 'CLIENTE_ID')
            ->toArray();

        $arrProductos = CcProducto::get()
            ->pluck('PROD_NOMBRE', 'PROD_ID')
            ->toArray();

        $arrVehiculoPorCargue = CcCargue::get()
            ->pluck('VEHI_ID', 'CARG_ID')
            ->toArray();

        $arrPlantaPorVehiculo = CcVehiculo::get()
            ->pluck('PLNT_ID', 'VEHI_ID')
            ->toArray();

        $arrPlantas = CcPlanta::get()
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        $query = CcCargueProducto::select([
            'CPRO_ID',
            'CARG_ID',
            'PROD_ID',
            'CPRO_CANTIDAD',
            'CPRO_OBSERVACIONES',
            'CPRO_CREADOPOR',
            'CPRO_FECHACREADO',
            'CPRO_MODIFICADOPOR',
            'CPRO_FECHAMODIFICADO',

        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        PlantaAccessServicio::aplicarEnQueryPorCargue($query);

        return DataTables::eloquent($query)

        // Mostrar el ID del cargue
            ->editColumn('CARG_ID', function ($row) use ($arrCargues) {
                return $arrCargues[$row->CARG_ID] ?? $row->CARG_ID;
            })
            ->addColumn('CLIENTE', function ($row) use ($arrClientePorCargue, $arrClientes) {
                $clienteId = $arrClientePorCargue[$row->CARG_ID] ?? null;

                return $arrClientes[$clienteId] ?? 'Sin cliente';
            })

            ->addColumn('DESTINO', function ($row) use ($arrDestinoPorCargue) {
                return $arrDestinoPorCargue[$row->CARG_ID] ?? 'Sin destino';
            })

            ->addColumn('TIPO_ACTIVIDAD', function ($row) use ($arrTipoActividadPorCargue) {
                return $arrTipoActividadPorCargue[$row->CARG_ID] ?? 'Sin actividad';
            })

         // Mostrar nombre del producto
            ->editColumn('PROD_ID', function ($row) use ($arrProductos) {
                return $arrProductos[$row->PROD_ID] ?? $row->PROD_ID;
            })
            ->addColumn('PLANTA', function ($row) use (
                $arrVehiculoPorCargue,
                $arrPlantaPorVehiculo,
                $arrPlantas
            ) {
                $vehiId = $arrVehiculoPorCargue[$row->CARG_ID] ?? null;

                if (! $vehiId) {
                    return 'Sin planta';
                }

                $plantaId = $arrPlantaPorVehiculo[$vehiId] ?? null;

                return $arrPlantas[$plantaId] ?? 'Sin planta';
            })

        // --- Filtros de columna (el buscador por columna debe
        // funcionar sobre el texto que se MUESTRA, no sobre el ID
        // crudo ni sobre columnas que no existen en la tabla) ---
            ->filterColumn('CARG_ID', function ($query, $keyword) use ($arrCargues) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrCargues, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('CARG_ID', $ids);
            })
            ->filterColumn('CLIENTE', function ($query, $keyword) use ($arrClientePorCargue, $arrClientes) {
                $keywordLower = mb_strtolower(trim($keyword));
                $clienteIdsMatch = array_keys(array_filter($arrClientes, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $cargIds = array_keys(array_filter($arrClientePorCargue, function ($clienteId) use ($clienteIdsMatch) {
                    return in_array($clienteId, $clienteIdsMatch);
                }));
                $query->whereIn('CARG_ID', $cargIds);
            })
            ->filterColumn('DESTINO', function ($query, $keyword) use ($arrDestinoPorCargue) {
                $keywordLower = mb_strtolower(trim($keyword));
                $cargIds = array_keys(array_filter($arrDestinoPorCargue, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('CARG_ID', $cargIds);
            })
            ->filterColumn('TIPO_ACTIVIDAD', function ($query, $keyword) use ($arrTipoActividadPorCargue) {
                $keywordLower = mb_strtolower(trim($keyword));
                $cargIds = array_keys(array_filter($arrTipoActividadPorCargue, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('CARG_ID', $cargIds);
            })
            ->filterColumn('PROD_ID', function ($query, $keyword) use ($arrProductos) {
                $keywordLower = mb_strtolower(trim($keyword));
                $ids = array_keys(array_filter($arrProductos, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $query->whereIn('PROD_ID', $ids);
            })
            ->filterColumn('PLANTA', function ($query, $keyword) use ($arrVehiculoPorCargue, $arrPlantaPorVehiculo, $arrPlantas) {
                $keywordLower = mb_strtolower(trim($keyword));
                $plantaIdsMatch = array_keys(array_filter($arrPlantas, function ($valor) use ($keywordLower) {
                    return str_contains(mb_strtolower((string) $valor), $keywordLower);
                }));
                $vehiIdsMatch = array_keys(array_filter($arrPlantaPorVehiculo, function ($plantaId) use ($plantaIdsMatch) {
                    return in_array($plantaId, $plantaIdsMatch);
                }));
                $cargIds = array_keys(array_filter($arrVehiculoPorCargue, function ($vehiId) use ($vehiIdsMatch) {
                    return in_array($vehiId, $vehiIdsMatch);
                }));
                $query->whereIn('CARG_ID', $cargIds);
            })

            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                    $this->buttonDelete($row, 'CPRO_ID', ! $trash);
            }, false)
            ->make(true);

    }

    /**
     * Construye arrays para usarlos en los selects.
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrCargues = CcCargue::query()
            ->when(PlantaAccessServicio::plantaIdsPermitidos(), function ($q, $ids) {
                $muelleIds = CcMuelle::whereIn('PLNT_ID', $ids)->pluck('MUEL_ID');
                $q->whereIn('MUEL_ID', $muelleIds);
            })
            ->get()
            ->mapWithKeys(function ($cargue) {
                return [
                    $cargue->CARG_ID => 'Cargue #'.$cargue->CARG_ID,
                ];
            })
            ->toArray();
        $arrProductos = CcProducto::get()
            ->pluck('PROD_NOMBRE', 'PROD_ID')
            ->toArray();

        $arrVehiculoPorCargue = CcCargue::get()
            ->pluck('VEHI_ID', 'CARG_ID')
            ->toArray();

        $arrPlantaPorVehiculo = CcVehiculo::get()
            ->pluck('PLNT_ID', 'VEHI_ID')
            ->toArray();

        $arrPlantas = CcPlanta::get()
            ->pluck('PLNT_NOMBRE', 'PLNT_ID')
            ->toArray();

        $arrPlantaPorCargue = [];

        foreach ($arrVehiculoPorCargue as $cargueId => $vehiculoId) {
            $plantaId = $arrPlantaPorVehiculo[$vehiculoId] ?? null;

            if ($plantaId) {
                $arrPlantaPorCargue[$cargueId] = $plantaId;
            }
        }

        return compact(
            'arrCargues',
            'arrProductos',
            'arrPlantas',
            'arrPlantaPorCargue'
        ) + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $cargueproducto = CcCargueProducto::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerCargue($cargueproducto->CARG_ID), 403, 'No tienes permiso para ver/editar este registro.');

        return view($this->vista('edit'), compact('cargueproducto') + $this->getArrays());
    }

    public function store()
    {
        abort_unless(PlantaAccessServicio::puedeVerCargue(request()->input('CARG_ID')), 403, 'No tienes permiso para crear registros en ese cargue.');

        return parent::store();
    }

    public function update($id)
    {
        $cargueproducto = CcCargueProducto::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerCargue($cargueproducto->CARG_ID), 403, 'No tienes permiso para editar este registro.');
        abort_unless(PlantaAccessServicio::puedeVerCargue(request()->input('CARG_ID')), 403, 'No tienes permiso para mover este registro a ese cargue.');

        return parent::update($id);
    }

    public function destroy($id)
    {
        $cargueproducto = CcCargueProducto::findOrFail($id);

        abort_unless(PlantaAccessServicio::puedeVerCargue($cargueproducto->CARG_ID), 403, 'No tienes permiso para eliminar este registro.');

        return parent::destroy($id);
    }
}

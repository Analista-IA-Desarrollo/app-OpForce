<?php

namespace App\Modulos\Activos\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Activos\Backend\Modelos\MantenimientoInsumo;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajo;
use App\Nucleo\Backend\Modelos\Proveedor;
use Yajra\DataTables\Facades\DataTables;

class MantenimientoInsumoControlador extends Controller
{
    protected $route = 'cnfg-activosfijos.ordenestrabajos.mantenimientosinsumos';

    protected $vista = 'activos::ordenestrabajos.mantenimientosinsumos';

    protected $class = MantenimientoInsumo::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData($ordentrabajo)
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = MantenimientoInsumo::join('ORDENES_TRABAJOS as o', 'o.ORTR_ID', '=', 'MANTENIMIENTOS_INSUMOS.ORTR_ID')
            ->leftJoin('PROVEEDORES as p', 'p.PROV_ID', '=', 'MANTENIMIENTOS_INSUMOS.PROV_ID')
            ->select([
                'o.ORTR_ID',
                'MAIN_ID',
                'MAIN_ID as id',
                'MAIN_DESCRIPCION as Descripción',
                'MAIN_MARCA as Marca',
                'MAIN_CANTIDAD as Cantidad',
                'MAIN_UNIDADMEDIDA as Unidad medida',
                'MAIN_OBSERVACIONES as Observaciones',
                'MAIN_CREADOPOR',
                'MAIN_FECHACREADO',
            ]);

        $orden = OrdenTrabajo::findOrFail($ordentrabajo);
        $ordenEnProceso = ($orden->ORTR_ESTADO == 'EN PROCESO');
        if (! $ordenEnProceso) {
            $query->addSelect([
                'PROV_NOMBRECOMERCIAL as Proveedor',
                'MAIN_VALORUNITARIO as Valor unidad',
                'MAIN_CANTIDADCOMPRA as Cantidad compra',
                'MAIN_VALORIVA as Valor IVA $',
                'MAIN_VALORTOTAL as Valor Total $',
            ]);
        }
        $query->where('o.ORTR_ID', $ordentrabajo);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($trash, $orden) {
                return $orden->is_editable ?
                            $this->buttonEdit($row, [$orden->getKey()]).
                            parent::buttonDelete($row, 'Descripción', ! $trash, $row->id, [$orden->getKey()])
                            : '';
            }, false)
            ->make(true);
    }

    protected function buttonEdit($model, $routeParams = [])
    {
        if (\Auth::guard('web')->user()->can([$this->nameClass.'-edit'])) {
            array_push($routeParams, (string) $model->getKey());

            return html()->button('<i class="fas fa-edit fa-fw" aria-hidden="true"></i>')
                ->name('edit')
                ->class('btn btn-xs btn-info btn-edit')
                ->attribute('data-toggle', 'modal')
                ->attribute('data-class', 'success')
                ->attribute('data-ajax', true)
                ->attribute('data-form', 'insumos')
                ->attribute('data-action', route($this->route.'.update', $routeParams + ['mantenimientosinsumo' => $model->getKey()]))
                ->attribute('data-method', 'PUT')
                ->attribute('data-target', '#pregModalAction')
                ->attribute('data-tooltip', 'tooltip')
                ->attribute('data-title', 'Editar')
                ->attribute('data-textBtnOk', 'Guardar');
        }

        return '';
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getDataJson($ordentrabajo)
    {
        $data = $this->getData($ordentrabajo);

        return response()->json([
            'status' => 'OK',
            'data' => $data,
        ]);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrProveedores = model_to_array(Proveedor::class, 'PROV_NOMBRECOMERCIAL');

        return compact('arrProveedores') + ['route' => $this->route];
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @return Response
     */
    public function store($ordentrabajo = null)
    {
        $this->addOrden($ordentrabajo);
        parent::storeModel();
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $mantenimientoinsumo = MantenimientoInsumo::findOrFail($id);

        return view($this->vista('edit'), compact('mantenimientoinsumo') + $this->getArrays());
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function update($ordentrabajo, $id = null)
    {
        $this->addOrden($ordentrabajo);
        parent::updateModel($id);
    }

    /**
     * Agregar campos a los datos del request
     *
     * @param  array  $data
     * @return array $data
     */
    protected function addOrden($ordentrabajo)
    {
        if (isset($ordentrabajo)) {
            request()->merge(['ORTR_ID' => $ordentrabajo]);
        }
    }

    /**
     * Elimina un registro de la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function destroy($ordentrabajo, $id = null)
    {
        parent::destroyModel($id, false, 'json');
    }
}

<?php

namespace App\Nucleo\Backend\Controladores\Organizacion;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Modelos\Ciudad;
use App\Nucleo\Backend\Modelos\Proveedor;
use Yajra\DataTables\Facades\DataTables;

class ProveedorControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.proveedores';

    protected $vista = 'nucleo::organizacion.proveedores';

    protected $class = Proveedor::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Proveedor::join('CIUDADES', 'CIUDADES.CIUD_ID', '=', 'PROVEEDORES.CIUD_DOMICILIO')
            ->join('DEPARTAMENTOS', 'DEPARTAMENTOS.DEPA_ID', '=', 'CIUDADES.DEPA_ID')
            ->select([
                'PROV_ID',
                'PROV_NIT',
                'PROV_RAZONSOCIAL',
                'PROV_NOMBRECOMERCIAL',
                'PROV_NOMBRECLAVE',
                'PROV_COLOR',
                'CIUDADES.CIUD_NOMBRE',
                'PROV_DIRECCION',
                'PROV_TELEFONO',
                'PROV_FAX',
                'PROV_CREADOPOR',
                'PROV_FECHACREADO',
                'PROV_MODIFICADOPOR',
                'PROV_FECHAMODIFICADO',
            ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'PROV_NOMBRECOMERCIAL', ! $trash);
            }, false)
            ->make(true);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrCiudades = model_to_array(Ciudad::withDpto()->get(), 'CIUD_NOMBRE');

        return compact('arrCiudades') + ['route' => $this->route];
    }
}

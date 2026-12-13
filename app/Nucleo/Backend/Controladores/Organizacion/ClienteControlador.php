<?php

namespace App\Nucleo\Backend\Controladores\Organizacion;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Modelos\Ciudad;
use App\Nucleo\Backend\Modelos\Cliente;
use Yajra\DataTables\Facades\DataTables;

class ClienteControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.clientes';

    protected $vista = 'nucleo::organizacion.clientes';

    protected $class = Cliente::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Cliente::join('CIUDADES', 'CIUDADES.CIUD_ID', '=', 'CLIENTES.CIUD_DOMICILIO')
            ->select([
                'CLIE_ID',
                'CLIE_NIT',
                'CLIE_RAZONSOCIAL',
                'CLIE_NOMBRECOMERCIAL',
                'CLIE_NOMBRECLAVE',
                'CLIE_COLOR',
                'CIUDADES.CIUD_NOMBRE',
                'CLIE_DIRECCION',
                'CLIE_TELEFONO',
                'CLIE_FAX',
                'CLIE_NOMBREREPRESENTANTE',
                'CLIE_CEDULAREPRESENTANTE',
                'CLIE_CREADOPOR',
                'CLIE_FECHACREADO',
                'CLIE_MODIFICADOPOR',
                'CLIE_FECHAMODIFICADO',
            ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'CLIE_NOMBRECOMERCIAL', ! $trash);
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

<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Modelos\Ciudad;
use App\Nucleo\Backend\Modelos\Cliente;
use App\Nucleo\Backend\Modelos\Zona;
use Yajra\DataTables\Facades\DataTables;

class ZonaControlador extends Controller
{
    protected $route = 'cnfg-parametrizaciones.zonas';

    protected $vista = 'nucleo::configuracion.zonas';

    protected $class = Zona::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Zona::join('CIUDADES', 'CIUDADES.CIUD_ID', '=', 'ZONAS.CIUD_ID')
            ->join('DEPARTAMENTOS', 'DEPARTAMENTOS.DEPA_ID', '=', 'CIUDADES.DEPA_ID')
            ->join('CLIENTES', 'CLIENTES.CLIE_ID', '=', 'ZONAS.CLIE_ID')
            ->select([
                'ZONA_ID',
                'ZONA_DESCRIPCION',
                'CIUDADES.CIUD_NOMBRE',
                'CLIENTES.CLIE_RAZONSOCIAL',
                'ZONA_TIPO',
                'ZONA_COLOR',
                'ZONA_OBSERVACIONES',
                'ZONA_CREADOPOR',
                'ZONA_FECHACREADO',
                'ZONA_MODIFICADOPOR',
                'ZONA_FECHAMODIFICADO',
            ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'ZONA_DESCRIPCION', ! $trash);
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
        $arrClientes = model_to_array(Cliente::class, 'CLIE_NOMBRECOMERCIAL');
        $arrTipos = getGlobalParameterToArrayCombine('TIPOS_ZONAS', null);

        return compact('arrCiudades', 'arrClientes', 'arrTipos') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $zona = Zona::findOrFail($id);

        return view($this->vista('edit'), compact('zona') + $this->getArrays());
    }
}

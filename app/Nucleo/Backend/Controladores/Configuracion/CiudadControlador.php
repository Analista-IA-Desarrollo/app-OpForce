<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Modelos\Ciudad;
use App\Nucleo\Backend\Modelos\Departamento;
use Yajra\DataTables\Facades\DataTables;

class CiudadControlador extends Controller
{
    protected $route = 'cnfg-geograficos.ciudades';

    protected $vista = 'nucleo::configuracion.ciudades';

    protected $class = Ciudad::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Ciudad::join('DEPARTAMENTOS', 'DEPARTAMENTOS.DEPA_ID', '=', 'CIUDADES.DEPA_ID')
            ->join('PAISES', 'PAISES.PAIS_ID', '=', 'DEPARTAMENTOS.PAIS_ID')
            ->select([
                'CIUD_ID',
                'CIUD_CODIGO',
                'CIUD_NOMBRE',
                'DEPARTAMENTOS.DEPA_CODIGO',
                'DEPARTAMENTOS.DEPA_NOMBRE',
                'PAISES.PAIS_NOMBRE',
                'CIUD_CREADOPOR',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'CIUD_NOMBRE', ! $trash);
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
        $arrDepartamentos = model_to_array(Departamento::class, 'DEPA_NOMBRE');

        return compact('arrDepartamentos') + ['route' => $this->route];
    }
}

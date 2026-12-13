<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use App\Nucleo\Backend\Modelos\Departamento;
use App\Nucleo\Backend\Modelos\Pais;
use Yajra\DataTables\Facades\DataTables;

class DepartamentoControlador extends Controller
{
    protected $route = 'cnfg-geograficos.departamentos';

    protected $vista = 'nucleo::configuracion.departamentos';

    protected $class = Departamento::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Departamento::join('PAISES', 'PAISES.PAIS_ID', '=', 'DEPARTAMENTOS.PAIS_ID')
            ->select([
                'DEPA_ID',
                'DEPA_CODIGO',
                'DEPA_NOMBRE',
                'PAISES.PAIS_NOMBRE',
                'DEPA_CREADOPOR',
            ])
            ->withCount('ciudades');

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'DEPA_NOMBRE', ! $trash);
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
        $arrPaises = model_to_array(Pais::class, 'PAIS_NOMBRE');

        return compact('arrPaises') + parent::getArrays();
    }
}

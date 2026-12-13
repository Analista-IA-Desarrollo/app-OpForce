<?php

namespace App\Modulos\Agricola\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Agricola\Backend\Modelos\Recurso;
use App\Nucleo\Backend\Modelos\Proveedor;
use Yajra\DataTables\Facades\DataTables;

class RecursoControlador extends Controller
{
    protected $route = 'cnfg-parametrizaciones.recursos';

    protected $vista = 'agricola::recursos';

    protected $class = Recurso::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Recurso::leftJoin('PROVEEDORES', 'PROVEEDORES.PROV_ID', '=', 'RECURSOS.PROV_ID')
            ->select([
                'RECU_ID',
                'RECU_CODIGO',
                'RECU_DESCRIPCION',
                'RECU_TIPO',
                'RECU_RENDIMIENTO',
                'RECU_TIPOPROPIETARIO',
                'PROVEEDORES.PROV_RAZONSOCIAL',
                'RECU_OBSERVACIONES',
                'RECU_CREADOPOR',
                'RECU_FECHACREADO',
                'RECU_MODIFICADOPOR',
                'RECU_FECHAMODIFICADO',
            ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'RECU_DESCRIPCION', ! $trash);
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
        $arrProveedores = model_to_array(Proveedor::class, 'PROV_RAZONSOCIAL');
        $arrTipos = buildArraySelect(Recurso::TIPOS);

        return compact('arrProveedores', 'arrTipos') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $recurso = Recurso::findOrFail($id);

        return view($this->vista('edit'), compact('recurso') + $this->getArrays());
    }
}

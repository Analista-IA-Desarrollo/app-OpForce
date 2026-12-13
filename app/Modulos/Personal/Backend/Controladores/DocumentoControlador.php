<?php

namespace App\Modulos\Personal\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Documento;
use Yajra\DataTables\Facades\DataTables;

class DocumentoControlador extends Controller
{
    protected $route = 'cnfg-organizacionales.documentos';

    protected $vista = 'personal::documentos';

    protected $class = Documento::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Documento::select([
            'DOCU_ID',
            'DOCU_TIPO',
            'DOCU_MODELO',
            'DOCU_FECHACREADO',
        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'DOCU_TIPO', ! $trash);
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
        $modelos = Documento::MODELOS;

        return compact('modelos') + ['route' => $this->route];
    }
}

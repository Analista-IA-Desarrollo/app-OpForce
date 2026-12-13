<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use Yajra\DataTables\Facades\DataTables;

class CcPlantaControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.plantas';

    protected $vista = 'cargues::plantas';

    protected $class = CcPlanta::class;

    /**
     * Retorna json para DataTable.
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;

        $model = new $this->class;

        $query = CcPlanta::select([
            'PLNT_ID',
            'PLNT_CODIGO',
            'PLNT_NOMBRE',
            'PLNT_ESTADO',
            'PLNT_CREADOPOR',
            'PLNT_FECHACREADO',
            'PLNT_MODIFICADOPOR',
            'PLNT_FECHAMODIFICADO',
        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash
                    ? parent::buttonRestore($row, $model)
                    : parent::buttonEdit($row)
                )
                .$this->buttonDelete(
                    $row,
                    'PLNT_ID',
                    ! $trash
                );
            }, false)
            ->make(true);
    }

    /**
     * Construye arrays para usarlos en los selects.
     */
    protected function getArrays($model = null)
    {
        return [
            'route' => $this->route,
        ];
    }

    /**
     * Muestra el formulario para editar un registro.
     */
    public function edit($id)
    {
        $planta = CcPlanta::findOrFail($id);

        return view($this->vista('edit'),
            compact('planta') + $this->getArrays()
        );
    }
}

<?php

namespace App\Modulos\Cargues\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Cargues\Backend\Modelos\CcCliente;
use Yajra\DataTables\Facades\DataTables;

class CcClienteControlador extends Controller
{
    protected $route = 'gestion-operativa.control-cargues.clientes';

    protected $vista = 'cargues::clientes';

    protected $class = CcCliente::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;

        $model = new $this->class;

        $query = CcCliente::select([
            'CLIENTE_ID',
            'CLIENTE_CODIGO',
            'CLIENTE_NOMBRE',
            'CLIENTE_ESTADO',
            'CLIE_CREADOPOR',
            'CLIENTE_FECHACREADO',
            'CLIE_MODIFICADOPOR',
            'CLIENTE_FECHAMODIFICADO',
        ]);

        if ($trash) {
            $query = $query->onlyTrashed();
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash
                    ? parent::buttonRestore($row, $model)
                    : parent::buttonEdit($row)
                ).$this->buttonDelete(
                    $row,
                    'CLIENTE_NOMBRE',
                    ! $trash
                );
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
        return [
            'route' => $this->route,
        ];
    }

    /**
     * Muestra el formulario para editar un registro.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $cliente = CcCliente::findOrFail($id);

        return view($this->vista('edit'),
            compact('cliente') + $this->getArrays()
        );
    }
}

<?php

namespace App\Nucleo\Backend\Controladores\Seguridad;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use Yajra\DataTables\Facades\DataTables;

class PermissionControlador extends Controller
{
    protected $route = 'auth.permisos';

    protected $vista = 'nucleo::seguridad.permisos';

    protected $class = Permission::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $model = new $this->class;

        $query = Permission::select([
            'id',
            'name',
            'display_name',
            'PERM_FECHACREADO', 'PERM_FECHAMODIFICADO',
        ])
            ->withCount('roles');

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) {
                return parent::buttonEdit($row).$this->buttonDelete($row, 'name', true);
            }, false)
            ->make(true);
    }

    /**
     * Muestra el formulario para crear un nuevo registro.
     *
     * @return Response
     */
    public function create()
    {
        $arrRoles = model_to_array(Role::class, 'display_name');

        return view($this->vista('create'), compact('arrRoles'));
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $permiso = Permission::findOrFail($id);
        $arrRoles = model_to_array(Role::class, 'display_name');

        return view($this->vista('edit'), compact('permiso', 'arrRoles'));
    }
}

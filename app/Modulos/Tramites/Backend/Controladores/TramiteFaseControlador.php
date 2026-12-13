<?php

namespace App\Modulos\Tramites\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use Yajra\DataTables\Facades\DataTables;

class TramiteFaseControlador extends Controller
{
    protected $route = 'workflows.tramitesfases';

    protected $vista = 'tramites::tramitesfases';

    protected $class = TramiteFase::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = TramiteFase::leftJoin('roles', 'roles.id', '=', 'TRAMITESFASES.ROLE_ID')
            ->join('TRAMITES', 'TRAMITES.TRAM_ID', '=', 'TRAMITESFASES.TRAM_ID')
            ->select([
                'TRAMITESFASES.TRFA_ID',
                'TRAMITESFASES.FAPR_ID',
                'TRAMITES.TRAM_NOMBRE',
                'TRAMITESFASES.TRFA_NOMBRE',
                'TRAMITESFASES.TRFA_DESCRIPCION',
                'roles.name',
                'TRAMITESFASES.TRFA_REQPREREQUISITO',
                'TRAMITESFASES.TRFA_REQAUTORIZACION',
                'TRAMITESFASES.TRFA_ORDEN',
                'TRAMITESFASES.TRFA_OBSERVACIONES',
                'TRAMITESFASES.TRFA_CREADOPOR',
            ]);

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'TRFA_NOMBRE', ! $trash);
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
        $arrTramites = model_to_array(Tramite::class, 'TRAM_NOMBRE');
        $arrTramitesFases = model_to_array(TramiteFase::withTramite()->get(), 'TRFA_NOMBRE');
        $arrRoles = model_to_array(Role::class, 'display_name');

        return compact('arrTramites', 'arrTramitesFases', 'arrRoles') + ['route' => $this->route];
    }

    /**
     * Vista ver el formulario parcial de tramitefase
     *
     * @return json
     */
    public function show($id)
    {
        $tramitefase = TramiteFase::findOrFail($id);

        return view($this->vista('show'), compact('tramitefase'));
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $tramitefase = TramiteFase::findOrFail($id);

        return view($this->vista('edit'), compact('tramitefase') + $this->getArrays());
    }
}

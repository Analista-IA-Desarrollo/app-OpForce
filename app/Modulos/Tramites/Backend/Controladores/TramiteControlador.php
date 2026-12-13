<?php

namespace App\Modulos\Tramites\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use Yajra\DataTables\Facades\DataTables;

class TramiteControlador extends Controller
{
    protected $route = 'workflows.tramites';

    protected $vista = 'tramites::tramites';

    protected $class = Tramite::class;

    public function __construct()
    {
        parent::__construct();
        // Auditoría 2026-12: show solo tenía «auth»; pide el permiso de lectura de tipos de trámite.
        $this->middleware('permission:tramite-index|tramite-edit,web', ['only' => ['show']]);
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = Tramite::with('roles', 'tramitesfases')
            ->select([
                'TRAM_ID',
                'TRAM_NOMBRE',
                'TRAM_DESCRIPCION',
                'TRAM_AREA',
                'TRAM_OBSERVACIONES',
                'TRAM_CREADOPOR',
            ])
            ->withCount('tramitesfases');

        return DataTables::eloquent($query)
            ->addColumn('roles', function ($row) {
                $r = '';
                foreach ($row->roles as $rol) {
                    $r .= '<span class="label label-default">'.$rol->name.'</span> ';
                }

                return '<div>'.$r.'</div>';
            }, false)
            /*->filterColumn('roles', function($query, $keyword) {
                $query->whereLike('roles.name', $keyword);
            })*/
            ->addColumn('action', function ($row) use ($model, $trash) {
                return parent::buttonShow($row).
                    ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                    $this->buttonDelete($row, 'TRAM_NOMBRE', ! $trash);
            }, false)
            ->rawColumns(['roles', 'action'])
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
        $arrTramitesFases = model_to_array(TramiteFase::class, 'TRFA_DESCRIPCION');
        $arrRoles = model_to_array(Role::class, 'display_name');

        return compact('arrTramites', 'arrTramitesFases', 'arrRoles') + ['route' => $this->route];
    }

    /**
     * Vista ver el formulario parcial de tramite, pero se le pasa un TramiteRadicado
     *
     * @return json
     */
    public function show($id)
    {
        $tramite = Tramite::with([
            'tramitesfases',
            'tramitesfases.role',
            'tramitesfases.prerequisito',
        ])->findOrFail($id);

        $tramiteFaseCtrl = new TramiteFaseControlador;
        $arrsFase = $tramiteFaseCtrl->getArrays();
        $arrsFase['routeFase'] = $arrsFase['route'];
        unset($arrsFase['route']);

        return view($this->vista('show'), compact('tramite') + $arrsFase + ['route' => $this->route]);
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $tramite = Tramite::with('tramitesfases')->findOrFail($id);

        return view($this->vista('edit'), compact('tramite') + $this->getArrays());
    }
}

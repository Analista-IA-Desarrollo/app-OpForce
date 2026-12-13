<?php

namespace App\Modulos\Tramites\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Modulos\Tramites\Backend\Modelos\TramiteAutorizador;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use Yajra\DataTables\Facades\DataTables;

class TramiteAutorizadorControlador extends Controller
{
    protected $route = 'workflows.tramitesautorizadores';

    protected $vista = 'tramites::tramitesautorizadores';

    protected $class = TramiteAutorizador::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData()
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = TramiteAutorizador::join('TRAMITESFASES', 'TRAMITESFASES.TRFA_ID', '=', 'TRAMITESAUTORIZADORES.TRFA_ID')
            ->join('TRAMITES', 'TRAMITES.TRAM_ID', '=', 'TRAMITESFASES.TRAM_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'TRAMITESAUTORIZADORES.TERC_ID')
            ->select([
                'TRAMITESAUTORIZADORES.TRAU_ID',
                'TRAMITES.TRAM_NOMBRE',
                'TRAMITESFASES.TRFA_NOMBRE',
                'TERCEROS.TERC_IDENTIFICACION',
                'TRAMITESAUTORIZADORES.TRAU_CREADOPOR',
            ])
            ->orderBy('TRAM_NOMBRE', 'ASC')
            ->orderBy('TRFA_ORDEN', 'ASC');

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'TRAU_ID', ! $trash);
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
        $arrFasesTramites = model_to_array(TramiteFase::class, expression_concat(['TRAM_ID',  'TRFA_NOMBRE'], 'TRFA_NOMBRE'));
        $arrTerceros = model_to_array(Tercero::class, expression_concat(['TERC_IDENTIFICACION', 'TERC_NOMBRE'], 'TERCERO', null, ' - '));

        return compact('arrFasesTramites', 'arrTerceros') + ['route' => $this->route];
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $tramiteautorizador = TramiteAutorizador::findOrFail($id);

        return view($this->vista('edit'), compact('tramiteautorizador') + $this->getArrays());
    }
}

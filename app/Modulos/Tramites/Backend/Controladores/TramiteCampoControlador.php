<?php

namespace App\Modulos\Tramites\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteCampo;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use Yajra\DataTables\Facades\DataTables;

class TramiteCampoControlador extends Controller
{
    protected $route = 'workflows.tramitescampos';

    protected $vista = 'tramites::tramitescampos';

    protected $class = TramiteCampo::class;

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getData($fase = null)
    {
        $trash = request()->get('trash') ? true : false;
        $model = new $this->class;

        $query = TramiteCampo::join('TRAMITESFASES as tf', 'tf.TRFA_ID', '=', 'TRAMITESCAMPOS.TRFA_ID')
            ->join('TRAMITES as t', 't.TRAM_ID', '=', 'tf.TRAM_ID')
            ->orderBy('TRCA_ID');

        if (isset($fase)) {
            $query->where('tf.TRFA_ID', $fase)
                ->select([
                    'TRCA_ID',
                    'TRAM_NOMBRE as Trámite',
                    'tf.TRFA_ORDEN as Órden Fase',
                    'tf.TRFA_NOMBRE as Fase',
                    'TRCA_NAME as Nombre',
                    'TRCA_ORDER as Órden Campo',
                    'TRCA_LABEL as Label',
                    'TRCA_DESCRIPTION as Descripción',
                    'TRCA_TYPE as Tipo',
                    'TRCA_ISDECISIVE as ¿Decisivo?',
                    'TRCA_DECISIVEVALUE as Valor Decisivo',
                    'TRCA_REQUIRED as ¿Requirido?',
                    'TRCA_ISDATASTATIC as ¿Estático?',
                    'TRCA_DATASTATIC as Dato Estático',
                    'TRCA_SIZE as Tamaño',
                    'TRCA_LENGTH as Longitud',
                    'TRCA_CREADOPOR as Creador',
                ]);
        } else {
            $query->select([
                'TRCA_ID',
                'TRAM_NOMBRE',
                'tf.TRFA_ORDEN',
                'tf.TRFA_NOMBRE',
                'TRCA_NAME',
                'TRCA_ORDER',
                'TRCA_LABEL',
                'TRCA_TYPE',
                'TRCA_ISDECISIVE',
                'TRCA_SIZE',
                'TRCA_LENGTH',
                'TRCA_CREADOPOR',
            ]);
        }

        return DataTables::eloquent($query)
            ->addColumn('action', function ($row) use ($model, $trash) {
                return ($trash ? parent::buttonRestore($row, $model) : parent::buttonEdit($row)).
                        $this->buttonDelete($row, 'TRCA_NOMBRE', ! $trash);
            }, false)
            ->make(true);
    }

    /**
     * Retorna json para Datatable.
     *
     * @return json
     */
    public function getDataJson($fase)
    {
        $data = $this->getData($fase);

        return response()->json([
            'status' => 'OK',
            'data' => $data,
        ]);
    }

    /**
     * Contruye arrays para usarlos en los selects
     *
     * @return array
     */
    protected function getArrays($model = null)
    {
        $arrTramitesFases = model_to_array(TramiteFase::class, 'TRFA_DESCRIPCION');

        return compact('arrTramitesFases') + ['route' => $this->route];
    }

    /**
     * Vista ver el formulario parcial de tramite
     *
     * @return json
     */
    public function show($id)
    {
        $tramite = Tramite::findOrFail($id);

        return view($this->vista('show'), compact('tramite'));
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $tramitecampo = TramiteCampo::findOrFail($id);

        return view($this->vista('edit'), compact('tramitecampo') + $this->getArrays());
    }
}

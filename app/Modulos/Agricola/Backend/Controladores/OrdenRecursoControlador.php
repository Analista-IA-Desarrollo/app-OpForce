<?php

namespace App\Modulos\Agricola\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\Agricola\Backend\Modelos\OrdenRecurso;
use App\Modulos\Agricola\Backend\Modelos\Recurso;
use App\Modulos\Facturacion\Backend\Modelos\Tarifa;

class OrdenRecursoControlador extends Controller
{
    protected $route = 'gestion-negocio.ordenesrecursos';

    protected $vista = 'agricola::ordenesrecursos';

    protected $class = OrdenRecurso::class;

    /** Para qué sirve esto??
     * @param  Model  $model
     * @return Model $model
     */
    protected function beforeSave($model)
    {
        $TARI_ID = $model->TARI_ID;
        $model->UNME_ID = Tarifa::with('recurso')->findOrFail($TARI_ID)->recurso->UNME_ID;

        return $model;
    }

    /**
     * Muestra el formulario para editar un registro en particular.
     *
     * @param  int  $id
     * @return Response
     */
    public function edit($id)
    {
        $ordenRecurso = OrdenRecurso::findOrFail($id);

        return view($this->vista('edit'), compact('ordenRecurso'));
    }

    /**
     * Validar si el recurso de la orden tiene avance
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function preDestroy($model)
    {
        if ($model->avance_pctg > 0) {
            $msg = 'Recurso tiene avances registrados, imposible borrar.';

            if (request()->ajax()) {
                return response()->json([
                    'status' => 'ERR',
                    'msg' => $msg,
                ])->send();
            } else {
                flash_modal($msg, 'danger');

                return redirect()->back()->send();
            }
        } else {
            return $model;
        }
    }
}

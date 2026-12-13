<?php

namespace App\Http\Controllers\Concerns;

use Auth;

/**
 * Eliminar, restaurar y vaciar la papelera, validando que el registro no tenga relaciones.
 * Lo usa App\Http\Controllers\Controller (base de los controladores CRUD).
 */
trait EliminaRegistros
{
    /**
     * Elimina un registro por ajax.
     *
     * @param  int  $id
     * @param  string  $class
     * @param  string  $redirect
     * @return Response json
     */
    protected function destroyModelAjax($id)
    {
        $this->destroyModel($id, true, 'json');
    }

    /**
     * Elimina un registro en la base de datos.
     *
     * @param  int  $id
     * @param  bool  $softDelete
     * @param  string  $redirect
     * @return Response
     */
    protected function destroyModel($id, $softDelete = true, $redirect = null)
    {
        $msg = [];
        $hasRelations = false;
        $class = get_model($this->class);
        $nameClass = str_upperspace(class_basename($class));
        $model = $softDelete ? $class::find($id) : $class::withTrashed()->find($id);

        $redirect = ! isset($redirect) && request()->ajax() ? 'json' : $redirect;

        if (isset($model)) {

            // Tareas previas al borrado.
            $this->preDestroy($model);

            if ($softDelete) {
                $prefix = strtoupper(substr($class::CREATED_AT, 0, 4));
                $created_by = $prefix.'_CREADOPOR';

                // Si el registro fue creado por SYSTEM, no se puede borrar.
                if ($model->$created_by == 'SYSTEM') {
                    $msg = ['type' => 'modal', 'status' => 'danger', 'msg' => $nameClass.' '.$id.' no se puede borrar (Creado por SYSTEM).'];
                } else {
                    $relations = $model->relationships('HasMany');
                    $hasRelations = $this->validateRelations($nameClass, $relations);
                    if (! $hasRelations) {
                        if ($model instanceof \Symfony\Component\HttpFoundation\Response) {
                            return $model;
                        }
                        $model->delete();
                        $msg = ['type' => 'alert', 'status' => 'success', 'msg' => $nameClass.' '.$id.' eliminado exitosamente.'];
                    }
                }
            } else {
                $model->forceDelete();
                $msg = ['type' => 'alert', 'status' => 'success', 'msg' => $nameClass.' '.$id.' fue eliminado del sistema exitosamente.'];
            }
        } else {
            $msg = ['type' => 'alert', 'status' => 'danger', 'msg' => $nameClass.' '.$id.' no existe.'];
        }

        if (($redirect == 'json' || request()->ajax())) {
            if ($hasRelations) {
                $msg['status'] = 'success';
                $msg['msg'] = 'Modelo con relaciones... reload...';
            }

            $resp = response()->json([
                'status' => $msg['status'] == 'success' ? 'OK' : 'ERR',
                'msg' => $msg['msg'],
                'csrfToken' => csrf_token(),
            ]);

            return $softDelete ? $resp->send() : $resp;
        } else {
            if (count($msg)) {
                $call_alert = 'flash_'.$msg['type'];
                $call_alert($msg['msg'], $msg['status']);
            }

            return $this->redirect($model, isset($redirect) ? $redirect : $this->route.($softDelete ? '.index' : '.trash'));
        }
    }

    /**
     * Funcion para sobrecarga y realizar funciones adicionales antes de borrar el modelo.
     * Ej: Cambiar datos.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function preDestroy($model) {}

    /**
     * Elimina un registro en la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    public function forceDelete($id, $showMsg = true)
    {
        if (Auth::user()->can(['app-trash'])) {
            return $this->destroyModel($id, false);
        } else {
            flash_alert('No tiene permisos suficientes para eliminar registros.', 'danger');

            return redirect()->back();
        }
    }

    /**
     * Elimina todos los registros borrados de la base de datos.
     *
     * @param  int  $OPER_ID
     * @return Response
     */
    protected function emptyTrash($showMsg = true)
    {
        $class = get_model($this->class);
        $models = $class::onlyTrashed();

        $count = $models->get()->count();
        $models->forceDelete();

        // redirecciona al index de controlador
        if ($showMsg) {
            flash_alert('¡'.$count.' registros de '.str_upperspace(class_basename($class)).' eliminados exitosamente!', 'success');

            return redirect()->back();
        }
    }

    /**
     * Restaura un registro eliminado de la base de datos.
     *
     * @param  int  $id
     * @return Response
     */
    protected function restore($id, $showMsg = true)
    {
        // Se obtiene el registro
        $class = get_model($this->class);
        $model = $class::onlyTrashed()->findOrFail($id);

        $nameClass = str_upperspace(class_basename($class));

        $model = $this->preRestore($model);
        $model->restore();
        // $model->history()->restore();
        flash_alert($nameClass.' '.$id.' restaurado exitosamente!', 'success');

        return redirect()->back();
        // return redirect()->route(isset($redirect) ? $redirect : $this->route.'.index', ['trash'=>true])->send();
    }

    /**
     * Funcion para sobrecarga y realizar funciones adicionales antes de borrar el modelo.
     * Ej: Cambiar datos.
     *
     * @param  Model  $model
     * @return Model $hasRelations
     */
    protected function preRestore($model)
    {
        return $model;
    }

    protected function validateRelations($nameClass, $relations)
    {
        $hasRelations = false;
        $strRelations = [];

        foreach ($relations as $relation => $info) {
            if ($info['count'] > 0) {
                $strRelations[] = $info['count'].' '.$relation;
                $hasRelations = true;
            }
        }

        if (! empty($strRelations)) {
            session()->flash('deleteWithRelations', compact('nameClass', 'strRelations'));
        }

        return $hasRelations;
    }
}

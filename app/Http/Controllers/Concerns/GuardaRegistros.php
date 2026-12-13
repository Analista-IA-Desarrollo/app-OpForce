<?php

namespace App\Http\Controllers\Concerns;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

/**
 * Crear y actualizar registros: validación con las reglas del modelo, mayúsculas, relaciones,
 * ganchos beforeSave/afterSave y la respuesta (JSON o redirección).
 * Lo usa App\Http\Controllers\Controller (base de los controladores CRUD).
 */
trait GuardaRegistros
{
    /**
     * {@inheritdoc}
     */
    protected function formatValidationErrors(ValidatorMessages $validator)
    {
        return $validator->errors()->all();
    }

    /**
     * Get a validator for an incoming registration request.
     *
     * @param  Request  $request
     * @param  int  $id
     * @return void
     */
    protected function validateRules($request, $id = 0)
    {
        $rule = call_user_func($this->class.'::rules', $id);

        return Validator::make($request, $rule);
    }

    /**
     * Guarda el registro nuevo en la base de datos.
     *
     * @param  array  $param
     * @return Response
     */
    protected function storeModel($param = [])
    {
        $param['redirectindex'] = $param['redirectindex'] ?? true;
        $param['reload'] = $param['reload'] ?? false;

        // Datos recibidos desde la vista.
        $data = isset($this->data) ? $this->data : $this->getRequest();

        if (request()->ajax()) {
            $param['redirectindex'] = false;
        }

        $validator = $this->validateRules($data);

        if ($validator->passes()) {
            $class = get_model($this->class);
            $model = new $class;
            $return = $this->saveData($model, $data, $param['redirectindex']);
        } else {
            $return = $param['redirectindex'] ? redirect()->back()->withErrors($validator)->withInput() : $validator;
        }

        return $this->return($return, $param['reload']);
    }

    /**
     * Actualiza un registro en la base de datos.
     *
     * @param  int  $id
     * @param  array  $relations
     * @return Response
     */
    protected function updateModel($id, $param = [])
    {
        $param['redirectindex'] = $param['redirectindex'] ?? true;
        $param['reload'] = $param['reload'] ?? false;

        // Datos recibidos desde la vista.
        $data = isset($this->data) ? $this->data : $this->getRequest();

        if (request()->ajax()) {
            $param['redirectindex'] = false;
        }

        $validator = $this->validateRules($data, $id);

        if ($validator->passes()) {
            $class = get_model($this->class);
            $model = $class::findOrFail($id);
            $return = $this->saveData($model, $data, $param['redirectindex']);
        } else {
            $return = $param['redirectindex'] ? redirect()->back()->withErrors($validator)->withInput() : $validator;
        }

        return $this->return($return, $param['reload']);
    }

    /**
     * Verifica si la petición fue por ajax y retorna el resultado
     *
     * @param  int  $id
     * @param  array  $relations
     * @return Response
     */
    protected function return($data, $reload = false, $includeModel = false)
    {
        $dataIsModel = $data instanceof \Illuminate\Database\Eloquent\Model;
        if (request()->ajax()) {
            if ($dataIsModel) {
                $status = 'OK';
                $id = $data->getKey();
                $msg = ($data->wasRecentlyCreated ? 'Creado' : 'Modificado').' exitosamente';
            } else {
                $status = 'ERR';
                if ($data instanceof \Illuminate\Validation\Validator) {
                    $msg = ['FAIL' => $data->messages()->toJson()];
                } elseif (is_string($data)) {
                    $msg = $data;
                } else {
                    $msg = 'Error no controlado';
                }
            }
            $resp = [
                'reload' => $reload,
                'status' => $status,
                'msg' => $msg,
                'id' => $id ?? null,
            ];

            if ($includeModel) {
                $resp['model'] = $dataIsModel ? $data : null;
            }

            return response()->json($resp)->send();
        } else {
            return $dataIsModel ? $data : $data->send();
        }
    }

    /**
     * Al finalizar creación o actualización, redirige a la vista.
     *
     * @param  Model  $model
     * @return Response
     */
    protected function redirect($model, $route = null)
    {
        if (! isset($route)) {
            $route = $this->route.'.index';
        }

        return redirect()->route($route)->send();
    }

    /**
     * Funcion para desplegar flash_alert informativo.
     *
     * @param  Model  $model
     */
    protected function setFlashAlert($model): void
    {
        if (! request()->ajax()) {
            $event = $model->wasRecentlyCreated ? 'creado' : 'actualizado';
            flash_alert('Registro '.str_upperspace(class_basename($model)).' '.$model->getKey().' '.$event.' exitosamente.', 'success');
        }
    }

    /**
     * Funcion para sobrecarga y realizar funciones adicionales antes de crear o modificar el modelo.
     * Ej: Procesar archivos.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function beforeSave($model)
    {
        return $model;
    }

    /**
     * Funcion para sobrecarga y realizar funciones adicionales después de crear o modificar el modelo.
     * Ej: Crear relaciones.
     *
     * @param  Model  $model
     * @return Model $model
     */
    protected function afterSave($model, $data)
    {
        return $model;
    }

    /**
     * Obtiene los datos recibidos por request, convierte a mayúsculas y elimina los input vacíos
     *
     * @return array
     */
    protected function getRequest($opts = [])
    {
        $exceptions = (isset($this->route) && in_array($this->route, [
            'app.menu',
            'auth.roles',
            'auth.permisos',
        ]));

        $data = request()->except($opts['except'] ?? []);
        foreach ($data as $input => $value) {
            if ($value == '') {
                $data[$input] = null;
            } elseif (! (
                $value instanceof UploadedFile ||
                is_bool($value) ||
                $this->isFieldNoUppercase($input)
            )) {
                $data[$input] = ($exceptions || ($input == '_token') || is_array($value))
                    ? $value
                    : mb_strtoupper($value);
            }
        }

        if (Arr::has($data, 'email')) {
            $data['email'] = mb_strtolower($data['email']);
        }

        return $data;
    }

    /**
     * Verifica si el campo se encuentra registrado para no convertir a mayusculas en el modelo.
     */
    protected function isFieldNoUppercase($input): bool
    {
        $fieldsNoUppercase = $this->getFieldsNoUppercase();
        foreach ($fieldsNoUppercase as $pattern) {
            $regex = '/^'.$pattern.'$/';
            if (preg_match($regex, $input)) {
                return true;
            }
        }

        return false;
    }

    /**
     * Obtiene los campos definidos en el modelo a los cuales no se debe modificar a mayúsculas.
     */
    private function getFieldsNoUppercase(): array
    {
        $fields = (isset($this->class) && class_exists($this->class) && method_exists($this->class, 'getNoUppercase'))
            ? $this->class::getNoUppercase()
            : [];

        return $fields;
    }

    /**
     * Guarda el modelo y sus relaciones
     *
     * @param  Model  $model
     * @return array
     */
    private function saveData($model, $data, $redirectindex)
    {
        if (Arr::has($data, 'password')) {
            $data['password'] = bcrypt($data['password']);
        }

        $model->fill($data);
        $model = $this->beforeSave($model);

        if ($model instanceof \Illuminate\Database\Eloquent\Model) {
            $model->save();
            $model = $this->afterSave($model, $data);
            $this->storeRelations($model, $data);

            $this->setFlashAlert($model);
        }

        if ($redirectindex) {
            return $this->redirect($model);
        } else {
            return $model;
        }
    }

    /**
     * Obtiene un array con las relaciones del modelo.
     *
     * @param  Model  $model
     * @param  array  $data
     * @return array
     */
    private function getRelationships($model, $data)
    {
        $relationships = $model->getRelationships();
        foreach ($relationships as $key => $arr) {
            if (array_key_exists($key, $data)) {
                $relationships[$key]['data'] = $data[$key];
            } else {
                $relationships[$key]['data'] = [];
            }
        }

        return $relationships;
    }

    /**
     * Guarda las relaciones entre modelos.
     *
     * @param  Illuminate\Database\Eloquent\Model  $model
     * @param  array  $data
     * @return void
     */
    private function storeRelations($model, $data)
    {
        $relationships = $this->getRelationships($model, $data);
        foreach ($relationships as $nameRel => $infoRel) {
            if (is_array($infoRel['data']) && in_array($infoRel['type'], ['BelongsToMany', 'MorphToMany'])) {
                $result = $model->$nameRel()->sync($infoRel['data'], true);
            }
        }
    }
}

<?php

namespace App\Nucleo\Backend\Controladores\Configuracion;

use App\Http\Controllers\Controller;
use Exception;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

class ModelControlador extends Controller
{
    private $alerts = [];

    private $class;

    public function __construct()
    {
        // parent::__construct();
        $this->middleware('permission:app-model');
    }

    /**
     * Crear o actualizar registros por ajax cargados desde un archivo de excel.
     *
     * @param  string  $modelClass  Nombre de la clase del modelo
     * @param  Request  $request  Solicitud HTTP
     * @return JsonResponse Respuesta JSON con el resultado de la operación
     */
    public function createFromAjax($modelClass, Request $request)
    {
        try {
            // Inicializar el modelo y obtener configuraciones
            $this->initializeModel($modelClass);
            $prefix = $this->getTablePrefix();

            // Procesar datos de la solicitud
            $processedData = $this->processRequestData($prefix);
            $attr = $processedData['attributes'];
            $relations = $processedData['relations'];

            // Validar y procesar relaciones BelongsTo
            $this->processBelongsToRelations($relations, $attr);

            // Buscar el modelo
            $model = $this->findModel($attr);

            // Validar datos según reglas del modelo
            $this->validateModelData($attr, $model);

            // Guardar o actualizar el modelo
            $model = $this->saveOrUpdateModel($model, $attr);

            // Procesar relaciones HasMany y BelongsToMany
            $model = $this->processHasManyRelations($relations, $model);

            // Preparar mensaje de respuesta
            $message = $this->prepareSuccessMessage($model, $attr);

            return response()->json([
                'status' => 'OK',
                'alerts' => $this->alerts,
                'msg' => $message,
                'csrfToken' => csrf_token(),
            ]);
        } catch (Exception $e) {
            $errorMessage = $e->getMessage();

            // Si es un error de validación, ya está formateado
            // Si es otro tipo de error, formatearlo adecuadamente
            if (strpos($errorMessage, '•') === false) {
                $errorMessage = '• Error: '.$errorMessage;
            }

            return response()->json([
                'status' => 'ERR',
                'msg' => $errorMessage,
                'csrfToken' => csrf_token(),
            ]);
        }
    }

    /**
     * Inicializa la clase del modelo y verifica su existencia.
     *
     * @param  string  $modelClass  Nombre de la clase del modelo
     *
     * @throws Exception Si el modelo no está definido o no existe
     */
    private function initializeModel($modelClass)
    {
        $modelClass = $this->getModel($modelClass);
        $this->class = $modelClass;
    }

    /**
     * Obtiene el prefijo de la tabla basado en el nombre de la columna CREATED_AT.
     *
     * @return string Prefijo de la tabla (primeros 5 caracteres en mayúsculas)
     */
    private function getTablePrefix()
    {
        return strtoupper(substr($this->class::CREATED_AT, 0, 5));
    }

    /**
     * Procesa los datos de la solicitud separando atributos y relaciones.
     *
     * @param  string  $prefix  Prefijo de la tabla
     * @return array Array con atributos y relaciones procesados
     */
    private function processRequestData($prefix)
    {
        $data = request()->all();
        $relationships = $this->class::getRelationships();
        $keysRelationships = array_keys($relationships);

        // Separar atributos de relaciones
        $relations = Arr::only($data, $keysRelationships);
        $attr = Arr::except($data + ['CREADOPOR' => auth()->user()->username], $keysRelationships);

        // Aplicar prefijo a los nombres de columnas que no lo tengan
        $attr = array_combine(
            array_map(function ($k) use ($prefix) {
                $hasPrefix = preg_match('/^[A-Z]{4}_/', substr($k, 0, 5));

                return $hasPrefix ? $k : $prefix.$k;
            }, array_keys($attr)),
            $attr
        );

        request()->merge($data);

        return [
            'attributes' => $attr,
            'relations' => $relations,
            'relationships' => $relationships,
        ];
    }

    /**
     * Procesa las relaciones BelongsTo y agrega las claves foráneas al array principal.
     *
     * @param  array  $relations  Datos de las relaciones
     * @param  array  &$attr  Atributos del modelo (pasado por referencia)
     */
    private function processBelongsToRelations($relations, &$attr)
    {
        $relationships = $this->class::getRelationships();
        $relsBelongsTo = array_filter($relationships, function ($val) {
            return $val['type'] == 'BelongsTo';
        });

        foreach ($relsBelongsTo as $rel => $value) {
            if (isset($relations[$rel])) {
                $this->associateBelongsToModel($rel, $value, $relations[$rel], $attr);
            }
        }
    }

    /**
     * Analiza las reglas y determina el tipo de dato principal
     */
    private function analyzeFieldType($rules)
    {
        if (! is_array($rules)) {
            return 'string'; // tipo por defecto
        }

        $ruleStrings = [];
        foreach ($rules as $rule) {
            if (is_string($rule)) {
                $ruleStrings[] = $rule;
            } elseif (is_object($rule)) {
                $ruleStrings[] = get_class($rule);
            }
        }

        // Prioridad de tipos (de más específico a menos específico)
        $typePriorities = [
            'numeric' => ['numeric', 'integer', 'decimal'],
            'boolean' => ['boolean', 'accepted'],
            'array' => ['array'],
            'date' => ['date', 'date_format'],
            'string' => ['string', 'email', 'max', 'min', 'size', 'between'],
        ];

        foreach ($typePriorities as $type => $indicators) {
            foreach ($indicators as $indicator) {
                foreach ($ruleStrings as $rule) {
                    if (str_starts_with($rule, $indicator)) {
                        return $type;
                    }
                }
            }
        }

        return 'string'; // tipo por defecto
    }

    /**
     * Asocia un modelo relacionado BelongsTo y establece la clave foránea correspondiente.
     *
     * @param  string  $relationName  Nombre de la relación
     * @param  array  $relationData  Datos de la relación
     * @param  mixed  $relationValue  Valor de la relación
     * @param  array  &$attr  Atributos del modelo (pasado por referencia)
     */
    private function associateBelongsToModel($relationName, $relationData, $relationValue, &$attr)
    {
        $class = get_model($relationData['model']);
        $query = new $class;
        $filterKey = $query::getFilterKey();
        $data = [$relationName => $relationValue];
        $prefix = strtoupper(substr($class::CREATED_AT, 0, 5));

        $rules = \Arr::only(call_user_func($class.'::rules'), $filterKey)[$filterKey] ?? [];
        $rule = [$relationName => $this->analyzeFieldType($rules)];

        $validator = $this->validator($data, $rule, $prefix);

        if ($validator->passes()) {
            // Comparacion sin distincion de mayusculas/minusculas: antes
            // solo se normalizaba el valor buscado (mb_strtoupper) pero no
            // el valor almacenado, asi que un nombre guardado con mayusculas
            // y minusculas mixtas (ej. "Sibate") nunca coincidia.
            //
            // El cast ::text es necesario porque UPPER() de Postgres solo
            // acepta texto: si el filterKey es una columna numerica (ej.
            // PROV_NIT en Proveedor, que es bigint) la consulta fallaba con
            // "function upper(bigint) does not exist". El cast no afecta
            // columnas que ya son texto (varchar/text), asi que es seguro
            // para cualquier tipo de filterKey.
            $modelRel = $query
                ->whereRaw('UPPER("'.$filterKey.'"::text) = UPPER(?::text)', [$relationValue])
                ->first();
        }

        if ($modelRel) {
            $attr[$relationData['foreingKey']] = $modelRel->getKey();
        } else {
            $errorMessage = 'No existe "'.$relationValue.'"';
            $this->alerts[$relationName][] = $errorMessage;
        }
    }

    /**
     * Busca un modelo existente o prepara uno nuevo basado en los atributos.
     *
     * @param  array  $attr  Atributos del modelo
     * @return mixed Instancia del modelo encontrado o null
     *
     * @throws Exception Si no se puede definir el filterKey
     */
    private function findModel($attr)
    {
        $model = null;
        $filterKey = $this->class::getFilterKey();

        if (! $filterKey) {
            throw new Exception('$filterKey no definido en '.class_basename($this->class), 1);
        }

        $onlyUpdate = request()->get('only_update');
        if ($onlyUpdate === 1) {
            $model = $this->class::withTrashed()
                ->where($filterKey, $attr[$filterKey])
                ->get()->first();
        }

        return $model;
    }

    /**
     * Valida los datos del modelo según las reglas definidas.
     *
     * @param  array  $attr  Atributos a validar
     * @param  mixed  $model  Instancia del modelo para validación contextual
     *
     * @throws Exception Si la validación falla o el registro no existe en modo only_update
     */
    private function validateModelData($attr, $model)
    {
        $data = $this->getRequest();
        $id = isset($model) ? $model->getKey() : 0;

        if ($data['only_update'] == 0) {
            $rules = $this->getValidationRules($id, $data);
            $this->validator($attr, $rules, strtoupper(substr($this->class::CREATED_AT, 0, 5)));
        } elseif ($id == 0) {
            throw new Exception('El registro no fue encontrado.', 1);
        }
    }

    /**
     * Obtiene las reglas de validación según el tipo de modelo.
     *
     * @param  int  $id  ID del modelo
     * @param  array  $data  Datos de la solicitud
     * @return array Reglas de validación
     */
    private function getValidationRules($id, $data)
    {
        if (class_basename($this->class) == 'Ausentismo') {
            return $this->class::rules($data['FECHAFINAL'], $data['contrato'], $id, $data['DIAS']);
        }

        return $this->class::rules($id);
    }

    /**
     * Guarda o actualiza el modelo con los atributos proporcionados.
     *
     * @param  mixed  $model  Instancia del modelo (puede ser null)
     * @param  array  $attr  Atributos para guardar/actualizar
     * @return mixed Instancia del modelo guardado/actualizado
     */
    private function saveOrUpdateModel($model, $attr)
    {
        $data = $this->getRequest();
        $forceCreate = Arr::has($data, 'force_create') ? (bool) $data['force_create'] : false;

        if (isset($model) && ! $forceCreate) {
            if ($model->trashed()) {
                $model->restore();
            }
            $model->update($attr);
        } else {
            $model = new $this->class($attr);
            $model->save();
        }

        return $model;
    }

    /**
     * Procesa las relaciones HasMany y BelongsToMany del modelo.
     *
     * @param  array  $relations  Datos de las relaciones
     * @param  mixed  $model  Instancia del modelo
     * @return mixed Modelo con las relaciones procesadas
     */
    private function processHasManyRelations($relations, $model)
    {
        $relationships = $this->class::getRelationships();
        $relsHasMany = array_filter($relationships, function ($val) {
            return $val['type'] != 'BelongsTo';
        });

        foreach ($relations as $rel => $values) {
            if (array_key_exists($rel, $relsHasMany)) {
                $this->syncHasManyRelation($rel, $relsHasMany[$rel], $values, $model);
            }
        }

        return $model;
    }

    /**
     * Sincroniza una relación HasMany o BelongsToMany con los valores proporcionados.
     *
     * @param  string  $relationName  Nombre de la relación
     * @param  array  $relationData  Datos de la relación
     * @param  mixed  $values  Valores de la relación
     * @param  mixed  $model  Instancia del modelo principal
     */
    private function syncHasManyRelation($relationName, $relationData, $values, $model)
    {
        $arrayIds = [];
        $modelClass = get_model($relationData['model']);
        $modelRel = new $modelClass;

        if (isset($modelRel)) {
            $filterKey = $modelRel::getFilterKey();

            foreach (explode(',', $values) as $value) {
                $relatedModel = $modelRel->where($filterKey, $value)->first();
                if ($relatedModel) {
                    $arrayIds[] = $relatedModel->getKey();
                } else {
                    $this->alerts[] = 'No existe "'.$value.'" en '.str_upperspace(class_basename($relationData['model']));
                }
            }

            $model->$relationName()->sync($arrayIds, true);
        }
    }

    /**
     * Prepara el mensaje de éxito para la respuesta.
     *
     * @param  mixed  $model  Instancia del modelo
     * @param  array  $attr  Atributos del modelo
     * @return string Mensaje de éxito formateado
     */
    private function prepareSuccessMessage($model, $attr)
    {
        $filterKey = $this->class::getFilterKey();
        $modelName = str_upperspace(class_basename($this->class));
        $identifier = $attr[$filterKey] ?? '';

        return $modelName.' '.$identifier.' procesado correctamente.';
    }

    protected function validator(array $data, $rules, $prefix)
    {
        $validator = \Validator::make($data, $rules);

        if ($validator->fails()) {
            $validationErrors = $validator->errors()->toArray();

            // Combinar alerts con errores de validación
            $allErrors = array_merge_recursive($this->alerts, $validationErrors);

            $errorMessages = [];
            foreach ($allErrors as $field => $errors) {
                foreach ($errors as $error) {
                    // Para campos con prefijo, usar el nombre amigable
                    if (preg_match('/^[A-Z]{4}_/', $field)) {
                        $friendlyName = trans("validation.attributes.$field", [], 'es') ?? $field;
                        // Verificar si la traducción existe (no retorna el mismo key)
                        if ($friendlyName === "validation.attributes.$field") {
                            $friendlyName = $field;
                        }
                        $errorMessages[] = "<br> • $friendlyName: $error";
                    } else {
                        // Para relaciones, usar el nombre de la relación
                        $relationName = str_upperspace($field);
                        $errorMessages[] = "<br> • $relationName: $error";
                    }
                }
            }

            throw new Exception(implode("\n", $errorMessages));
        }

        return $validator;
    }

    /**
     * Obtiene la clase del modelo y verifica su existencia.
     *
     * @param  string  $model  Nombre del modelo
     * @param  int  $id  ID del modelo (opcional)
     * @return string Clase completa del modelo
     *
     * @throws Exception Si el modelo no está definido o no existe
     */
    private function getModel($model, $id = 0)
    {
        if (! isset($model)) {
            throw new Exception('Modelo no definido');
        }

        $model = get_model($model);
        if (! class_exists($model)) {
            throw new Exception('Modelo "'.basename($model).'" no existe');
        }

        return $model;
    }
}

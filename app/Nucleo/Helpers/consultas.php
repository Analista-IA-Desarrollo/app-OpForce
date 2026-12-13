<?php

/*
| Funciones globales · Consultas a la base de datos
| Se cargan siempre (composer.json → autoload.files). Antes estaban en app/Http/Helpers/helpers.php.
*/

use App\Providers\ModulosServiceProvider;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\Query\Expression;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

if (! function_exists('expression_concat')) {
    /**
     * Concatena varias columnas
     *
     * @param  array  $columns  Lista de columnas que se desean concatenar
     * @param  string  $alias  Alias para la nueva columna
     * @param  string  $table  Requerido cuando se presenta ambiguedad en las columnas
     * @param  string  $glue  Permite modificar el caracter que separa el texto de cada columna
     * @param  bool  $forceUpper  Convierte a mayusculas
     * @return array
     */
    function expression_concat(array $columns = [], $alias = null, $table = null, $glue = ' ', $forceUpper = true)
    {
        if (config('database.default') == 'pgsql') {
            foreach ($columns as $key => $column) {
                $columns[$key] = (isset($table) ? '"'.str_replace('"', '""', $table).'".' : '').'"'.str_replace('"', '""', $column).'"';
            }
            if (isset($alias)) {
                $alias = '"'.$alias.'"';
            }
        }
        $sqlIni = ($forceUpper ? 'UPPER' : '').'(CONCAT_WS(\''.$glue.'\',';
        $sqlEnd = isset($alias) ? ')) AS '.$alias : '))';
        $sqlColumns = null;
        foreach ($columns as $column) {
            $sqlColumns = ! isset($sqlColumns)
                ? $column
                : $sqlColumns.','.$column;
        }

        return DB::raw($sqlIni.$sqlColumns.$sqlEnd);
    }
}

if (! function_exists('expression2string')) {
    /**
     * Convierte una expresión en string
     *
     * @param  Expression  $query  Lista de columnas que se desean concatenar
     */
    function expression2string(Expression $query): string
    {
        return $query->getValue(DB::connection()->getQueryGrammar());
    }
}

if (! function_exists('expression_count')) {
    /**
     * Crea una expresión SQL para obtener cantidad de registros
     *
     * @param  string|Model  $class
     * @param  string  $column
     * @param  string  $primaryKey
     * @return array
     */
    function expression_count($table, $alias)
    {
        $query = DB::table($table)
            ->select(DB::raw('COUNT(*)'))
            ->toSql();

        if (isset($alias)) {
            $alias = 'COUNT_'.$table;
        }

        return DB::raw("({$query}) as \"".$alias.'"');
    }
}

if (! function_exists('model_to_array')) {
    /**
     * Crea un array con la llave primaria y una columna a partir de un Model.
     * Se utiliza para contruir <select> en los views.
     *
     * @param  string|Model  $class
     * @param  string  $column
     * @param  string  $primaryKey
     * @param  array  $whereArr
     * @return array
     */
    function model_to_array($class, $column = null, $primaryKey = null, $whereArr = [])
    {
        if (empty($class)) {
            return [];
        }

        if (! isset($column) && $class instanceof Collection && count($class)) {
            $keys = array_keys($class->first()->toArray());
            $primaryKey = $keys[0];
            $column = $keys[1];
        }

        if (is_array($primaryKey) and empty($whereArr)) {
            $whereArr = $primaryKey;
            $primaryKey = null;
        }

        if ($class instanceof Collection) {
            if ($class->isEmpty()) {
                return [];
            } else {
                // Si es un Modelo, no se aplican las clausulas where.
                $model = $class;
                $primaryKey = isset($primaryKey) ? $primaryKey : $model->first()->getKeyName();
            }
        } else {
            $class = class_exists($class) ? get_model($class) : get_model('App\\Models\\'.$class);
            // throw new Exception($class.' no es Collection ni Class');

            $primaryKey = isset($primaryKey) ? $primaryKey : (new $class)->getKeyName();
            $model = $class::orderBy($primaryKey)
                ->select([$primaryKey, $column]);

            // Inclusión de clausulas where
            foreach ($whereArr as $where) {
                $columnWhere = $where[0];
                if (isset($where[2])) {
                    $operatorWhere = $where[1];
                    $valueWhere = $where[2];
                } else {
                    $operatorWhere = '=';
                    $valueWhere = $where[1];
                }
                $model = $model->where($columnWhere, $operatorWhere, $valueWhere);
            }
        }

        // Si $column es una expresión, se adiciona alias a la columna (Compatibilidad para Postgress).
        if ($column instanceof Expression) {
            $column = str_replace(
                '"',
                '',
                Arr::last(
                    explode(') AS ', $column->getValue(DB::connection()->getQueryGrammar()))
                )
            );
        }

        // Si $column es un array, se agrega $primaryKey y se retornan todas las columnas del array.
        if (is_array($column)) {
            $column[] = $primaryKey;
            $model = $model->select($column)->get()->keyBy($primaryKey);
        }
        // Si $column es un string, sólo se retorna la columna solicitada.
        elseif (is_string($column)) {
            $model = $model->pluck($column, $primaryKey);
        }

        return $model->toArray();
    }
}

if (! function_exists('get_model')) {
    /** Valida que un modelo exista y retorna un string válido para utilizar.
     *
     * @return string
     */
    function get_model($name_model)
    {
        // $class = class_exists($class) ? $class : '\\App\\Models\\'.basename($class);
        // EcoGestion: los modelos viven en sus módulos (app/Modulos); se resuelven por nombre
        // corto o por su nombre anterior (App\Models\X) con el registro de clases reubicadas.
        $reubicado = ModulosServiceProvider::modelo($name_model);
        if ($reubicado) {
            return $reubicado;
        }

        return class_exists($name_model) ? $name_model : '\\App\\Models\\'.last(explode('\\', basename($name_model)));
    }
}

if (! function_exists('get_query')) {
    /**
     * Retorna string con sentencia sql y valores (Binding) de un Builder
     *
     * @param  Builder  $query
     * @return string
     */
    function get_query($query)
    {
        return vsprintf(str_replace(' ? ', "'%s'", $query->toSql()), $query->getBindings());
    }
}

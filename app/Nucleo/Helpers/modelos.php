<?php

/*
|--------------------------------------------------------------------------
| Funciones PHP Globales para Modelos (Helpers)
|--------------------------------------------------------------------------
|
| Variedad de funciones ligadas a los modelos de SGH.
|
|
|
*/

use App\Nucleo\Backend\Modelos\Empleador;

if (! function_exists('modelo')) {
    /**
     * info
     *
     *
     * @param  type  $obj
     */
    function modelo($modelo)
    {
        $class = get_model($modelo);

        return new $class;
    }
}

if (! function_exists('repositorio')) {
    /**
     * info
     *
     *
     * @param  type  $obj
     */
    function repositorio($modelo)
    {
        $repositori = $modelo.'Repository';
        $class = class_exists($repositori) ? $repositori : '\\App\\Repositories\\'.$repositori;

        return new $class;
    }
}

if (! function_exists('findAll')) {
    /**
     * info
     *
     *
     * @param  type  $obj
     */
    function findAll($modelo, $relacion = null)
    {
        $modelo = modelo($modelo);
        if (isset($relacion)) {
            return $modelo::with($relacion)->get();
        }

        return $modelo::all();
    }
}

if (! function_exists('findId')) {
    /**
     * info
     *
     *
     * @param  type  $obj
     */
    function findId($modelo, $id, $relacion = null)
    {
        // $modelo = modelo($modelo);
        if (isset($relacion)) {
            return modelo($modelo)->with($relacion)->find($id);
        }

        return modelo($modelo)->find($id);
    }
}

if (! function_exists('findBy')) {
    /**
     * info
     *
     *
     * @param  type  $obj
     */
    function findBy($modelo, $column, $value, $relacion = null)
    {
        if (isset($relacion)) {
            return modelo($modelo)->where($column, $value)->with($relacion)->get();
        }

        return modelo($modelo)->where($column, $value)->get();
    }
}

if (! function_exists('getEnumValues')) {
    /**
     * Funcion para obtener los posibles datos de una columna en la base de datos
     *
     *
     * @param  type  $obj
     */
    function getEnumValues($table, $column)
    {
        $type = DB::select(DB::raw("SHOW COLUMNS FROM $table WHERE Field = '{$column}'"))[0]->Type;
        preg_match('/^enum\((.*)\)$/', $type, $matches);
        $enum = [];
        foreach (explode(',', $matches[1]) as $value) {
            $v = trim($value, "'");
            $enum = array_add($enum, $v, $v);
        }

        return $enum;
    }
}

if (! function_exists('meses')) {
    /**
     * Funcion para retornar los meses del año
     */
    function meses()
    {
        return ['ENERO' => 'ENERO',
            'FEBRERO' => 'FEBRERO',
            'MARZO' => 'MARZO',
            'ABRIL' => 'ABRIL',
            'MAYO' => 'MAYO',
            'JUNIO' => 'JUNIO',
            'JULIO' => 'JULIO',
            'AGOSTO' => 'AGOSTO',
            'SEPTIEMBRE' => 'SEPTIEMBRE',
            'OCTUBRE' => 'OCTUBRE',
            'NOVIEMBRE' => 'NOVIEMBRE',
            'DICIEMBRE' => 'DICIEMBRE'];
    }
}

if (! function_exists('get_permisosempresas_user')) {
    /**
     * Devuelve los empleadores para los que tiene permiso el usuario
     *
     * @param  int  $id  id del usuario
     * @return un arreglo con el resultado
     */
    function get_permisosempresas_user($id)
    {
        $result = Auth::guard('web')->user()->empleadores()->where('USER_ID', $id)->get()->pluck('EMPL_ID');

        return $result;
    }
}

if (! function_exists('get_permisostemporales_user')) {
    /**
     * Devuelve las temporales para los que tiene permiso el usuario
     *
     * @param  int  $id  id del usuario
     * @return un arreglo con el resultado
     */
    function get_permisostemporales_user($id)
    {
        $result = Auth::guard('web')->user()->temporales()->where('USER_ID', $id)->get()->pluck('TEMP_ID');

        return $result;
    }
}

if (! function_exists('get_permisosgerencias_user')) {
    /**
     * Devuelve las gerencias para los que tiene permiso el usuario
     *
     * @param  int  $id  id del usuario
     * @return un arreglo con el resultado
     */
    function get_permisosgerencias_user($id)
    {
        $result = Auth::guard('web')->user()->gerencias()->where('USER_ID', $id)->get()->pluck('GERE_ID');

        return $result;
    }
}

if (! function_exists('get_permisoscargos_user')) {
    /**
     * Devuelve los cargos para los que tiene permiso el usuario
     *
     * @param  int  $id  id del usuario
     * @return un arreglo con el resultado
     */
    function get_permisoscargos_user($id)
    {
        $result = Auth::guard('web')->user()->cargos()->where('USER_ID', $id)->get()->pluck('CARG_ID');

        return $result;
    }
}

if (! function_exists('get_permisosgenerales')) {
    /**
     * Devuelve los permisos para visualizar datos dependiendo del Rol de empleado
     *
     * @param  int  $id  id del usuario
     * @param  class  $model  modelo del cual extrae los datos
     * @return un arreglo con el resultado
     */
    function get_permisosgenerales($query)
    {
        if (Auth::guard('web')->user()->hasRole(['admin'])) {
            // si es un administrador (permiso sobre todas las empresas)
            // $query = $query;
        } elseif (Auth::guard('web')->user()->hasRole(['gesthum'])) {
            // si es de gestión humana (permisos sobre toda el empleador)
            $empleadores = get_permisosempresas_user(Auth::guard('web')->user()->id);

            // dump($empleadores);
            return $query->whereIn('EMPLEADORES.EMPL_ID', $empleadores);
        } elseif (Auth::guard('web')->user()->hasRole(['sst'])) {
            // si es de gestión humana (permisos sobre toda el empleador)
            $empleadores = get_permisosempresas_user(Auth::guard('web')->user()->id);
            // dump($empleadores);
            $temporales = get_permisostemporales_user(Auth::guard('web')->user()->id);
            if (count($temporales) > 0) {
                $query = $query->whereIn('TEMPORALES.TEMP_ID', $temporales);
            }

            return $query->whereIn('EMPLEADORES.EMPL_ID', $empleadores);
        } elseif (Auth::guard('web')->user()->hasRole(['seleccion'])) {
            // si es de gestión humana (permisos sobre toda el empleador)
            $empleadores = get_permisosempresas_user(Auth::guard('web')->user()->id);
            // dump($empleadores);
            $temporales = get_permisostemporales_user(Auth::guard('web')->user()->id);
            if (count($temporales) > 0) {
                $query = $query->whereIn('TEMPORALES.TEMP_ID', $temporales);
            }

            return $query->whereIn('EMPLEADORES.EMPL_ID', $empleadores);
        } else {
            $empleadores = get_permisosempresas_user(Auth::guard('web')->user()->id);
            if (isset($empleadores)) {
                $query = $query->whereIn('EMPLEADORES.EMPL_ID', $empleadores);
            }

            if (Auth::guard('web')->user()->hasRole(['ejecutivo'])) {
                // si es un ejecutivo de cuenta (permisos sobre el empleador y la temporal)
                $temporales = get_permisostemporales_user(Auth::guard('web')->user()->id);
                if (isset($temporales)) {
                    $query = $query->whereIn('TEMPORALES.TEMP_ID', $temporales);
                }
            } else {
                // si no es administrador ni es de gestión humana (permisos sobre empleador, gerencia y cargo)
                $gerencias = get_permisosgerencias_user(Auth::guard('web')->user()->id);
                if (isset($gerencias)) {
                    $query = $query->whereIn('GERENCIAS.GERE_ID', $gerencias);
                }

                $cargos = get_permisoscargos_user(Auth::guard('web')->user()->id);
                if (isset($cargos)) {
                    $query = $query->whereIn('CARGOS.CARG_ID', $cargos);
                }
            }
        }

        return $query;
    }
}

if (! function_exists('get_logo_por_clave')) {
    /**
     * Verifica si existe un logo definido para el empleador y lo busca por nombre clave.
     *
     * @return string Path
     */
    function get_logo_por_clave($EMPL_NOMBRECLAVE)
    {
        $empleador = Empleador::where('EMPL_NOMBRECLAVE', $EMPL_NOMBRECLAVE)->first();

        return File::exists('assets/images/empleadores/'.$empleador->EMPL_ID.'/logo.png')
            ? asset('assets/images/empleadores/'.$empleador->EMPL_ID.'/logo.png')
            : asset('assets/images/logo-default.png');
    }
}

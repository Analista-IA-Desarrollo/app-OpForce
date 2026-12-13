<?php

/*
| Funciones globales · Parámetros generales y logos
| Se cargan siempre (composer.json → autoload.files). Antes estaban en app/Http/Helpers/helpers.php.
*/

use App\Models\ParametroGeneral;

if (! function_exists('get_logo')) {
    /**
     * Verifica si existe un logo definido por el usuario. Retorna la ruta del logo corporativo.
     *
     * @return string Path
     */
    function get_logo()
    {
        return File::exists('assets/images/logo-user.png')
            ? asset('assets/images/logo-user.png')
            : asset('assets/images/logo-default.png');
    }
}

if (! function_exists('get_logo_background')) {
    /**
     * Verifica si existe un logo definido por el usuario. Retorna la ruta del logo corporativo.
     *
     * @return string Path
     */
    function get_logo_background()
    {
        return File::exists('assets/images/logo-background.png')
            ? asset('assets/images/logo-background.png')
            : null;
    }
}

if (! function_exists('getGlobalParameter')) {
    /**
     * Retorna un parámetro general desde la base de datos.
     *
     * @return string
     */
    function getGlobalParameter($description, $valueDefault = null)
    {
        $cacheKey = 'gparam_'.$description;

        return cache()->rememberForever($cacheKey, function () use ($description, $valueDefault) {
            $parameter = ParametroGeneral::where('PAGE_DESCRIPCION', $description)->first();

            return $parameter ? $parameter->PAGE_VALOR : $valueDefault;
        });
    }
}

if (! function_exists('getGlobalParameterToArray')) {
    /**
     * Retorna el parametro general como un array
     *
     * @param  string  $globalparameter:  nombre del parametro general
     * @param  string  $defaultvalues:  valores por defecto separados por coma
     * @return string array
     *                KevinR
     */
    function getGlobalParameterToArray($globalparameter, $defaultvalues = null, $delimiter = ',')
    {
        return explode($delimiter, getGlobalParameter($globalparameter, $defaultvalues));
    }
}

if (! function_exists('getGlobalParameterToArrayCombine')) {
    /**
     * Retorna un arreglo combinado en donde los indices son los mismos que los valores
     *
     * @param  string  $globalparameter:  nombre del parametro general
     * @param  string  $defaultvalues:  valores por defecto separados por coma
     * @return string array
     *                KevinR
     */
    function getGlobalParameterToArrayCombine($globalparameter, $defaultvalues)
    {
        // Se trae el parametro general en modo de arreglo con los indices iguales que los valores
        $elements = getGlobalParameterToArray($globalparameter, $defaultvalues);
        $arrElements = array_combine($elements, $elements);

        return $arrElements;
    }
}

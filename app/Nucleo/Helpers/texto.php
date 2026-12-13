<?php

/*
| Funciones globales · Texto y números
| Se cargan siempre (composer.json → autoload.files). Antes estaban en app/Http/Helpers/helpers.php.
*/

use App\Nucleo\Medidas;

if (! function_exists('array_implode')) {
    /**
     * Implode an array with the key and value pair giving
     * a glue, a separator between pairs and the array
     * to implode.
     *
     * @param  string  $glue  The glue between key and value
     * @param  string  $separator  Separator between pairs
     * @param  array  $array  The array to implode
     * @return string The imploded array
     */
    function array_implode($glue, $separator, $array)
    {
        if (! is_array($array)) {
            return $array;
        }
        $string = [];
        foreach ($array as $key => $val) {
            if (is_array($val)) {
                $val = implode(',', $val);
            }
            $string[] = "{$key}{$glue}{$val}";
        }

        return implode($separator, $string);
    }
}

if (! function_exists('str_upperspace')) {
    /**
     * Convierte un string sin espacios, en donde cada palabra inicia con mayúscula.
     * Ej: class_basename($modelo) //return "NombreClase"
     *     str_upperspace(class_basename($modelo)) //return "Nombre Clase"
     *
     * @param  string  $str  String sin espacios tipo NombrePropio.
     * @return string $str_space
     */
    function str_upperspace($str)
    {
        $pattern = '/([A-Z])/';
        $replacement = ' ${1}';
        $str_space = ltrim(preg_replace($pattern, $replacement, $str));

        return $str_space;
    }
}

if (! function_exists('number_to_letter')) {
    /**
     * Convierte un número a formato basado en reglas de números escritos con palabras
     * !! NumberFormatter requiere habilitar extensión php_intl.dll en php.ini
     *
     * @param  int  $num
     * @return string
     */
    function number_to_letter($num, $lang = 'es')
    {
        if (class_exists('NumberFormatter')) {
            $numFormat = new NumberFormatter($lang, NumberFormatter::SPELLOUT);
        } else {
            throw new Exception('NumberFormatter requiere habilitar extensión php_intl en php.ini');
        }

        return $numFormat->format($num);
    }
}

if (! function_exists('number_to_ordinal')) {
    /**
     * Retorna un texto con los números ordinales
     *
     * @return string
     */
    function number_to_ordinal($num)
    {
        $ordinal = [
            1 => 'first',
            2 => 'second',
            3 => 'third',
            4 => 'fourth',
        ];

        return $ordinal[$num];
    }
}

if (! function_exists('buildArraySelect')) {
    /**
     * Retorna el parametro general como un array
     *
     * @param  string  $globalparameter:  nombre del parametro general
     * @param  string  $defaultvalues:  valores por defecto separados por coma
     * @return string array
     *                KevinR
     */
    function buildArraySelect($array)
    {
        return array_combine(array_values($array), array_values($array));
    }
}

if (! function_exists('makeTextToArrayCombine')) {
    /**
     * Retorna un arreglo combinado en donde los indices son los mismos que los valores
     *
     * @param  string  $text:  texto separado por un delimitador
     * @param  string  $delimiter:  delimitador del texto
     * @return string array
     *                KevinR
     */
    function makeTextToArrayCombine($text, $delimiter)
    {
        // Se trae el parametro general en modo de arreglo con los indices iguales que los valores
        $elements = explode($delimiter, $text);
        $arrElements = array_combine($elements, $elements);

        return $arrElements;
    }
}

if (! function_exists('replace_char_special')) {
    /**
     * @param  string|array  $str  Texto en el cual se reemplazarán los caracteres
     * @return string|array
     */
    function replace_char_special($str = null)
    {
        $charEspecial = [
            'Á' => '\u00c3\u0081',
            'É' => '\u00c3\u0089',
            'Í' => '\u00c3\u008d',
            'Ó' => '\u00c3\u0093',
            'Ú' => '\u00c3\u009a',
            'Ñ' => '\u00c3\u0091',
        ];

        return str_replace(
            $charEspecial,
            array_keys($charEspecial),
            $str
        );
    }
}

if (! function_exists('format_number')) {
    /**
     * @param  float  $num  Número para formatear
     * @return string
     */
    function format_number($num, $decimales = 0)
    {
        return number_format($num, $decimales, ',', '.');
    }
}

if (! function_exists('number_abbreviate')) {
    /**
     *  Abrevia un numero
     *
     * @return string
     */
    function number_abbreviate($num)
    {
        if ($num >= 0 && $num < 1000) {
            $format = floor($num);
            $suffix = '';
        } elseif ($num >= 1000 && $num < 1000000) {
            $format = floor($num / 1000);
            $suffix = 'K+';
        } elseif ($num >= 1000000 && $num < 1000000000) {
            $format = floor($num / 1000000);
            $suffix = 'M+';
        } elseif ($num >= 1000000000 && $num < 1000000000000) {
            $format = floor($num / 1000000000);
            $suffix = 'B+';
        } elseif ($num >= 1000000000000) {
            $format = floor($num / 1000000000000);
            $suffix = 'T+';
        }

        return ! empty($format.$suffix) ? $format.$suffix : 0;
    }
}

if (! function_exists('numero')) {
    /**
     * Número con puntos de mil (formato colombiano): numero(1250000.5) → "1.250.000,5".
     * Sin $decimales usa hasta 2 y quita los ceros sobrantes.
     */
    function numero($valor, ?int $decimales = null): string
    {
        return Medidas::numero($valor, $decimales);
    }
}

if (! function_exists('medida')) {
    /**
     * Número con la unidad del campo según config/medidas.php:
     * medida(2500, 'LOTE_PESO_REAL_KG') → "2.500 kg"; medida(1250000, 'TANQ_VALOR') → "$ 1.250.000".
     */
    function medida($valor, ?string $columna, ?int $decimales = null): string
    {
        return Medidas::medida($valor, $columna, $decimales);
    }
}

if (! function_exists('celda_segura')) {
    /**
     * Auditoría 2026-12: evita la inyección de fórmulas en CSV/Excel.
     * Si un texto empieza por = + - @ tab o CR, se le antepone ' para que la hoja lo trate como texto.
     * No toca números, textos numéricos (p. ej. "-5"), fechas ni valores de un solo carácter.
     */
    function celda_segura($v)
    {
        if (! is_string($v) || strlen($v) < 2 || is_numeric($v)) {
            return $v;
        }

        return in_array($v[0], ['=', '+', '-', '@', "\t", "\r"], true) ? "'".$v : $v;
    }
}

<?php

/*
| Funciones globales · Colores para gráficos
| Se cargan siempre (composer.json → autoload.files). Antes estaban en app/Http/Helpers/helpers.php.
*/

use Illuminate\Support\Arr;

if (! function_exists('getColor')) {
    /**
     *  Retorna un código de color válido para javascript.
     *
     * @param  string  $index
     * @return string
     */
    function getColor($index = null)
    {
        $colorsRGB = [
            'rosybrown' => 'rgba(247, 202, 201, 1)', // Rosa pastel suave
            'mintcream' => 'rgba(178, 219, 191, 1)', // Verde menta pastel
            'peachpuff' => 'rgba(255, 211, 181, 1)', // Melocotón pastel suave
            'palegreen' => 'rgba(197, 225, 165, 1)', // Verde pastel claro
            'thistle' => 'rgba(224, 187, 228, 1)', // Lila pastel suave
            'mistyrose' => 'rgba(255, 223, 211, 1)', // Melocotón pastel claro
            'paleturquoise' => 'rgba(181, 234, 215, 1)', // Verde agua pastel suave
            // 'pink' =>          'rgba(243, 224, 220, 1)', //Rosa pastel claro
            'lavenderblush' => 'rgba(215, 189, 226, 1)', // Lila pastel claro
            // 'lightpink' =>     'rgba(249, 213, 229, 1)', //Rosa pastel suave
            'beige' => 'rgba(230, 213, 184, 1)', // Beige pastel
            'lavender' => 'rgba(199, 206, 234, 1)', // Azul lavanda pastel
            'thistle' => 'rgba(217, 201, 232, 1)', // Lila pastel suave
            'skyblue' => 'rgba(178, 223, 238, 1)', // Azul cielo pastel
            'peachpuff' => 'rgba(255, 235, 205, 1)', // Durazno pastel
            'honeydew' => 'rgba(224, 238, 224, 1)', // Verde menta pastel suave
            'palegoldenrod' => 'rgba(240, 230, 140, 1)', // Amarillo pastel suave
            'goldenrod' => 'rgba(218, 165, 32, 1)',  // Oro pastel
            'burlywood' => 'rgba(238, 213, 183, 1)', // Marrón pastel suave
            'lightskyblue' => 'rgba(191, 239, 255, 1)', // Celeste pastel suave
            'olive' => 'rgba(107, 142, 35, 1)',  // Verde oliva
            'royalblue' => 'rgba(65, 105, 225, 1)',  // Azul real
            'darkviolet' => 'rgba(153, 50, 204, 1)',  // Violeta oscuro
            'deeppink' => 'rgba(255, 20, 147, 1)',  // Rosa intenso
            'teal' => 'rgba(0, 128, 128, 1)',   // Azul verdoso oscuro
            'coral' => 'rgba(255, 127, 80, 1)',  // Naranja coralino
            'turquoise' => 'rgba(0, 206, 209, 1)',   // Turquesa claro
            'lightsalmon' => 'rgba(255, 160, 122, 1)', // Salmón claro
            'tan' => 'rgba(210, 180, 140, 1)', // Marrón claro
            'darkorchid' => 'rgba(186, 85, 211, 1)',  // Orquídea oscuro
        ];

        if (is_int($index)) {
            $colorsKeys = array_keys($colorsRGB);
            if (array_key_exists($index, $colorsKeys)) {
                $index = $colorsKeys[$index];
            }
        }

        if (isset($index) && array_key_exists($index, $colorsRGB)) {
            return $colorsRGB[$index];
        }

        return randomColor();
    }
}

if (! function_exists('randomColor')) {
    /**
     *  Genera un código de color aleatorio válido para javascript.
     *
     * @return string
     */
    function randomColor()
    {
        return 'rgba('.rand(0, 255).','.rand(0, 255).','.rand(0, 255).',0.8)';
    }
}

if (! function_exists('interpolateColor')) {
    /**
     * Interpolar entre un conjunto de colores.
     *
     * @param  array  $colors  Un array de colores en formato 'rgb(r, g, b)' o hexadecimal
     * @param  int  $step  El paso actual (índice) para determinar el color
     * @param  int  $totalSteps  El número total de pasos para la interpolación
     * @return string El color interpolado en formato 'rgb(r, g, b)'
     */
    function interpolateColor($colors, $step, $totalSteps)
    {
        $countColors = count($colors);

        if ($countColors < 2) {
            throw new InvalidArgumentException('Se necesitan al menos dos colores para la interpolación.');
        }

        // Convertir todos los colores a arrays de componentes RGB
        $rgbColors = array_map(function ($color) {
            return parseRGB($color);
        }, $colors);

        if ($countColors == 2 || $totalSteps < 8) {
            $percentage = $step / $totalSteps;

            return interpolateColorBetween(Arr::first($rgbColors), Arr::last($rgbColors), $percentage);
        } elseif ($countColors == 3) {
            $midPoint = $totalSteps / 2;

            // Fase 1: Interpolar entre el color inicial y el color intermedio
            if ($step <= $midPoint) {
                $percentage = $step / $midPoint;
                $color1 = $rgbColors[0];
                $color2 = $rgbColors[1];
            }
            // Fase 2: Interpolar entre el color intermedio y el color final
            else {
                $percentage = ($step - $midPoint) / $midPoint;
                $color1 = $rgbColors[1];
                $color2 = $rgbColors[2];
            }

            return interpolateColorBetween($color1, $color2, $percentage);
        }
    }
}

if (! function_exists('interpolateColorBetween')) {
    /**
     * Interpolar entre dos colores en formato RGB.
     *
     * @param  array  $color1  Array con valores RGB del color inicial
     * @param  array  $color2  Array con valores RGB del color final
     * @param  float  $percentage  Porcentaje de interpolación entre 0 y 1
     * @return string El color interpolado en formato 'rgb(r, g, b)'
     */
    function interpolateColorBetween($color1, $color2, $percentage)
    {
        // Calcular los componentes RGB interpolados
        $r = round($color1[0] + ($color2[0] - $color1[0]) * $percentage);
        $g = round($color1[1] + ($color2[1] - $color1[1]) * $percentage);
        $b = round($color1[2] + ($color2[2] - $color1[2]) * $percentage);

        // Retornar el color en formato 'rgb(r, g, b)'
        return "rgb($r, $g, $b)";

    }
}

if (! function_exists('parseRGB')) {
    /**
     * Convertir un string de color en formato 'rgb(r, g, b)' a un array de componentes RGB.
     *
     * @param  string  $color  El color en formato 'rgb(r, g, b)'
     * @return array El array con los valores [r, g, b]
     */
    function parseRGB($color)
    {
        preg_match_all('/\d+/', $color, $matches);
        if (count($matches[0]) !== 3) {
            throw new InvalidArgumentException("El color '$color' no es válido en formato 'rgb(r, g, b)'.");
        }

        return array_map('intval', $matches[0]);
    }
}

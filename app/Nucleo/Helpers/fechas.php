<?php

/*
| Funciones globales · Fechas, períodos y festivos de Colombia
| Se cargan siempre (composer.json → autoload.files). Antes estaban en app/Http/Helpers/helpers.php.
*/

use Carbon\Carbon;

if (! function_exists('datetime')) {
    /**
     * Convierte un Date a String formateado
     *
     * @param  string|Date  $date  Fecha a convertir.
     * @return string Fecha formateada
     */
    function datetime($date, $showTime = false)
    {
        $format = $showTime ? 'd/m/Y h:i A' : 'd/m/Y';

        return isset($date) ? $date->format($format) : '';
    }
}

if (! function_exists('convert_to_date')) {
    /**
     * Convierte una cadena de texto a una fecha
     *
     * @param  string  $fecha_string  fecha en formato de texto
     * @return Carbon
     */
    function convert_to_date($fecha_string)
    {
        $date = new Carbon($fecha_string);

        return $date;
    }
}

if (! function_exists('validaFecha')) {
    /**
     * Convierte una cadena de texto a una fecha
     *
     * @param  string  $fecha_string  Mensaje a presentar.
     * @return a date
     */
    function validaFecha($fechaI, $fechaF)
    {
        $dtI = Carbon::parse($fechaI);
        $dtF = Carbon::parse($fechaF);
        $cant = 'true';
        if ($dtI > $dtF) {
            $cant = 'false';
        }

        return $cant;
    }
}

if (! function_exists('fechaActual')) {
    /**
     * Retorna la fecha actual
     *
     * @return string
     */
    function fechaActual()
    {
        $date = Carbon::now();

        return $date->toDateString();
    }
}

if (! function_exists('getFechaHabilAdicionada')) {
    /**
     * Retorna una fecha calculada con base en una fecha inicial y un número de días. Esta fecha se encuentra excluida de días habiles y sin contar los días festivos
     *
     * @return string
     */
    function getFechaHabilAdicionada($fecha, $dias)
    {
        // Se trae el parametro general que contiene todos los festivos
        $parameter = getGlobalParameter('DIAS_FESTIVOS', null);
        // Se crea un arreglo con los festivos que trae el parametro anterior
        $festivos = explode(',', $parameter);
        // Se Parsea la fecha que viene como parametro a Carbon
        $fechafinal = Carbon::parse($fecha);
        // Se le suman los días que vienen como parametro
        $fechafinal->addWeekdays($dias);
        // Se valida que festivos sea diferente de nulo
        if (isset($festivos)) {
            // Se recorren todos los festivos
            for ($i = 1; $i <= $dias; $i++) {
                // Se revisa si alguna de las fechas es un Festivo
                if (in_array(Carbon::parse($fecha)->addWeekdays($i)->toDateString(), $festivos)) {
                    $fechafinal->addDay();
                }
            }
        } else {
            $fechafinal = null;
        }

        return $fechafinal;
    }
}

if (! function_exists('format_date')) {
    /**
     * @param  string|array  $str  Texto en el cual se reemplazarán los caracteres
     * @return string|array
     */
    function format_date($strDate = null, $format = null)
    {
        if (! isset($strDate)) {
            return '(no definido)';
        }
        $format = $format ?? Config::get('view.formatDateTime');
        if ($format == 'long') {
            // return $strDate instanceof Carbon ? $strDate->formatLocalized('%A %d de %B de %Y')
            return $strDate->day.' de '.strtolower(trans('dates.'.ucfirst($strDate->format('F')))).' de '.$strDate->year;
        } else {
            return date_format(new DateTime($strDate), $format);
        }
    }
}

if (! function_exists('get_current_period')) {
    /**
     *  Retorna el periodo actual en formato "AAAA - SS",
     *  donde SS es 01 para primer semestre y 02 para segundo semestre.
     *
     * @return string
     */
    function get_current_period()
    {
        return Carbon::now()->year.' - '.(Carbon::now()->month < 7 ? '01' : '02');
    }
}

if (! function_exists('get_month_str')) {
    /**
     * Retorna el nombre corto del mes en español (formato de 3 letras) dado su número en formato string.
     *
     * @param  string  $numMonth  Número del mes (por ejemplo, '01' para enero)
     * @return string Nombre corto del mes en español
     */
    function get_month_str($numMonth)
    {
        $months = [
            '01' => 'ENE', '02' => 'FEB', '03' => 'MAR',
            '04' => 'ABR', '05' => 'MAY', '06' => 'JUN',
            '07' => 'JUL', '08' => 'AGO', '09' => 'SEP',
            '10' => 'OCT', '11' => 'NOV', '12' => 'DIC',
        ];

        return $months[$numMonth] ?? 'ERR';
    }
}

if (! function_exists('get_tipo_dia_fecha')) {
    /**
     *  Retorna el parametro general que contiene los festivos que existen en el sistema. PAGE_DESCRIPCION = DIAS_FESTIVOS
     *
     * @param  string  $fecha
     * @param  string  $festivos
     * @return string
     */
    function get_tipo_dia_fecha($fecha, $festivos = null)
    {
        if (! isset($festivos)) {
            $festivos = explode(',', getGlobalParameter('DIAS_FESTIVOS', '0'));
        }

        // Expresion regular para validar que la fecha cumpla con la estructura YYYY-MM-DD
        $fechaaux = (preg_match('/^[0-9]{4}-(0[1-9]|1[0-2])-(0[1-9]|[1-2][0-9]|3[0-1])$/', $fecha)) ? Carbon::parse($fecha) : Carbon::parse('1900-01-01');

        if (in_array($fechaaux->toDateString(), $festivos)) {
            $tipodia = 'FESTIVO';
        } else {
            if ($fechaaux->dayOfWeek >= 1 && $fechaaux->dayOfWeek <= 6) {
                $tipodia = 'ORDINARIO';
            }
            if ($fechaaux->dayOfWeek == 0) {
                $tipodia = 'DOMINGO';
            }
            if ($fechaaux->toDateString() == '1900-01-01') {
                $tipodia = 'NO APLICA';
            }
        }

        return $tipodia;
    }
}

if (! function_exists('getFestivosColombia')) {
    /**
     *  Genera un listado de los festivos de Colombia
     */
    function getFestivosColombia($year): array
    {
        $holidays = [
            "$year-01-01" => 'Año Nuevo',
            "$year-05-01" => 'Día del Trabajo',
            "$year-07-20" => 'Día de la Independencia',
            "$year-08-07" => 'Batalla de Boyacá',
            "$year-12-08" => 'Inmaculada Concepción',
            "$year-12-25" => 'Navidad',
        ];

        // Festivos movibles según la Ley Emiliani
        $movable = [
            "$year-01-06" => 'Día de los Reyes Magos',
            "$year-03-19" => 'Día de San José',
            "$year-06-29" => 'San Pedro y San Pablo',
            "$year-08-15" => 'Asunción de la Virgen',
            "$year-10-12" => 'Día de la Raza',
            "$year-11-01" => 'Todos los Santos',
            "$year-11-11" => 'Independencia de Cartagena',
        ];

        foreach ($movable as $date => $name) {
            $dateTime = Carbon::parse($date);
            if (! $dateTime->isMonday()) { // Si no es lunes, moverlo al siguiente lunes
                $dateTime->next(Carbon::MONDAY);
            }
            $holidays[$dateTime->format('Y-m-d')] = $name;
        }

        // Cálculo de festivos según Semana Santa
        $easter = easter_date_f($year);
        $holidays[$easter->copy()->subDays(3)->format('Y-m-d')] = 'Jueves Santo';
        $holidays[$easter->copy()->subDays(2)->format('Y-m-d')] = 'Viernes Santo';
        $holidays[$easter->copy()->addDays(43)->next(Carbon::MONDAY)->format('Y-m-d')] = 'Ascensión del Señor';
        $holidays[$easter->copy()->addDays(60)->next(Carbon::MONDAY)->format('Y-m-d')] = 'Corpus Christi';
        $holidays[$easter->copy()->addDays(68)->next(Carbon::MONDAY)->format('Y-m-d')] = 'Sagrado Corazón de Jesús';

        // Ordenar por fecha (clave del array)
        ksort($holidays);

        return $holidays;
    }
}

if (! function_exists('easter_date_f')) {
    /**
     * Calcula la fecha del Domingo de Pascua para cualquier año
     *
     * @param  int|null  $year  El año (si es null, usa el año actual)
     * @return Carbon Instancia de Carbon con la fecha de Pascua
     */
    function easter_date_f($year = null): Carbon
    {
        $year = $year ?? Carbon::now()->year;

        // Algoritmo de Butcher para cálculo universal de Pascua
        $a = $year % 19;
        $b = intdiv($year, 100);
        $c = $year % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);

        $month = intdiv($h + $l - 7 * $m + 114, 31);
        $day = ($h + $l - 7 * $m + 114) % 31 + 1;

        return Carbon::create($year, $month, $day, 0, 0, 0);
    }
}

if (! function_exists('esFestivoColombia')) {
    /**
     *  Verifica si una fecha corresponde a un día festivo.
     */
    function esFestivoColombia($fecha): bool
    {
        $fecha = Carbon::parse($fecha);
        $year = $fecha->year;

        // Obtener los festivos desde caché o generarlos
        $festivos = Cache::rememberForever("festivos_{$year}", function () use ($year) {
            return getFestivosColombia($year);
        });

        return array_key_exists($fecha->format('Y-m-d'), $festivos);
    }
}

if (! function_exists('getTypeDay')) {
    /**
     * Retorna el tipo de jornada para el día recibido.
     * O: Ordinal, D: Dominical, F: Festivo, DF: Dominical Festivo.
     *
     * @param  string|Carbon  $fecha
     * @return string Jornada
     */
    function getTypeDay($fecha): string
    {
        $fecha = Carbon::parse($fecha);
        $isHoliday = esFestivoColombia($fecha);

        return match (true) {
            $fecha->dayOfWeek === Carbon::SUNDAY && $isHoliday => 'DF',
            $fecha->dayOfWeek === Carbon::SUNDAY => 'D',
            $isHoliday => 'F',
            default => 'O',
        };
    }
}

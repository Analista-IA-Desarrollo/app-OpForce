<?php

/*
| Funciones globales · Varios (NIT, ubicación, estadística)
| Se cargan siempre (composer.json → autoload.files). Antes estaban en app/Http/Helpers/helpers.php.
*/

if (! function_exists('getDV')) {
    /**
     *  Genera el dígito de verificación de un NIT (Número de Identificación Tributaria) según la reglamentación colombiana.
     *
     * @return string
     */
    function getDV($nit)
    {
        if (! is_numeric($nit)) {
            return false;
        }

        $arr = [1 => 3, 4 => 17, 7 => 29, 10 => 43, 13 => 59, 2 => 7, 5 => 19, 8 => 37, 11 => 47, 14 => 67, 3 => 13, 6 => 23, 9 => 41, 12 => 53, 15 => 71];
        $x = 0;
        $y = 0;
        $z = strlen($nit);
        $dv = '';

        for ($i = 0; $i < $z; $i++) {
            $y = substr($nit, $i, 1);
            $x += ($y * $arr[$z - $i]);
        }

        $y = $x % 11;
        $dv = $y > 1 ? 11 - $y : $y;

        return $dv;
    }
}

if (! function_exists('getLocationRequest')) {
    /**
     *  Obtener datos geográficos de la IP que realiza la petición.
     *
     * @return array
     */
    function getLocationRequest()
    {
        $ip = request()->ip();

        // Verifica si la IP es local
        if ($ip === '127.0.0.1' || $ip === '::1') {
            $locationData = [
                'status' => 'success',
                'country' => 'Local',
                'regionName' => 'Development',
                'city' => 'Localhost',
                'query' => $ip,
            ];
        } else {
            try {
                // Haz la solicitud a ip-api.com para direcciones IP válidas
                $location = file_get_contents('http://ip-api.com/json/'.$ip);
                $locationData = json_decode($location, true);

                // Verifica si el servicio respondió correctamente
                if (! isset($locationData['status']) || $locationData['status'] !== 'success') {
                    throw new Exception('Invalid response from IP API.');
                }
            } catch (Exception $e) {
                // Maneja errores devolviendo datos vacíos
                $locationData = [
                    'status' => 'fail',
                    'country' => '',
                    'regionName' => '',
                    'city' => '',
                    'query' => $ip,
                ];
            }
        }

        return $locationData;
    }
}

if (! function_exists('randomNormal')) {
    /**
     *  Genera un número aleatorio con desviación.
     *
     * @return float
     */
    function randomNormal($mean = 60, $stdDev = 10)
    {
        $u = mt_rand() / mt_getrandmax();
        $v = mt_rand() / mt_getrandmax();

        $z = sqrt(-2.0 * log($u)) * cos(2.0 * pi() * $v);

        return round($mean + $stdDev * $z);
    }
}

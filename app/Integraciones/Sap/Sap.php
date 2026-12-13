<?php

namespace App\Integraciones\Sap;

use App\Integraciones\Sap\Conectores\ApiHttp;
use App\Integraciones\Sap\Conectores\ServiceLayer;
use App\Integraciones\Sap\Conectores\Simulado;

/** Fábrica del conector según SAP_DRIVER. */
class Sap
{
    public static function conector(?string $driver = null): ConectorSap
    {
        return match ($driver ?? config('sap.driver')) {
            'service_layer' => new ServiceLayer,
            'http' => new ApiHttp,
            default => new Simulado,
        };
    }

    public static function simulado(): bool
    {
        return ! in_array(config('sap.driver'), ['service_layer', 'http'], true);
    }

    /** Base de datos de SAP para una empresa de EcoGestion (null = la de por defecto). */
    public static function baseDatos(?int $emplId): ?string
    {
        $mapa = config('sap.service_layer.empresas', []);

        return $emplId && ! empty($mapa[$emplId]) ? $mapa[$emplId] : null;
    }
}

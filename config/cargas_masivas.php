<?php

use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\EquiposTiImportador;
use App\Modulos\Mantenimiento\Backend\Servicios\EquiposImportador;
use App\Modulos\Personal\Backend\Servicios\PersonasImportador;

/*
| Cargas masivas por Excel (Sistema › Cargas masivas · /sistema/cargas-masivas).
| Cada entrada es una clase que extiende App\Nucleo\Backend\Contratos\ImportadorExcel.
| Para agregar una carga nueva: crear la clase en su módulo y anotarla aquí con una clave corta
| (es la URL de su plantilla). En una pantalla se pone el botón con:
|   @include('nucleo::carga-masiva.boton', ['tipo' => 'tic-equipos'])
*/

return [
    'importadores' => [
        'tic-equipos' => EquiposTiImportador::class,
        'personas' => PersonasImportador::class,
        'mantenimiento-equipos' => EquiposImportador::class,
    ],

    // Filas que se muestran en la revisión (las demás se cuentan igual).
    'vista_previa' => 300,
];

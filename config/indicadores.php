<?php

/*
| Analítica · Cuadro de mando (app/Modulos/Indicadores).
|
| reporte.correos: a quién se envía el reporte periódico en Excel (indicadores:reporte). Varios separados por coma.
| Vacío = el reporte solo se guarda en storage/app/reportes/indicadores/ y se descarga desde el Cuadro de mando.
*/

return [
    'reporte' => [
        'correos' => env('INDICADORES_REPORTE_CORREOS', ''),
    ],
];

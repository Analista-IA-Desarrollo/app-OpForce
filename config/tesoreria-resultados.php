<?php

/*
| Tesorería · Resultados por compañía (antes «Dashboard Anfibia» de Apps Script).
| Por compañía (como se escribe en la carga del auxiliar, en MAYÚSCULAS): centros de costo a mostrar
| (valores de «Nombre CLIENTE», en orden) y el cliente principal (el que factura).
| Si una compañía no está aquí, se arman solos: primero los clientes que facturan y luego los de soporte.
*/
return [
    'max_segmentos' => 6,

    'ANFIBIA' => [
        'segmentos' => ['CELSIA DE COLOMBIA SA E.S.P', 'ADMINISTRATIVO', 'OPERACIÓN'],
        'principal' => 'CELSIA DE COLOMBIA SA E.S.P',
    ],
];

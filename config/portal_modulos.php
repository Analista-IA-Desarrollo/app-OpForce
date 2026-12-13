<?php

/*
|--------------------------------------------------------------------------
| EcoGestion · Módulos que se pueden agregar al portal de un cliente
|--------------------------------------------------------------------------
| El administrador decide en «Clientes → (portal) → Configurar portal» qué módulos ve
| cada cliente y a qué registro(s) de CLIENTES corresponde su portal. Todo lo que muestran
| los módulos se filtra por esos clientes: un cliente nunca ve datos de otro.
|
| Para agregar un módulo nuevo: una entrada aquí, su vista parcial en
| resources/views/modulos/clientes/portal/modulos/<clave>.blade.php y sus datos en
| App\Modulos\Clientes\Portal\Controllers\PortalModulosController::datos().
*/

return [
    'prefacturas' => [
        'label' => 'Prefacturas',
        'icon' => 'fas fa-file-invoice',
        'grupo' => 'Facturación',
        'description' => 'Prefacturas del cliente con su periodo, valor y estado, y su PDF y Excel de detalle.',
    ],
    'facturas' => [
        'label' => 'Facturas',
        'icon' => 'fas fa-file-invoice-dollar',
        'grupo' => 'Facturación',
        'description' => 'Prefacturas aprobadas que ya tienen número de factura electrónica (DIAN).',
    ],
    'contratos' => [
        'label' => 'Contratos',
        'icon' => 'fas fa-file-contract',
        'grupo' => 'Comercial',
        'description' => 'Contratos del cliente, su vigencia y a quién se le notifica.',
    ],
    'tarifas' => [
        'label' => 'Tarifas pactadas',
        'icon' => 'fas fa-tags',
        'grupo' => 'Comercial',
        'description' => 'Valor de venta por servicio, zona, recurso y unidad de medida.',
    ],
];

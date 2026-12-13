<?php

/*
|--------------------------------------------------------------------------
| EcoGestion · Portales de clientes
|--------------------------------------------------------------------------
| Cada cliente tiene su portal en clientes/{clave}: reúne en un solo lugar
| las áreas de la operación que se le prestan, sus aplicaciones externas y
| sus indicadores. La clave debe existir también como área en config/areas.php
| (dominio "clientes"), que define el nombre, el color y quién lo ve.
*/

return [

    'indega' => [
        'sigla' => 'IN',
        'nombre' => 'INDEGA · Coca-Cola FEMSA',
        'chips' => ['Cargue y descargue', 'Rutas', 'Armado', 'Marbetes'],
        // Áreas de EcoGestion que forman parte de la operación del cliente
        'areas' => ['logistica', 'transporte'],
        // Roles que pueden ver el portal (además de admin y owner)
        'roles' => ['cliente-logistico', 'superlogistico', 'coordlogistico'],
        // Plataforma Indega (armado de pedidos, supervisor, marbetes). Ver docs en el portal.
        'app' => [
            'url' => env('INDEGA_URL'),                 // p. ej. https://indega.siamo.com.co
            'api_token' => env('INDEGA_API_TOKEN'),     // mismo valor que INDICADORES_API_TOKEN en Indega
            'company_id' => env('INDEGA_COMPANY_ID'),   // id de la empresa en Indega (companies/{id})
            'embed' => (bool) env('INDEGA_EMBED', false), // true si Indega está en el mismo dominio (iframe)
        ],
        // Aplicaciones de Indega, ya integradas en EcoGestion ('ruta' interna). Ver docs/modulos/indega.md.
        'apps' => [
            ['key' => 'admin', 'label' => 'Operación en vivo', 'icon' => 'fas fa-tower-observation', 'ruta' => 'clientes/indega/m/envivo', 'path' => '/admin', 'description' => 'Ciudad 3D, plano, alertas y ritmo del turno.'],
            ['key' => 'carga', 'label' => 'Carga SAP', 'icon' => 'fas fa-file-arrow-up', 'ruta' => 'clientes/indega/m/carga', 'path' => '/admin?mod=carga', 'description' => 'Sube el Excel o PDF de SAP y crea los marbetes del turno.'],
            ['key' => 'indicadores', 'label' => 'Indicadores', 'icon' => 'fas fa-gauge-high', 'ruta' => 'clientes/indega/m/indicadores', 'path' => '/admin?mod=indicadores', 'description' => 'Cumplimiento, unidades por hora, rendimiento y costo.'],
            ['key' => 'supervisor', 'label' => 'Supervisor', 'icon' => 'fas fa-user-tie', 'ruta' => 'indega/campo/supervisor', 'path' => '/supervisor', 'description' => 'Plan por familia, a quién mover y revisión de marbetes.'],
            ['key' => 'armador', 'label' => 'Armador', 'icon' => 'fas fa-boxes-packing', 'ruta' => 'indega/campo/armador', 'path' => '/armador', 'description' => 'App del armador: escanea la familia y arma el pedido.'],
            ['key' => 'patinador', 'label' => 'Patinador', 'icon' => 'fas fa-dolly', 'ruta' => 'indega/campo/patinador', 'path' => '/patinador', 'description' => 'Recoge las estibas terminadas por familia.'],
        ],
    ],

    'sanimax' => [
        'sigla' => 'SX',
        'nombre' => 'SANIMAX',
        'chips' => ['Plantas Amagá y Sibaté', 'Bultos', 'Temperaturas'],
        'areas' => ['cargues'],
        'roles' => [],
        'app' => null,
        'apps' => [],
    ],
];

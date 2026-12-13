<?php

/*
|--------------------------------------------------------------------------
| Mi espacio › Conexiones (red de áreas)
|--------------------------------------------------------------------------
| Qué pasa de un área a otra dentro de EcoGestion.
|
| nodos:    clave => ['area' => clave de config/areas.php | 'dominio' => clave de domains | nada (toda la empresa),
|                     'nombre' => opcional (si no, el del área), 've' => lo que esa área ve en la plataforma]
| flujos:   [desde, hacia, 'qué viaja']  (la clave del flujo es su posición: f1, f2…)
| procesos: un recorrido de principio a fin; 'flujos' en orden y un texto por paso.
|
| Para agregar un área: créela en config/areas.php y súmela aquí como nodo con sus flujos.
| Los nodos se ubican solos en el círculo, en el orden en que aparecen.
*/

return [

    'nodos' => [
        'colab' => ['nombre' => 'Colaboradores', 'color' => '#B98900', 've' => 'Sus solicitudes, sus trámites, la dotación recibida y las actas que debe firmar. Nada más.'],
        'mesa' => ['area' => 'mesa', 'nombre' => 'Mesa TIC', 've' => 'Todos los casos de soporte, accesos y desarrollos, con sus tiempos de atención.'],
        'infraestructura' => ['area' => 'infraestructura', 've' => 'Quién tiene qué equipo y si su acta de entrega está firmada.'],
        'tesoreria' => ['area' => 'tesoreria', 've' => 'Ingresos y costos del auxiliar contable: P&G, márgenes por cliente y proyección.'],
        'indicadores' => ['area' => 'indicadores', 'nombre' => 'Indicadores', 've' => 'Los indicadores de todas las áreas, sus metas y los hallazgos. Solo lectura.'],
        'personal' => ['area' => 'personal', 've' => 'Empleados, cargos, turnos, periodos de nómina y documentos del personal.'],
        'admin' => ['area' => 'admin', 'nombre' => 'Seguridad', 've' => 'Usuarios activos, roles y permisos de cada persona en la plataforma.'],
        'proveedores' => ['area' => 'proveedores', 'nombre' => 'Proveedores', 've' => 'Proveedores, precios por producto y órdenes listas para SAP.'],
        'operaciones' => ['dominio' => 'operaciones', 'nombre' => 'Operación', 've' => 'Viajes, cargues, rutas y servicios agrícolas registrados en campo.'],
        'clientes' => ['dominio' => 'clientes', 'nombre' => 'Clientes', 've' => 'El portal de cada cliente con su operación, aplicaciones e indicadores.'],
        'mantenimiento' => ['area' => 'mantenimiento', 've' => 'Embarcaciones, vehículos y montacargas con su plan y su historial de mantenimiento.'],
        'compras' => ['area' => 'compras', 've' => 'Solicitudes, cotizaciones y órdenes de compra de todas las áreas.'],
        'tramites' => ['area' => 'tramites', 've' => 'Incapacidades, anticipos e inspecciones con su flujo de aprobación.'],
        'facturacion' => ['area' => 'facturacion', 've' => 'Servicios prestados, prefacturas, contratos y tarifas de cada cliente.'],
        'contabilidad' => ['area' => 'contabilidad', 've' => 'Órdenes de compra enviadas a SAP, facturas de proveedores y causaciones, ya cargadas.'],
        'inventario' => ['area' => 'inventario', 'nombre' => 'Dotación e inventario', 've' => 'Órdenes por recibir, existencias por bodega y entregas de dotación.'],
    ],

    'flujos' => [
        ['colab', 'mesa', 'Solicitudes de soporte, accesos y equipos'],          // f1
        ['infraestructura', 'colab', 'Acta de entrega de equipo para firmar'],   // f2
        ['colab', 'compras', 'Solicitudes de compra'],                           // f3
        ['colab', 'tramites', 'Incapacidades, anticipos y permisos'],            // f4
        ['tramites', 'personal', 'Trámites aprobados y novedades de nómina'],    // f5
        ['personal', 'admin', 'Ingresos y retiros: crear o bloquear usuarios'],  // f6
        ['mesa', 'infraestructura', 'Equipos por asignar o cambiar'],            // f7
        ['compras', 'proveedores', 'Órdenes de compra por proveedor'],           // f8
        ['proveedores', 'contabilidad', 'Órdenes enviadas a SAP para causar'],  // f9
        ['compras', 'inventario', 'Órdenes de compra por recibir'],              // f10
        ['inventario', 'colab', 'Entregas de dotación'],                         // f11
        ['clientes', 'operaciones', 'Pedidos y programación de la operación'],   // f12
        ['operaciones', 'facturacion', 'Servicios prestados para prefacturar'],  // f13
        ['facturacion', 'tesoreria', 'Facturas emitidas por cobrar'],            // f14
        ['contabilidad', 'tesoreria', 'Auxiliar contable para el P&G'],          // f15
        ['operaciones', 'mantenimiento', 'Novedades y horas de uso de equipos'], // f16
        ['mantenimiento', 'compras', 'Repuestos y servicios por comprar'],       // f17
        ['operaciones', 'indicadores', 'Indicadores de la operación'],           // f18
        ['tesoreria', 'indicadores', 'Márgenes y P&G del mes'],                  // f19
        ['mesa', 'indicadores', 'Tiempos de atención de TI'],                    // f20
        ['facturacion', 'clientes', 'Facturas y soportes del servicio'],         // f21
        ['indicadores', 'clientes', 'Indicadores en el portal del cliente'],     // f22
    ],

    'procesos' => [
        [
            'nombre' => 'Comprar algo',
            'texto' => 'Una sola solicitud viaja por cinco áreas. Nadie vuelve a pedir el mismo documento: cada una lo encuentra ya cargado.',
            'flujos' => [3, 8, 10, 9, 15],
            'pasos' => ['El colaborador pide lo que necesita', 'Compras arma la orden por proveedor', 'Inventario recibe lo que llegó', 'La orden pasa a SAP y Contabilidad la causa', 'Tesorería la ve en el P&G'],
        ],
        [
            'nombre' => 'Llega alguien nuevo',
            'texto' => 'Desde que Personal registra el ingreso, Seguridad crea el usuario, TI entrega el equipo y la dotación queda registrada.',
            'flujos' => [6, 2, 11],
            'pasos' => ['Personal registra el ingreso y se crea el usuario', 'Infraestructura entrega el equipo y el colaborador firma el acta', 'Inventario entrega la dotación'],
        ],
        [
            'nombre' => 'Operar y facturar',
            'texto' => 'Lo que se hace en campo se factura y se mide sin hojas de cálculo sueltas.',
            'flujos' => [12, 13, 14, 19, 22],
            'pasos' => ['El cliente programa la operación', 'Operación registra los servicios prestados', 'Facturación emite y pasa a Tesorería', 'Tesorería calcula márgenes del mes', 'El cliente ve sus indicadores en su portal'],
        ],
        [
            'nombre' => 'Soporte de TI',
            'texto' => 'Cada caso queda documentado y sus tiempos alimentan los indicadores sin pedir nada.',
            'flujos' => [1, 7, 2, 20],
            'pasos' => ['El colaborador pide ayuda a la Mesa TIC', 'La mesa pide el equipo a Infraestructura', 'Infraestructura entrega y envía el acta', 'Los tiempos de atención van a Indicadores'],
        ],
    ],
];

<?php

/*
|--------------------------------------------------------------------------
| EcoGestion · Mapa del ecosistema (dominios → áreas → opciones)
|--------------------------------------------------------------------------
|
| Agrupa las opciones del menú (tabla "menus") por área o sector de negocio.
| NO reemplaza los permisos: solo se muestran las opciones que el menú ya le
| entrega a cada usuario según sus permisos.
|
| Cada área tiene:
|   - name, icon (Font Awesome), color (acento), description
|   - prefixes: inicio de MENU_URL que pertenece al área (si no está en items)
|   - items: opciones con nombre amigable, descripción y sección:
|       url      => MENU_URL exacta
|       section  => panel | operacion | catalogos
|       extra    => true si NO existe en la tabla menus (p. ej. dashboards);
|                   se muestra si el usuario tiene alguno de los permisos "can"
|                   o es admin/owner.
|   - hub: false para no crear el "Espacio" del área (espacio/{clave}).
|   - soon: true para mostrarla como "Próximamente" (visión del ecosistema).
|
| Lo que no coincida con ningún área aparece en "Otros" para que nada se pierda.
| Este archivo se puede editar en caliente: los cambios se ven al recargar.
|
| Colores (diseño «Petróleo», resources/css/plataforma/proservis.css): cada
| proceso usa la familia de su categoría y sus áreas son variaciones de ese tono.
| El color del área solo orienta (glifos, íconos, puntos); los botones y la
| selección siempre van en Petróleo #18509E.
|   Operaciones ...... ocre de Operación #B8964A
|   Clientes ......... violeta de Comercial #7D6B9E
|   Compras .......... ocre oscuro #8C6A3F
|   Gestión Humana ... rosa de Personas #B0687E
|   Tecnología ....... azul grisáceo de Control #5B8A9A
|   Administrativa ... azul pizarra #5E6E9A
|   Financiera ....... verde de Finanzas #2F6F5E
|   Mi espacio ....... terracota #B98900 (sus áreas van en «Mi espacio» de la barra lateral)
|   Analítica ........ azul de Dirección #3D5A80
|   Sistema .......... pizarra #4F5E64
| «glyph» es la figura geométrica del proceso (viewBox 24×24) en la barra lateral.
*/

return [

    // Activa la nueva interfaz. Poner APP_NEW_UI=false en .env para volver a la anterior.
    'enabled' => env('APP_NEW_UI', true),

    // Página de inicio: 'portal' (ecosistema por dominios) o 'legacy' (redirección anterior a los dashboards).
    'home' => 'portal',

    // Marca de la plataforma
    'brand' => [
        'name' => env('ECO_BRAND', 'OpForce'),
        'company' => env('ECO_COMPANY', 'Grupo Siamo'),
        'tagline' => 'La fuerza de la operación',
    ],

    'sections' => [
        'panel' => 'Panel e indicadores',
        'operacion' => 'Operación diaria',
        'documentos' => 'Facturación y documentos',
        'catalogos' => 'Catálogos y configuración',
        'otros' => 'Más opciones',
    ],

    /*
    | Anillo 1 · Macroprocesos. Cada proceso (dominio) pertenece a uno.
    | Estratégicos (dirección) → Misionales (lo que entregamos) → De apoyo (lo que lo hace posible).
    */
    'macroprocesos' => [
        'estrategicos' => [
            'name' => 'Estratégicos',
            'description' => 'Dirección de la empresa: metas, indicadores y decisiones.',
            'icon' => 'fas fa-compass',
            'color' => '#3D5A80',
        ],
        'misionales' => [
            'name' => 'Misionales',
            'description' => 'La operación que entregamos a nuestros clientes.',
            'icon' => 'fas fa-bullseye',
            'color' => '#B8964A',
        ],
        'apoyo' => [
            'name' => 'De apoyo',
            'description' => 'Las áreas que hacen posible la operación todos los días.',
            'icon' => 'fas fa-hands-holding-circle',
            'color' => '#18509E',
        ],
        'plataforma' => [
            'name' => 'Plataforma',
            'description' => 'Usuarios, permisos y datos maestros de EcoGestion.',
            'icon' => 'fas fa-gear',
            'color' => '#4F5E64',
        ],
    ],

    /*
    | Anillo 2 · Procesos (dominios de la barra superior) → Anillo 3 · Subprocesos (áreas)
    | → Anillo 4 · Actividades (opciones de cada área).
    */
    'domains' => [
        'operaciones' => [
            'glyph' => 'M0 13h7v11H0zM8.5 7h7v17h-7zM17 0h7v24h-7z',
            'name' => 'Operaciones',
            'short' => 'Operaciones',
            'macro' => 'misionales',
            'icon' => 'fas fa-truck-fast',
            'color' => '#B8964A',
            'description' => 'La operación en campo: río, cargue y descargue, rutas, plantas y servicios agrícolas.',
            'areas' => ['fluvial', 'logistica', 'transporte', 'cargues', 'agricola'],
        ],
        'clientes' => [
            'glyph' => 'M0 24V0A24 24 0 0 1 24 24z',
            'name' => 'Clientes',
            'short' => 'Clientes',
            'macro' => 'misionales',
            'icon' => 'fas fa-handshake',
            'color' => '#7D6B9E',
            'description' => 'Un portal por cliente con toda su operación, aplicaciones e indicadores en un solo lugar.',
            'areas' => ['indega', 'sanimax'],
        ],
        'compras' => [
            'glyph' => 'M0 0h11v11H0zM13 13h11v11H13zM24 0A11 11 0 0 1 13 11V0zM0 24a11 11 0 0 1 11-11v11z',
            'name' => 'Compras',
            'short' => 'Compras',
            'macro' => 'apoyo',
            'icon' => 'fas fa-cart-shopping',
            'color' => '#8C6A3F',
            'description' => 'De la solicitud a la factura: cotización, órdenes por proveedor, catálogo y envío a SAP.',
            'areas' => ['compras', 'proveedores'],
        ],
        'humana' => [
            'glyph' => 'M3 24a9 9 0 0 1 18 0zM12 2a5 5 0 1 1 0 10a5 5 0 1 1 0-10z',
            'name' => 'Gestión Humana',
            'short' => 'Gestión Humana',
            'macro' => 'apoyo',
            'icon' => 'fas fa-people-group',
            'color' => '#B0687E',
            'description' => 'Personal, estructura organizacional, trámites internos y bienestar.',
            'areas' => ['personal', 'tramites', 'sst', 'solicitudes-ti'],
        ],
        'tecnologia' => [
            'glyph' => 'M0 0h24v24H0zM6.5 6.5v11h11v-11z',
            'name' => 'Tecnología e Infraestructura',
            'short' => 'Tecnología',
            'macro' => 'apoyo',
            'icon' => 'fas fa-microchip',
            'color' => '#5B8A9A',
            'description' => 'Mesa de servicios, proyectos, inventario de equipos, documentos, presupuesto y manuales del área de TI.',
            'areas' => ['ti-panel', 'mesa', 'proyectos', 'infraestructura', 'gestion-ti', 'ti-administracion'],
        ],
        'administrativa' => [
            'glyph' => 'M0 0h11v11H0zM13 0h11v11H13zM0 13h11v11H0zM18.5 13a5.5 5.5 0 1 1 0 11a5.5 5.5 0 1 1 0-11z',
            'name' => 'Administrativa y Financiera',
            'short' => 'Administrativa',
            'macro' => 'apoyo',
            'icon' => 'fas fa-briefcase',
            'color' => '#5E6E9A',
            'description' => 'Activos y mantenimiento, inventario y dotación, facturación y contabilidad.',
            'areas' => ['activos', 'mantenimiento', 'inventario', 'facturacion', 'contabilidad', 'documental'],
        ],
        'financiera' => [
            'glyph' => 'M12 0A12 12 0 1 0 24 12H12z',
            'name' => 'Gestión Financiera',
            'short' => 'Financiera',
            'macro' => 'apoyo',
            'icon' => 'fas fa-coins',
            'color' => '#2F6F5E',
            'description' => 'Tesorería: el auxiliar contable de SAP convertido en P&G, márgenes por cliente, contrato y proyecto, proyección del año y reportes propios.',
            // Futuras: 'contabilidad' (hoy en Administrativa como «Próximamente»), 'presupuesto'.
            'areas' => ['tesoreria', 'cartera', 'informes'],
        ],
        'analitica' => [
            'glyph' => 'M0 13A12 12 0 0 1 24 13zM0 15h24v9H0z',
            'name' => 'Analítica',
            'short' => 'Analítica',
            'macro' => 'estrategicos',
            'icon' => 'fas fa-chart-pie',
            'color' => '#3D5A80',
            'description' => 'Indicadores de toda la empresa, metas, hallazgos y reportes para presentar.',
            'areas' => ['indicadores', 'reportes'],
        ],
        'personal' => [
            'glyph' => 'M12 1a5.5 5.5 0 1 1 0 11a5.5 5.5 0 1 1 0-11zM1 24a11 11 0 0 1 22 0z',
            'name' => 'Mi espacio',
            'short' => 'Mi espacio',
            'macro' => 'plataforma',
            'icon' => 'fas fa-envelope-open-text',
            'color' => '#B98900',
            'description' => 'Tus herramientas personales: tu asistente de correo ordena tu Gmail y te dice qué te toca.',
            'areas' => ['mi-correo'],
        ],
        'sistema' => [
            'glyph' => 'M12 0l12 12-12 12L0 12z',
            'name' => 'Sistema',
            'short' => 'Sistema',
            'macro' => 'plataforma',
            'icon' => 'fas fa-gear',
            'color' => '#4F5E64',
            'description' => 'Usuarios, permisos, datos maestros y configuración de la plataforma.',
            'areas' => ['admin', 'organizacion'],
        ],
    ],

    'areas' => [

        /* ============================ OPERACIONES ============================ */

        'fluvial' => [
            'name' => 'Transporte Fluvial',
            'icon' => 'fas fa-ship',
            'color' => '#B8964A',
            'description' => 'Viajes por río, embarcaciones, horas operativas y carga movilizada.',
            'prefixes' => ['gestion-operativa/tiemposfluviales', 'dashboard/fluvial', 'control-fluvial', 'campo-fluvial/dispositivos'],
            'items' => [
                ['url' => 'dashboard/fluvial', 'label' => 'Panel fluvial', 'icon' => 'fas fa-chart-area', 'section' => 'panel',
                    'description' => 'Indicadores de viajes, horas y carga transportada.',
                    'extra' => true, 'can' => ['app-dashboard', 'app-dashboard-fluvial']],
                ['url' => 'gestion-operativa/tiemposfluviales/create', 'label' => 'Registrar viaje', 'icon' => 'fas fa-circle-plus', 'section' => 'operacion',
                    'description' => 'Toma de tiempos de un nuevo viaje fluvial.', 'primary' => true],
                ['url' => 'gestion-operativa/tiemposfluviales', 'label' => 'Viajes registrados', 'icon' => 'fas fa-list-ul', 'section' => 'operacion',
                    'description' => 'Consulta, edita y exporta los viajes.'],
                ['url' => 'control-fluvial/zonas', 'label' => 'Mapa del embalse', 'icon' => 'fas fa-map-location-dot', 'section' => 'operacion',
                    'description' => 'Zonas (veredas y puntos de embarque) sobre el satélite, capas e importación desde Excel.',
                    'extra' => true, 'can' => ['cf-ver', 'cf-admin', 'cf-supervisar']],
                ['url' => 'control-fluvial/rutas', 'label' => 'Rutas y servicios', 'icon' => 'fas fa-route', 'section' => 'operacion',
                    'description' => 'Secuencia de zonas de cada ruta y línea guía sobre el agua.',
                    'extra' => true, 'can' => ['cf-ver', 'cf-admin', 'cf-supervisar']],
                ['url' => 'control-fluvial/zonas/pendientes', 'label' => 'Zonas por aprobar', 'icon' => 'fas fa-inbox', 'section' => 'operacion',
                    'description' => 'Zonas registradas desde el celular: aprobar, fusionar o rechazar.',
                    'extra' => true, 'can' => ['cf-supervisar', 'cf-admin']],
                ['url' => 'control-fluvial/jornadas', 'label' => 'Jornadas de campo', 'icon' => 'fas fa-ship', 'section' => 'operacion',
                    'description' => 'Jornadas registradas desde el celular: viajes, paradas, conteos, novedades y recorrido.',
                    'extra' => true, 'can' => ['cf-ver', 'cf-admin', 'cf-supervisar']],
                ['url' => 'control-fluvial/bandeja', 'label' => 'Bandeja del supervisor', 'icon' => 'fas fa-clipboard-check', 'section' => 'operacion',
                    'description' => 'Paradas sin confirmar y novedades por revisar.',
                    'extra' => true, 'can' => ['cf-supervisar', 'cf-admin']],
                ['url' => 'campo-fluvial/inicio', 'label' => 'App de campo', 'icon' => 'fas fa-mobile-screen-button', 'section' => 'operacion',
                    'description' => 'Control Fluvial en el celular: funciona sin señal (instalar desde el navegador).',
                    'extra' => true, 'can' => ['cf-campo']],
                ['url' => 'campo-fluvial/dispositivos', 'label' => 'Celulares de campo', 'icon' => 'fas fa-mobile-retro', 'section' => 'catalogos',
                    'description' => 'Celulares con acceso a la app de campo; retirar el acceso.',
                    'extra' => true, 'can' => ['cf-admin', 'cf-supervisar']],
                ['url' => 'control-fluvial/parametros', 'label' => 'Parámetros de Control Fluvial', 'icon' => 'fas fa-sliders', 'section' => 'catalogos',
                    'description' => 'GPS, geocercas, captura de zonas, sesión del celular y encuadre del mapa.',
                    'extra' => true, 'can' => ['cf-admin']],
                ['url' => 'mantenimiento/equipos?grupo=EMBARCACIONES', 'label' => 'Mantenimiento de embarcaciones', 'icon' => 'fas fa-screwdriver-wrench', 'section' => 'operacion',
                    'description' => 'Embarcaciones y motores con su plan y sus órdenes.',
                    'extra' => true, 'can' => ['mantenimiento-ver', 'mantenimiento-gestionar']],
            ],
        ],

        'logistica' => [
            'name' => 'Cargue y Descargue',
            'icon' => 'fas fa-stopwatch',
            'color' => '#A88A3F',
            'description' => 'Tiempos de cargue y descargue en andén, monitoreo en vivo y cumplimiento de la meta.',
            'prefixes' => ['gestion-operativa/tiemposservicios', 'dashboard/tiemposservicios', 'dashboard/logistico'],
            'items' => [
                ['url' => 'dashboard/logistico', 'label' => 'Panel logístico', 'icon' => 'fas fa-chart-line', 'section' => 'panel',
                    'description' => 'Indicadores de la operación logística.',
                    'extra' => true, 'can' => ['app-dashboard', 'app-dashboard-logistico']],
                ['url' => 'dashboard/tiemposservicios', 'label' => 'Monitor en vivo', 'icon' => 'fas fa-desktop', 'section' => 'panel',
                    'description' => 'Seguimiento en tiempo real de los servicios.'],
                ['url' => 'gestion-operativa/tiemposservicios/create', 'label' => 'Registrar servicio', 'icon' => 'fas fa-circle-plus', 'section' => 'operacion',
                    'description' => 'Toma de tiempos de un nuevo cargue o descargue.', 'primary' => true],
                ['url' => 'gestion-operativa/tiemposservicios', 'label' => 'Servicios registrados', 'icon' => 'fas fa-list-ul', 'section' => 'operacion',
                    'description' => 'Consulta y gestión de los tiempos tomados.'],
            ],
        ],

        'transporte' => [
            'name' => 'Transporte Terrestre',
            'icon' => 'fas fa-truck-moving',
            'color' => '#9C7A2E',
            'description' => 'Rutas de transporte secundario, vehículos, tanqueos e incidentes.',
            'prefixes' => [
                'gestion-operativa/transportessecundarios', 'dashboard/transporte-secundario',
                'cnfg-parametrizaciones/tanqueos', 'cnfg-parametrizaciones/incidentes',
                'cnfg-parametrizaciones/preoperacionales', 'cnfg-parametrizaciones/vehiculos',
            ],
            'items' => [
                ['url' => 'dashboard/transporte-secundario', 'label' => 'Monitor de rutas', 'icon' => 'fas fa-desktop', 'section' => 'panel',
                    'description' => 'Estado en vivo de las rutas en curso.'],
                ['url' => 'gestion-operativa/transportessecundarios/control', 'label' => 'Control de rutas', 'icon' => 'fas fa-sliders', 'section' => 'operacion',
                    'description' => 'Inicia, controla y cierra las rutas del día.', 'primary' => true],
                ['url' => 'gestion-operativa/transportessecundarios', 'label' => 'Rutas', 'icon' => 'fas fa-route', 'section' => 'operacion',
                    'description' => 'Programación y consulta de rutas.'],
                ['url' => 'cnfg-parametrizaciones/preoperacionales', 'label' => 'Preoperacional', 'icon' => 'fas fa-clipboard-check', 'section' => 'operacion',
                    'description' => 'Inspección del vehículo antes de salir.'],
                ['url' => 'cnfg-parametrizaciones/tanqueos', 'label' => 'Tanqueos', 'icon' => 'fas fa-gas-pump', 'section' => 'operacion',
                    'description' => 'Registro de combustible.'],
                ['url' => 'cnfg-parametrizaciones/incidentes', 'label' => 'Incidentes', 'icon' => 'fas fa-triangle-exclamation', 'section' => 'operacion',
                    'description' => 'Novedades e incidentes en ruta.'],
                ['url' => 'mantenimiento/equipos?grupo=VEHICULOS', 'label' => 'Mantenimiento de vehículos', 'icon' => 'fas fa-screwdriver-wrench', 'section' => 'operacion',
                    'description' => 'Buses con su plan por km y días, SOAT y técnico-mecánica.',
                    'extra' => true, 'can' => ['mantenimiento-ver', 'mantenimiento-gestionar']],
                ['url' => 'cnfg-parametrizaciones/vehiculos', 'label' => 'Vehículos', 'icon' => 'fas fa-truck', 'section' => 'catalogos'],
            ],
        ],

        'cargues' => [
            'name' => 'Control de Cargues',
            'icon' => 'fas fa-dolly',
            'color' => '#8E7434',
            'description' => 'Cargues en planta y muelle: bultos, lotes, temperaturas, pausas y personal auxiliar.',
            'prefixes' => ['gestion-operativa/control-cargues'],
            'items' => [
                ['url' => 'gestion-operativa/control-cargues/monitor', 'label' => 'Monitor de cargues', 'icon' => 'fas fa-desktop', 'section' => 'panel',
                    'description' => 'Muelles y cargues en curso.',
                    'extra' => true, 'can' => ['cccargue-index', 'app-dashboard']],
                ['url' => 'gestion-operativa/control-cargues/cargues', 'label' => 'Cargues', 'icon' => 'fas fa-truck-ramp-box', 'section' => 'operacion',
                    'description' => 'Registro y seguimiento de cada cargue.', 'primary' => true],
                ['url' => 'gestion-operativa/control-cargues/cargues-productos', 'label' => 'Productos por cargue', 'icon' => 'fas fa-boxes-stacked', 'section' => 'operacion'],
                ['url' => 'gestion-operativa/control-cargues/cargues-auxiliares', 'label' => 'Auxiliares por cargue', 'icon' => 'fas fa-people-carry-box', 'section' => 'operacion'],
                ['url' => 'gestion-operativa/control-cargues/asistencias-jornadas-cargues', 'label' => 'Asistencia de jornada', 'icon' => 'fas fa-user-check', 'section' => 'operacion'],
                ['url' => 'gestion-operativa/control-cargues/pausas-cargues', 'label' => 'Pausas de cargue', 'icon' => 'fas fa-circle-pause', 'section' => 'operacion'],
                ['url' => 'gestion-operativa/control-cargues/novedades', 'label' => 'Novedades', 'icon' => 'fas fa-bell', 'section' => 'operacion'],
                ['url' => 'mantenimiento/equipos?grupo=MONTACARGAS', 'label' => 'Mantenimiento de montacargas', 'icon' => 'fas fa-screwdriver-wrench', 'section' => 'operacion',
                    'description' => 'Montacargas con su plan por horas.',
                    'extra' => true, 'can' => ['mantenimiento-ver', 'mantenimiento-gestionar']],
                ['url' => 'gestion-operativa/control-cargues/lotes', 'label' => 'Lotes', 'icon' => 'fas fa-layer-group', 'section' => 'operacion'],
                ['url' => 'gestion-operativa/control-cargues/clientes', 'label' => 'Clientes', 'icon' => 'fas fa-handshake', 'section' => 'catalogos'],
                ['url' => 'gestion-operativa/control-cargues/plantas', 'label' => 'Plantas', 'icon' => 'fas fa-industry', 'section' => 'catalogos'],
                ['url' => 'gestion-operativa/control-cargues/muelles', 'label' => 'Muelles', 'icon' => 'fas fa-warehouse', 'section' => 'catalogos'],
                ['url' => 'gestion-operativa/control-cargues/vehiculos', 'label' => 'Vehículos', 'icon' => 'fas fa-truck', 'section' => 'catalogos'],
                ['url' => 'gestion-operativa/control-cargues/productos', 'label' => 'Productos', 'icon' => 'fas fa-box', 'section' => 'catalogos'],
                ['url' => 'gestion-operativa/control-cargues/perfiles-temperaturas', 'label' => 'Perfiles de temperatura', 'icon' => 'fas fa-temperature-low', 'section' => 'catalogos'],
            ],
        ],

        'agricola' => [
            'name' => 'Agrícola',
            'icon' => 'fas fa-seedling',
            'color' => '#6F7F3A',
            'description' => 'Órdenes de servicio, apuntamientos de labores e indicadores agrícolas.',
            'prefixes' => ['gestion-negocio', 'dashboard/agricola', 'cnfg-parametrizaciones/servicios', 'cnfg-parametrizaciones/recursos'],
            'items' => [
                ['url' => 'dashboard/agricola', 'label' => 'Panel agrícola', 'icon' => 'fas fa-chart-column', 'section' => 'panel',
                    'description' => 'Facturación por cliente, servicio y recurso.',
                    'extra' => true, 'can' => ['app-dashboard', 'app-dashboard-agricola']],
                ['url' => 'gestion-negocio/ordenesservicios', 'label' => 'Órdenes de servicio', 'icon' => 'fas fa-file-signature', 'section' => 'operacion',
                    'description' => 'Servicios solicitados por los clientes.', 'primary' => true],
                ['url' => 'gestion-negocio/apuntamientos', 'label' => 'Apuntamientos', 'icon' => 'fas fa-list-check', 'section' => 'operacion',
                    'description' => 'Labores realizadas en campo.'],
                ['url' => 'mantenimiento/equipos?grupo=MAQUINARIA+AGRICOLA,HERRAMIENTA+MENOR', 'label' => 'Mantenimiento de maquinaria', 'icon' => 'fas fa-screwdriver-wrench', 'section' => 'operacion',
                    'description' => 'Tractores, guadañas y motobombas con su código y su plan.',
                    'extra' => true, 'can' => ['mantenimiento-ver', 'mantenimiento-gestionar']],
                ['url' => 'cnfg-parametrizaciones/servicios', 'label' => 'Servicios', 'icon' => 'fas fa-bell-concierge', 'section' => 'catalogos'],
                ['url' => 'cnfg-parametrizaciones/recursos', 'label' => 'Recursos', 'icon' => 'fas fa-tractor', 'section' => 'catalogos'],
            ],
        ],

        /* ============================== CLIENTES ============================= */
        // El contenido de cada portal se define en config/clientes.php

        'indega' => [
            'name' => 'INDEGA · FEMSA',
            'icon' => 'fas fa-bottle-water',
            'color' => '#7D6B9E',
            'description' => 'Coca-Cola FEMSA: cargue y descargue, rutas, armado de pedidos, marbetes e indicadores.',
            'hub' => false,
            'items' => [
                ['url' => 'clientes/indega', 'label' => 'Portal INDEGA', 'icon' => 'fas fa-house-flag', 'section' => 'panel',
                    'description' => 'Todo lo del cliente en un solo lugar.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard'], 'roles' => ['cliente-logistico', 'superlogistico', 'coordlogistico']],
                ['url' => 'clientes/indega/m/envivo', 'label' => 'Operación en vivo', 'icon' => 'fas fa-tower-broadcast', 'section' => 'operacion', 'description' => 'Ciudad 3D, plano y pantalla en vivo de cada familia.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/carga', 'label' => 'Carga SAP', 'icon' => 'fas fa-file-arrow-up', 'section' => 'operacion', 'description' => 'Sube el PDF o Excel de SAP y se crean los marbetes.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/membretes', 'label' => 'Marbetes', 'icon' => 'fas fa-file-lines', 'section' => 'operacion', 'description' => 'Marbetes del turno: estado, armador, tiempos e incidencias.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/usuarios', 'label' => 'Usuarios', 'icon' => 'fas fa-users', 'section' => 'operacion', 'description' => 'Armadores, supervisores y patinadores.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/zonas', 'label' => 'Familias', 'icon' => 'fas fa-boxes-stacked', 'section' => 'operacion', 'description' => 'Familias de producto y su ubicación.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/qr', 'label' => 'QR de familias', 'icon' => 'fas fa-qrcode', 'section' => 'operacion', 'description' => 'Códigos QR para escanear en cada familia.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/planeacion', 'label' => 'Planeación de capacidad', 'icon' => 'fas fa-people-arrows', 'section' => 'operacion', 'description' => 'Gente necesaria para la carga del día.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/muelles', 'label' => 'Muelles y patio', 'icon' => 'fas fa-truck-ramp-box', 'section' => 'operacion', 'description' => 'Citas por puerta, patio y portería.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/despacho', 'label' => 'Despacho', 'icon' => 'fas fa-truck-fast', 'section' => 'operacion', 'description' => 'Auditoría, manifiestos, cargue y cross-dock.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/bloqueos', 'label' => 'Bloqueos', 'icon' => 'fas fa-ban', 'section' => 'operacion', 'description' => 'SKU, marbetes o camiones detenidos.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/retornos', 'label' => 'Devoluciones y envases', 'icon' => 'fas fa-rotate-left', 'section' => 'operacion', 'description' => 'Regreso de ruta y saldo de envases.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/equipos', 'label' => 'Equipos', 'icon' => 'fas fa-dolly', 'section' => 'operacion', 'description' => 'Montacargas, baterías y celulares del turno.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/inventario', 'label' => 'Inventario', 'icon' => 'fas fa-warehouse', 'section' => 'operacion', 'description' => 'Existencias por ubicación, kardex y movimientos.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/tarifas', 'label' => 'Tarifas de bodega', 'icon' => 'fas fa-file-invoice-dollar', 'section' => 'panel', 'description' => 'Valor de cada servicio por cliente; se cobra en la prefactura de Facturación.',
                    'extra' => true, 'can' => ['indega-facturar']],
                ['url' => 'clientes/indega/m/wms', 'label' => 'Indega hacia un WMS', 'icon' => 'fas fa-diagram-project', 'section' => 'panel', 'description' => 'Flujos y mapas del tablero de diseño, y lo ya construido.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/indicadores', 'label' => 'Indicadores', 'icon' => 'fas fa-gauge-high', 'section' => 'panel', 'description' => 'Cumplimiento, unidades por hora y rendimiento.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/decisiones', 'label' => 'Tablero de decisiones', 'icon' => 'fas fa-scale-balanced', 'section' => 'panel', 'description' => 'Indicadores contra metas de mercado, qué decidir, bitácora y Excel.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/analiticas', 'label' => 'Analítica', 'icon' => 'fas fa-chart-line', 'section' => 'panel', 'description' => 'Tendencias, cuellos de botella y hallazgos.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/desempeno', 'label' => 'Desempeño', 'icon' => 'fas fa-trophy', 'section' => 'panel', 'description' => 'Ranking y niveles de cada armador.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/historial', 'label' => 'Historial', 'icon' => 'fas fa-clock-rotate-left', 'section' => 'panel', 'description' => 'Jornadas anteriores.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/reportes', 'label' => 'Reportes', 'icon' => 'fas fa-file-export', 'section' => 'panel', 'description' => 'Reportes en Excel y PDF.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'clientes/indega/m/configuracion', 'label' => 'Configuración', 'icon' => 'fas fa-gear', 'section' => 'catalogos', 'description' => 'Metas, pausas, prioridades y ritmo.',
                    'extra' => true, 'can' => ['clientes-indega', 'app-dashboard']],
                ['url' => 'indega/campo/login', 'label' => 'App de piso (armadores)', 'icon' => 'fas fa-mobile-screen', 'section' => 'catalogos',
                    'description' => 'Enlace para el celular del personal de piso: entran con su cédula.', 'extra' => true],
            ],
        ],

        'sanimax' => [
            'name' => 'SANIMAX',
            'icon' => 'fas fa-industry',
            'color' => '#6A5A8C',
            'description' => 'Cargues en plantas Amagá y Sibaté: bultos, temperaturas, pausas y novedades.',
            'hub' => false,
            'items' => [
                ['url' => 'clientes/sanimax', 'label' => 'Portal SANIMAX', 'icon' => 'fas fa-house-flag', 'section' => 'panel',
                    'description' => 'Todo lo del cliente en un solo lugar.',
                    'extra' => true, 'can' => ['clientes-sanimax', 'app-dashboard']],
            ],
        ],

        /* ========================== ADMINISTRATIVA =========================== */

        'compras' => [
            'name' => 'Compras',
            'icon' => 'fas fa-cart-shopping',
            'color' => '#8C6A3F',
            'description' => 'Solicitudes de compra, órdenes por proveedor, seguimiento con factura y ahorro.',
            'prefixes' => ['compras'],
            'items' => [
                ['url' => 'compras/reportes', 'label' => 'Informe de compras', 'icon' => 'fas fa-chart-simple', 'section' => 'panel',
                    'description' => 'KPIs, metas, hallazgos y proveedores.',
                    'extra' => true, 'can' => ['compras-gestionar']],
                ['url' => 'compras/solicitudes/nueva', 'label' => 'Nueva solicitud', 'icon' => 'fas fa-circle-plus', 'section' => 'operacion',
                    'description' => 'Pide productos para tu centro de trabajo.', 'primary' => true,
                    'extra' => true, 'can' => ['compras-solicitar', 'compras-gestionar']],
                ['url' => 'compras/mis-solicitudes', 'label' => 'Mis solicitudes', 'icon' => 'fas fa-inbox', 'section' => 'operacion',
                    'description' => 'Estado de lo que has pedido.',
                    'extra' => true, 'can' => ['compras-solicitar', 'compras-gestionar']],
                ['url' => 'compras/tablero', 'label' => 'Tablero de solicitudes', 'icon' => 'fas fa-table-columns', 'section' => 'operacion',
                    'description' => 'Atiende las solicitudes por etapa.',
                    'extra' => true, 'can' => ['compras-gestionar']],
                ['url' => 'mantenimiento/requerimientos', 'label' => 'Mantenimientos por pedir', 'icon' => 'fas fa-screwdriver-wrench', 'section' => 'operacion',
                    'description' => 'Equipos que se acercan a su mantenimiento y lo que hay que comprar.',
                    'extra' => true, 'can' => ['compras-gestionar', 'compras-admin']],
                ['url' => 'compras/ordenes', 'label' => 'Órdenes de compra', 'icon' => 'fas fa-file-invoice', 'section' => 'operacion',
                    'description' => 'Arma órdenes por proveedor y cierra con factura.',
                    'extra' => true, 'can' => ['compras-gestionar']],
                ['url' => 'compras/historial', 'label' => 'Historial', 'icon' => 'fas fa-box-archive', 'section' => 'operacion',
                    'description' => 'Solicitudes cerradas y archivadas.',
                    'extra' => true, 'can' => ['compras-gestionar']],
                ['url' => 'compras/centros', 'label' => 'Centros y solicitantes', 'icon' => 'fas fa-location-crosshairs', 'section' => 'catalogos',
                    'extra' => true, 'can' => ['compras-admin']],
                ['url' => 'compras/configuracion', 'label' => 'Ventana de solicitudes', 'icon' => 'fas fa-calendar-week', 'section' => 'catalogos',
                    'extra' => true, 'can' => ['compras-admin']],
            ],
        ],

        'proveedores' => [
            'name' => 'Proveedores y catálogo',
            'icon' => 'fas fa-truck-field',
            'color' => '#7A6440',
            'description' => 'Proveedores, productos con precio por proveedor y envío de órdenes de compra a SAP.',
            'prefixes' => ['compras/productos', 'compras/sap'],
            'items' => [
                ['url' => 'compras/productos', 'label' => 'Catálogo de productos', 'icon' => 'fas fa-boxes-stacked', 'section' => 'operacion',
                    'description' => 'Productos con su precio por proveedor.',
                    'extra' => true, 'can' => ['compras-admin', 'compras-gestionar']],
                ['url' => 'cnfg-organizacionales/proveedores', 'label' => 'Proveedores', 'icon' => 'fas fa-truck-field', 'section' => 'operacion',
                    'description' => 'Datos, NIT y contacto de cada proveedor.'],
                ['url' => 'compras/sap', 'label' => 'Envíos a SAP', 'icon' => 'fas fa-cloud-arrow-up', 'section' => 'operacion',
                    'description' => 'Órdenes de compra enviadas a SAP, errores y reintentos.',
                    'extra' => true, 'can' => ['compras-gestionar', 'compras-admin']],
            ],
        ],

        'activos' => [
            'name' => 'Activos y Mantenimiento',
            'icon' => 'fas fa-screwdriver-wrench',
            'color' => '#5E6E9A',
            'description' => 'Hoja de vida de activos, órdenes de trabajo, mantenimientos y traslados.',
            'prefixes' => ['cnfg-activosfijos'],
            'items' => [
                ['url' => 'cnfg-activosfijos/ordenestrabajos', 'label' => 'Órdenes de trabajo', 'icon' => 'fas fa-screwdriver-wrench', 'section' => 'operacion',
                    'description' => 'Tablero de mantenimientos de todos los activos por estado.',
                    'extra' => true, 'can' => ['ordentrabajo-index', 'mantenimiento-ver']],
                ['url' => 'cnfg-activosfijos/ordenescompras', 'label' => 'Compras de mantenimiento', 'icon' => 'fas fa-cart-flatbed', 'section' => 'operacion',
                    'description' => 'Órdenes de compra ligadas a mantenimientos.'],
                ['url' => 'cnfg-activosfijos/activostraslados', 'label' => 'Traslados', 'icon' => 'fas fa-right-left', 'section' => 'operacion'],
                ['url' => 'cnfg-activosfijos/activosfichas', 'label' => 'Activos', 'icon' => 'fas fa-barcode', 'section' => 'catalogos',
                    'description' => 'Hoja de vida de cada activo.'],
                ['url' => 'cnfg-activosfijos/activosgrupos', 'label' => 'Grupos de activos', 'icon' => 'fas fa-object-group', 'section' => 'catalogos'],
                ['url' => 'cnfg-activosfijos/activoslocaciones', 'label' => 'Ubicaciones', 'icon' => 'fas fa-location-dot', 'section' => 'catalogos'],
            ],
        ],

        'mantenimiento' => [
            'name' => 'Mantenimiento',
            'icon' => 'fas fa-gears',
            'color' => '#6E7DA6',
            'description' => 'Un solo maestro de mantenimiento: embarcaciones, motores, buses, montacargas, tractores, guadañas, equipos de TI e instalaciones con su plan, sus órdenes y su hoja de vida.',
            'prefixes' => ['mantenimiento'],
            'items' => [
                ['url' => 'mantenimiento', 'label' => 'Tablero', 'icon' => 'fas fa-gauge-high', 'section' => 'panel',
                    'description' => 'Vencidos, próximos, órdenes abiertas y costo del mes.',
                    'extra' => true, 'can' => ['mantenimiento-ver', 'mantenimiento-gestionar']],
                ['url' => 'mantenimiento/equipos/nuevo', 'label' => 'Registrar equipo', 'icon' => 'fas fa-circle-plus', 'section' => 'operacion',
                    'description' => 'En 3 pasos: tipo, datos y último mantenimiento.', 'primary' => true,
                    'extra' => true, 'can' => ['mantenimiento-gestionar']],
                ['url' => 'mantenimiento/equipos', 'label' => 'Equipos', 'icon' => 'fas fa-gears', 'section' => 'operacion',
                    'description' => 'Todos los equipos con el estado de su plan.',
                    'extra' => true, 'can' => ['mantenimiento-ver', 'mantenimiento-gestionar']],
                ['url' => 'mantenimiento/requerimientos', 'label' => 'Pedir a compras', 'icon' => 'fas fa-cart-plus', 'section' => 'operacion',
                    'description' => 'Lo que se acerca o se venció: pídelo a compras ya lleno y sigue la solicitud.',
                    'extra' => true, 'can' => ['mantenimiento-ver', 'mantenimiento-gestionar', 'compras-gestionar', 'compras-admin']],
                ['url' => 'mantenimiento/responsables', 'label' => 'Responsables', 'icon' => 'fas fa-users-gear', 'section' => 'catalogos',
                    'description' => 'Quién está a cargo de cada equipo o grupo (uno o varios).',
                    'extra' => true, 'can' => ['mantenimiento-gestionar', 'mantenimiento-admin', 'compras-gestionar', 'compras-admin']],
                ['url' => 'mantenimiento/ordenes', 'label' => 'Órdenes de mantenimiento', 'icon' => 'fas fa-screwdriver-wrench', 'section' => 'operacion',
                    'description' => 'Preventivas y correctivas: ejecutar y cerrar desde el celular.',
                    'extra' => true, 'can' => ['mantenimiento-ver', 'mantenimiento-gestionar']],
                ['url' => 'mantenimiento/lecturas', 'label' => 'Lecturas', 'icon' => 'fas fa-gauge', 'section' => 'operacion',
                    'description' => 'Horómetros y odómetros: registrar e historial.',
                    'extra' => true, 'can' => ['mantenimiento-ver', 'mantenimiento-gestionar']],
                ['url' => 'mantenimiento/reportes', 'label' => 'Reportes', 'icon' => 'fas fa-chart-column', 'section' => 'panel',
                    'description' => 'Costos, cumplimiento, disponibilidad, vida útil y documentos.',
                    'extra' => true, 'can' => ['mantenimiento-ver', 'mantenimiento-gestionar']],
                ['url' => 'mantenimiento/biblioteca', 'label' => 'Biblioteca de planes', 'icon' => 'fas fa-book', 'section' => 'catalogos',
                    'description' => 'Tipos de equipo y sus rutinas típicas.',
                    'extra' => true, 'can' => ['mantenimiento-admin']],
                ['url' => 'cnfg-activosfijos/ordenestrabajos', 'label' => 'Tablero de OT (Activos)', 'icon' => 'fas fa-table-columns', 'section' => 'catalogos',
                    'description' => 'Las mismas órdenes con su flujo de compras.',
                    'extra' => true, 'can' => ['ordentrabajo-index', 'mantenimiento-ver']],
            ],
        ],

        'inventario' => [
            'name' => 'Dotación e Inventario',
            'icon' => 'fas fa-warehouse',
            'color' => '#4E5E8A',
            'description' => 'Entradas, entregas de dotación, bodegas, productos y tallas.',
            'prefixes' => ['cnfg-dotacion'],
            'items' => [
                ['url' => 'cnfg-dotacion/inventarios', 'label' => 'Entradas de inventario', 'icon' => 'fas fa-dolly', 'section' => 'operacion', 'primary' => true],
                ['url' => 'cnfg-dotacion/salidas', 'label' => 'Entregas de dotación', 'icon' => 'fas fa-hand-holding-heart', 'section' => 'operacion'],
                ['url' => 'cnfg-dotacion/productos', 'label' => 'Productos', 'icon' => 'fas fa-box', 'section' => 'catalogos'],
                ['url' => 'cnfg-dotacion/productoscategorias', 'label' => 'Categorías', 'icon' => 'fas fa-tags', 'section' => 'catalogos'],
                ['url' => 'cnfg-dotacion/bodegas', 'label' => 'Bodegas', 'icon' => 'fas fa-warehouse', 'section' => 'catalogos'],
                ['url' => 'cnfg-dotacion/subbodegas', 'label' => 'Subbodegas', 'icon' => 'fas fa-cubes', 'section' => 'catalogos'],
                ['url' => 'cnfg-dotacion/tallasdotaciones', 'label' => 'Tallas', 'icon' => 'fas fa-shirt', 'section' => 'catalogos'],
            ],
        ],

        'facturacion' => [
            'name' => 'Facturación',
            'icon' => 'fas fa-file-invoice-dollar',
            'color' => '#2F6F5E',
            'description' => 'Prefacturas, lotes de facturación, contratos y tarifas de clientes.',
            'prefixes' => ['prefacturacion', 'cnfg-organizacionales/clientescontratos', 'cnfg-organizacionales/tarifas'],
            'items' => [
                ['url' => 'prefacturacion/prefacturas', 'label' => 'Prefacturas', 'icon' => 'fas fa-file-invoice', 'section' => 'operacion',
                    'description' => 'Genera y envía prefacturas a clientes.', 'primary' => true],
                ['url' => 'prefacturacion/lotes', 'label' => 'Lotes de prefactura', 'icon' => 'fas fa-layer-group', 'section' => 'operacion'],
                ['url' => 'cnfg-organizacionales/clientes', 'label' => 'Clientes', 'icon' => 'fas fa-handshake', 'section' => 'catalogos',
                    'extra' => true, 'can' => ['cliente-index']],
                ['url' => 'cnfg-organizacionales/clientescontratos', 'label' => 'Contratos de clientes', 'icon' => 'fas fa-file-contract', 'section' => 'catalogos'],
                ['url' => 'cnfg-organizacionales/tarifas', 'label' => 'Tarifas de clientes', 'icon' => 'fas fa-tags', 'section' => 'catalogos'],
            ],
        ],

        /* ===================== TECNOLOGÍA E INFRAESTRUCTURA ===================== */
        // Misma estructura que la migración Tic 2026_12_06_a00001_menu_tecnologia_ordenado (tabla NAVEGACION).
        // Las direcciones viejas (tic/solicitudes, tic/mesa, tic/categorias, tic/proyectos, tecnologia/plataforma-ti,
        // infraestructura/equipos) redirigen a estas pantallas.

        'ti-panel' => [
            'name' => 'Panel TI',
            'icon' => 'fas fa-gauge',
            'color' => '#3F6E7D',
            'description' => 'Cómo va el área de TI: resumen, indicadores, informe ejecutivo y costos de la atención.',
            'prefixes' => ['tic/pti/resumen', 'tic/pti/indicadores', 'tic/pti/ejecutivo', 'tic/pti/costos'],
            'hub' => false,
            'items' => [
                ['url' => 'tic/pti/resumen', 'label' => 'Resumen', 'icon' => 'fas fa-gauge', 'section' => 'panel',
                    'description' => 'Panorama del área: casos, tiempos y pendientes.', 'extra' => true, 'can' => ['tic-admin', 'tic-gestionar', 'tic-gerencia']],
                ['url' => 'tic/pti/indicadores', 'label' => 'Indicadores TI', 'icon' => 'fas fa-chart-line', 'section' => 'panel',
                    'description' => 'Los 14 indicadores del área con metas y semáforo.', 'extra' => true, 'can' => ['tic-admin', 'tic-gestionar', 'tic-gerencia']],
                ['url' => 'tic/pti/ejecutivo', 'label' => 'Resumen ejecutivo', 'icon' => 'fas fa-briefcase', 'section' => 'panel',
                    'description' => 'Informe para gerencia, en pantalla o PDF.', 'extra' => true, 'can' => ['tic-admin', 'tic-gerencia']],
                ['url' => 'tic/pti/costos', 'label' => 'Costos por caso', 'icon' => 'fas fa-coins', 'section' => 'panel',
                    'description' => 'Costo de la atención de cada caso.', 'extra' => true, 'can' => ['tic-admin', 'tic-gerencia']],
            ],
        ],
        'mesa' => [
            'name' => 'Mesa de servicios',
            'icon' => 'fas fa-headset',
            'color' => '#5B8A9A',
            'description' => 'Pide ayuda a TI y sigue tus casos; el equipo los atiende con sus tiempos de respuesta.',
            'prefixes' => ['tic/pti/casos', 'tic/pti/mis-solicitudes', 'tic/pti/recurrentes', 'tic/pti/acceso', 'tic/solicitudes', 'tic/mesa'],
            'items' => [
                ['url' => 'tic/pti/casos/nuevo', 'label' => 'Pedir ayuda', 'icon' => 'fas fa-circle-plus', 'section' => 'operacion',
                    'description' => 'Soporte, accesos, equipos o un desarrollo nuevo.', 'primary' => true,
                    'extra' => true, 'can' => ['tic-solicitar', 'tic-admin', 'tic-gestionar']],
                ['url' => 'tic/pti/mis-solicitudes', 'label' => 'Mis solicitudes', 'icon' => 'fas fa-inbox', 'section' => 'operacion',
                    'description' => 'Lo que he pedido a TI y su estado.', 'extra' => true, 'can' => ['tic-solicitar']],
                ['url' => 'tic/pti/casos', 'label' => 'Casos de soporte', 'icon' => 'fas fa-life-ring', 'section' => 'operacion',
                    'description' => 'Casos por línea de soporte, prioridad, responsable y tiempos (incluye ingresos y retiros de usuarios).',
                    'extra' => true, 'can' => ['tic-admin', 'tic-gestionar', 'tic-gerencia']],
                ['url' => 'tic/pti/recurrentes', 'label' => 'Problemas recurrentes', 'icon' => 'fas fa-repeat', 'section' => 'operacion',
                    'description' => 'Lo que se repite: usuarios, equipos y problemas de fondo.', 'extra' => true, 'can' => ['tic-admin', 'tic-gestionar', 'tic-gerencia']],
            ],
        ],
        'proyectos' => [
            'name' => 'Proyectos',
            'icon' => 'fas fa-diagram-project',
            'color' => '#4F7D8D',
            'description' => 'Portafolio de proyectos y desarrollos: tareas, capacidad del equipo, requerimientos y retorno.',
            'prefixes' => ['tic/pti/proyectos', 'tic/pti/tareas', 'tic/pti/desarrollo', 'tic/pti/requerimientos', 'tic/proyectos', 'tic/tareas'],
            'items' => [
                ['url' => 'tic/pti/proyectos', 'label' => 'Portafolio', 'icon' => 'fas fa-diagram-project', 'section' => 'operacion',
                    'description' => 'Proyectos por estado, avance y retorno (ROI).', 'extra' => true, 'can' => ['tic-admin', 'tic-gestionar', 'tic-gerencia']],
                ['url' => 'tic/pti/tareas', 'label' => 'Tablero de tareas', 'icon' => 'fas fa-table-columns', 'section' => 'operacion',
                    'description' => 'Tareas de todos los proyectos por estado.', 'extra' => true, 'can' => ['tic-admin', 'tic-gestionar', 'tic-gerencia']],
                ['url' => 'tic/pti/desarrollo', 'label' => 'Desarrollo', 'icon' => 'fas fa-code', 'section' => 'operacion',
                    'description' => 'Capacidad, riesgo y cronograma del equipo de desarrollo.', 'extra' => true, 'can' => ['tic-admin', 'tic-gestionar', 'tic-gerencia']],
                ['url' => 'tic/pti/requerimientos/cargar', 'label' => 'Cargar requerimientos', 'icon' => 'fas fa-file-import', 'section' => 'operacion',
                    'description' => 'Carga los requerimientos de un proyecto desde la plantilla .xlsx.', 'extra' => true, 'can' => ['tic-admin', 'tic-gestionar']],
            ],
        ],
        'infraestructura' => [
            'name' => 'Infraestructura',
            'icon' => 'fas fa-server',
            'color' => '#477584',
            'description' => 'Inventario de equipos de cómputo y comunicaciones, mantenimientos y actas de entrega.',
            'prefixes' => ['tecnologia/inventario', 'tecnologia/equipo', 'infraestructura'],
            'items' => [
                ['url' => 'tecnologia/inventario', 'label' => 'Inventario de equipos', 'icon' => 'fas fa-laptop', 'section' => 'operacion',
                    'description' => 'Computadores, celulares, impresoras y red con su ficha, responsable y QR.', 'extra' => true, 'can' => ['infra-ver', 'infra-gestionar']],
                ['url' => 'tecnologia/inventario/mantenimientos', 'label' => 'Mantenimientos', 'icon' => 'fas fa-screwdriver-wrench', 'section' => 'operacion',
                    'description' => 'Plan de mantenimiento preventivo y sus actas.', 'extra' => true, 'can' => ['infra-ver', 'infra-gestionar']],
                ['url' => 'infraestructura/actas', 'label' => 'Actas de entrega', 'icon' => 'fas fa-file-signature', 'section' => 'operacion',
                    'description' => 'Entregas, devoluciones y bajas con su acta en PDF.', 'extra' => true, 'can' => ['infra-ver', 'infra-gestionar']],
                ['url' => 'infraestructura/actas/nueva', 'label' => 'Nueva acta', 'icon' => 'fas fa-circle-plus', 'section' => 'operacion',
                    'description' => 'Entrega o recibe equipos con firma.', 'primary' => true, 'extra' => true, 'can' => ['infra-gestionar']],
            ],
        ],
        'gestion-ti' => [
            'name' => 'Gestión del área',
            'icon' => 'fas fa-folder-tree',
            'color' => '#6A97A6',
            'description' => 'Documentos de calidad, manuales y guías, presupuesto, facturas y encuesta de satisfacción.',
            'prefixes' => ['tic/pti/documentos', 'tic/pti/presupuesto', 'tic/pti/facturas', 'tic/pti/encuesta', 'tic/conocimiento'],
            'items' => [
                ['url' => 'tic/pti/documentos', 'label' => 'Documentos', 'icon' => 'fas fa-folder-open', 'section' => 'operacion',
                    'description' => 'Documentos de calidad del área, versionados en OpForce.', 'extra' => true, 'can' => ['tic-admin', 'tic-gestionar', 'tic-gerencia']],
                ['url' => 'tic/conocimiento', 'label' => 'Manuales y guías', 'icon' => 'fas fa-book-open', 'section' => 'operacion',
                    'description' => 'Manuales, instructivos y preguntas frecuentes de cada proceso.', 'extra' => true, 'can' => ['tic-solicitar', 'tic-gestionar', 'tic-admin']],
                ['url' => 'tic/pti/presupuesto', 'label' => 'Presupuesto', 'icon' => 'fas fa-sack-dollar', 'section' => 'documentos',
                    'description' => 'Presupuesto del área y su ejecución.', 'extra' => true, 'can' => ['tic-admin', 'tic-gerencia']],
                ['url' => 'tic/pti/facturas', 'label' => 'Facturas', 'icon' => 'fas fa-file-invoice-dollar', 'section' => 'documentos',
                    'description' => 'Facturas de proveedores de TI.', 'extra' => true, 'can' => ['tic-admin', 'tic-gerencia']],
                ['url' => 'tic/pti/encuesta', 'label' => 'Encuesta de sistemas', 'icon' => 'fas fa-square-poll-vertical', 'section' => 'otros',
                    'description' => 'Encuesta trimestral de satisfacción.', 'extra' => true, 'can' => ['tic-admin', 'tic-gerencia']],
            ],
        ],
        'ti-administracion' => [
            'name' => 'Administración TI',
            'icon' => 'fas fa-user-gear',
            'color' => '#3F6E7D',
            'description' => 'Usuarios y roles de TI, configuración, catálogos y automatizaciones.',
            'prefixes' => ['tic/pti/administracion', 'tic/categorias'],
            'hub' => false,
            'items' => [
                ['url' => 'tic/pti/administracion', 'label' => 'Administración', 'icon' => 'fas fa-user-gear', 'section' => 'catalogos',
                    'description' => 'Usuarios y roles, configuración, catálogos y automatizaciones.', 'extra' => true, 'can' => ['tic-admin']],
            ],
        ],
        'contabilidad' => [
            'name' => 'Contabilidad',
            'icon' => 'fas fa-calculator',
            'color' => '#3E7A66',
            'description' => 'Causaciones, cuentas por pagar y cobrar, conciliaciones y cierres.',
            'soon' => true,
            'items' => [],
        ],
        'documental' => [
            'name' => 'Gestión Documental',
            'icon' => 'fas fa-folder-tree',
            'color' => '#4F5E64',
            'description' => 'Entregas, actas y documentos de la empresa con control de versiones.',
            'soon' => true,
            'items' => [],
        ],

        /* ======================= GESTIÓN FINANCIERA ======================== */

        'tesoreria' => [
            'name' => 'Tesorería',
            'icon' => 'fas fa-sack-dollar',
            'color' => '#2F6F5E',
            'description' => 'Ingresos vs. costos desde el auxiliar contable: P&G mensual, clientes, contratos, proyectos, proyección y reportes.',
            'prefixes' => ['tesoreria'],
            'items' => [
                ['url' => 'tesoreria/tablero', 'label' => 'Tablero ejecutivo', 'icon' => 'fas fa-chart-pie', 'section' => 'panel',
                    'description' => 'P&G, márgenes por cliente, contrato y proyecto, y proyección del año.', 'extra' => true, 'can' => ['fin-ver'], 'primary' => true],
                ['url' => 'tesoreria/resultados', 'label' => 'Resultados por compañía', 'icon' => 'fas fa-chart-column', 'section' => 'panel',
                    'description' => 'Utilidad bruta, operacional y neta por mes, márgenes, centros de costo y cliente principal (antes Dashboard Anfibia).', 'extra' => true, 'can' => ['fin-ver']],
                ['url' => 'tesoreria/reportes', 'label' => 'Reportes', 'icon' => 'fas fa-table-cells', 'section' => 'panel',
                    'description' => 'Tablas dinámicas y gráficas propias, guardadas y compartidas.', 'extra' => true, 'can' => ['fin-ver', 'fin-reportes']],
                ['url' => 'tesoreria/cargas', 'label' => 'Cargar información', 'icon' => 'fas fa-file-arrow-up', 'section' => 'operacion',
                    'description' => 'Sube el auxiliar contable de SAP (Excel o CSV) y revisa el historial de cargas.', 'extra' => true, 'can' => ['fin-cargar']],
                ['url' => 'tesoreria/cuentas', 'label' => 'Plan de cuentas', 'icon' => 'fas fa-list-ol', 'section' => 'catalogos',
                    'description' => 'Cuenta contable → Grupo 1..4 (antes hoja PARAMETROS).', 'extra' => true, 'can' => ['fin-cargar']],
            ],
        ],

        'informes' => [
            'name' => 'Informe gerencial',
            'icon' => 'fas fa-chart-line',
            'color' => '#3D5A80',
            'description' => 'Estados financieros por empresa y corte: KPIs, puente de utilidad, márgenes frente al gremio, indicadores y lectura del CFO.',
            'prefixes' => ['informes'],
            'items' => [
                ['url' => 'informes', 'label' => 'Informe gerencial', 'icon' => 'fas fa-chart-line', 'section' => 'panel',
                    'description' => 'ERI, situación financiera, indicadores, evolución mensual, unidades, clientes y recomendaciones.', 'extra' => true, 'can' => ['fin-ver', 'fin-informes'], 'primary' => true],
                ['url' => 'informes#cargar', 'label' => 'Cargar informe', 'icon' => 'fas fa-file-arrow-up', 'section' => 'operacion',
                    'description' => 'Sube el Excel del corte con la plantilla (ERI, ESF, indicadores, mensual, detalle).', 'extra' => true, 'can' => ['fin-informes']],
            ],
        ],
        'cartera' => [
            'name' => 'Cartera',
            'icon' => 'fas fa-hand-holding-dollar',
            'color' => '#2F6F5E',
            'description' => 'Cartera de clientes: antigüedad, riesgo, gestión de cobro, notas crédito y estados de cuenta en Excel, PDF y correo.',
            'prefixes' => ['cartera'],
            'items' => [
                ['url' => 'cartera', 'label' => 'Dashboard de cartera', 'icon' => 'fas fa-chart-pie', 'section' => 'panel',
                    'description' => 'Resumen, antigüedad, cartera por cliente, facturas, notas crédito, gestión de cobro e indicadores.', 'extra' => true, 'can' => ['fin-ver', 'fin-cartera'], 'primary' => true],
                ['url' => 'cartera#gestion', 'label' => 'Gestión de cobro', 'icon' => 'fas fa-list-check', 'section' => 'operacion',
                    'description' => 'Clientes priorizados por nivel de riesgo con la acción que toca.', 'extra' => true, 'can' => ['fin-ver', 'fin-cartera']],
                ['url' => 'cartera#facturas', 'label' => 'Estado de pago de facturas', 'icon' => 'fas fa-file-invoice-dollar', 'section' => 'operacion',
                    'description' => 'Registra si cada factura está pagada, parcial o con NC, con observaciones.', 'extra' => true, 'can' => ['fin-cartera']],
                ['url' => 'cartera/cortes', 'label' => 'Subir corte de cartera', 'icon' => 'fas fa-file-arrow-up', 'section' => 'operacion',
                    'description' => 'Sube el Excel de cartera de SAP (hoja Cartera) y consulta los cortes anteriores.', 'extra' => true, 'can' => ['fin-cartera']],
            ],
        ],

        /* ========================== GESTIÓN HUMANA =========================== */

        'personal' => [
            'name' => 'Personal',
            'icon' => 'fas fa-id-card',
            'color' => '#B0687E',
            'description' => 'Empleados, cargos, grupos, turnos, periodos de nómina y documentos del personal.',
            'prefixes' => ['cnfg-organizacionales'],
            'items' => [
                ['url' => 'cnfg-organizacionales/terceros', 'label' => 'Empleados y terceros', 'icon' => 'fas fa-id-card', 'section' => 'operacion', 'primary' => true],
                ['url' => 'cnfg-organizacionales/tarifasterceros', 'label' => 'Tarifas de empleados', 'icon' => 'fas fa-money-bill-wave', 'section' => 'operacion'],
                ['url' => 'cnfg-organizacionales/documentos', 'label' => 'Documentos', 'icon' => 'fas fa-folder-open', 'section' => 'operacion'],
                ['url' => 'cnfg-organizacionales/cargos', 'label' => 'Cargos', 'icon' => 'fas fa-user-tie', 'section' => 'catalogos'],
                ['url' => 'cnfg-organizacionales/grupos', 'label' => 'Grupos', 'icon' => 'fas fa-users', 'section' => 'catalogos'],
                ['url' => 'cnfg-organizacionales/turnos', 'label' => 'Turnos', 'icon' => 'fas fa-clock', 'section' => 'catalogos'],
                ['url' => 'cnfg-organizacionales/periodos', 'label' => 'Meses', 'icon' => 'fas fa-calendar-days', 'section' => 'catalogos'],
                ['url' => 'cnfg-organizacionales/periodosnominas', 'label' => 'Periodos de nómina', 'icon' => 'fas fa-calendar-check', 'section' => 'catalogos'],
            ],
        ],

        'tramites' => [
            'name' => 'Trámites',
            'icon' => 'fas fa-stamp',
            'color' => '#9A5A70',
            'description' => 'Solicitudes internas con flujo de aprobación: incapacidades, anticipos, inspecciones…',
            'prefixes' => ['workflows'],
            'items' => [
                ['url' => 'workflows/tramitesradicados', 'label' => 'Radicados', 'icon' => 'fas fa-inbox', 'section' => 'operacion',
                    'description' => 'Radica y sigue el estado de tus solicitudes.', 'primary' => true],
                ['url' => 'workflows/tramites', 'label' => 'Tipos de trámite', 'icon' => 'fas fa-diagram-project', 'section' => 'catalogos'],
                ['url' => 'workflows/tramitesfases', 'label' => 'Fases', 'icon' => 'fas fa-bars-staggered', 'section' => 'catalogos'],
                ['url' => 'workflows/tramitescampos', 'label' => 'Campos', 'icon' => 'fas fa-i-cursor', 'section' => 'catalogos'],
                ['url' => 'workflows/tramitesautorizadores', 'label' => 'Autorizadores', 'icon' => 'fas fa-user-shield', 'section' => 'catalogos'],
                ['url' => 'workflows/tramitesdatos', 'label' => 'Datos', 'icon' => 'fas fa-database', 'section' => 'catalogos'],
            ],
        ],

        'solicitudes-ti' => [
            'name' => 'Solicitudes a TI',
            'icon' => 'fas fa-user-gear',
            'color' => '#B0687E',
            'description' => 'Pide a TI crear el usuario de quien ingresa, reemplazar a alguien o inactivar a quien se retira.',
            'prefixes' => ['gestion-humana/solicitudes-ti'],
            'items' => [
                ['url' => 'gestion-humana/solicitudes-ti/ingreso', 'label' => 'Solicitar usuario', 'icon' => 'fas fa-user-plus', 'section' => 'operacion',
                    'description' => 'Pide a TI usuario, equipo y correo para quien ingresa (reemplazo o cargo nuevo).', 'primary' => true,
                    'extra' => true, 'can' => ['gh-solicitudes-ti-crear']],
                ['url' => 'gestion-humana/solicitudes-ti/retiro', 'label' => 'Inactivar usuario', 'icon' => 'fas fa-user-slash', 'section' => 'operacion',
                    'description' => 'Pide a TI inactivar las cuentas de quien se retira.', 'extra' => true, 'can' => ['gh-solicitudes-ti-crear']],
                ['url' => 'gestion-humana/solicitudes-ti', 'label' => 'Solicitudes a TI', 'icon' => 'fas fa-list-check', 'section' => 'operacion',
                    'description' => 'Estado de las solicitudes de usuario enviadas a TI.', 'extra' => true, 'can' => ['gh-solicitudes-ti-crear']],
            ],
        ],

        'sst' => [
            'name' => 'Seguridad y Salud',
            'icon' => 'fas fa-helmet-safety',
            'color' => '#A0576B',
            'description' => 'Inspecciones, accidentes, capacitaciones y entregas de EPP.',
            'soon' => true,
            'items' => [],
        ],

        /* ============================= ANALÍTICA ============================= */

        'indicadores' => [
            'name' => 'Centro de Indicadores',
            'icon' => 'fas fa-gauge-high',
            'color' => '#3D5A80',
            'description' => 'Cómo nos va en toda la empresa: metas, semáforo, hallazgos y modo presentación.',
            'hub' => false,
            'items' => [
                ['url' => 'indicadores', 'label' => 'Tablero ejecutivo', 'icon' => 'fas fa-gauge-high', 'section' => 'panel',
                    'description' => 'Indicadores clave de todas las áreas.',
                    'extra' => true, 'can' => ['app-dashboard', 'indicadores-ver']],
                ['url' => 'indicadores/cuadro', 'label' => 'Cuadro de mando', 'icon' => 'fas fa-scale-balanced', 'section' => 'panel',
                    'description' => 'Indicadores de todas las áreas contra su meta, qué decidir, bitácora y Excel.',
                    'extra' => true, 'can' => ['app-dashboard', 'indicadores-ver']],
                ['url' => 'indicadores/presentar', 'label' => 'Modo presentación', 'icon' => 'fas fa-person-chalkboard', 'section' => 'panel',
                    'description' => 'Diapositivas listas para el comité.',
                    'extra' => true, 'can' => ['app-dashboard', 'indicadores-ver']],
            ],
        ],

        'reportes' => [
            'name' => 'Reportes',
            'icon' => 'fas fa-file-excel',
            'color' => '#4A6890',
            'description' => 'Reportes y exportaciones de todas las áreas.',
            'prefixes' => ['reportes'],
            'hub' => false,
            'items' => [
                ['url' => 'reportes', 'label' => 'Centro de reportes', 'icon' => 'fas fa-file-excel', 'section' => 'operacion',
                    'description' => 'Genera y descarga reportes.'],
                ['url' => 'reportes/admin', 'label' => 'Administrar reportes', 'icon' => 'fas fa-gears', 'section' => 'catalogos'],
            ],
        ],

        /* ============================== SISTEMA ============================== */

        'organizacion' => [
            'name' => 'Datos maestros',
            'icon' => 'fas fa-database',
            'color' => '#5E6E74',
            'description' => 'La información que comparten todos los procesos: empresas, gerencias, unidades de negocio, zonas y geografía.',
            'prefixes' => ['cnfg-geograficos', 'cnfg-parametrizaciones/zonas', 'cnfg-parametrizaciones/unidadesmedida'],
            'items' => [
                ['url' => 'cnfg-organizacionales/empleadores', 'label' => 'Empresas', 'icon' => 'fas fa-building', 'section' => 'operacion', 'primary' => true,
                    'description' => 'Empresas del grupo con su NIT y datos legales.'],
                ['url' => 'cnfg-organizacionales/gerencias', 'label' => 'Gerencias', 'icon' => 'fas fa-sitemap', 'section' => 'operacion'],
                ['url' => 'cnfg-organizacionales/unidadesnegocios', 'label' => 'Unidades de negocio', 'icon' => 'fas fa-briefcase', 'section' => 'operacion'],
                ['url' => 'cnfg-parametrizaciones/zonas', 'label' => 'Zonas', 'icon' => 'fas fa-map', 'section' => 'catalogos'],
                ['url' => 'cnfg-parametrizaciones/unidadesmedida', 'label' => 'Unidades de medida', 'icon' => 'fas fa-ruler', 'section' => 'catalogos'],
                ['url' => 'cnfg-geograficos/paises', 'label' => 'Países', 'icon' => 'fas fa-earth-americas', 'section' => 'catalogos'],
                ['url' => 'cnfg-geograficos/departamentos', 'label' => 'Departamentos', 'icon' => 'fas fa-map-location-dot', 'section' => 'catalogos'],
                ['url' => 'cnfg-geograficos/ciudades', 'label' => 'Ciudades', 'icon' => 'fas fa-city', 'section' => 'catalogos'],
            ],
        ],
        'admin' => [
            'name' => 'Seguridad y configuración',
            'icon' => 'fas fa-user-shield',
            'color' => '#4F5E64',
            'description' => 'Usuarios, roles, permisos, parámetros, listas y menú de la plataforma.',
            'prefixes' => ['auth', 'app'],
            'items' => [
                ['url' => 'auth/usuarios', 'label' => 'Usuarios', 'icon' => 'fas fa-user', 'section' => 'operacion', 'primary' => true],
                ['url' => 'auth/roles', 'label' => 'Roles', 'icon' => 'fas fa-user-tag', 'section' => 'operacion'],
                ['url' => 'auth/permisos', 'label' => 'Permisos', 'icon' => 'fas fa-key', 'section' => 'operacion'],
                ['url' => 'sistema/cargas-masivas', 'label' => 'Cargas masivas (Excel)', 'icon' => 'fas fa-file-arrow-up', 'section' => 'operacion',
                    'description' => 'Suba equipos, personas y más desde Excel: plantilla, revisión antes de guardar y archivo de errores.'],
                ['url' => 'app/upload', 'label' => 'Carga directa a tablas', 'icon' => 'fas fa-table', 'section' => 'operacion'],
                ['url' => 'app/parameters', 'label' => 'Parámetros del sistema', 'icon' => 'fas fa-sliders', 'section' => 'catalogos'],
                ['url' => 'app/parametrosgenerales', 'label' => 'Parámetros generales', 'icon' => 'fas fa-sliders', 'section' => 'catalogos'],
                ['url' => 'app/selectores', 'label' => 'Listas desplegables', 'icon' => 'fas fa-list', 'section' => 'catalogos'],
                ['url' => 'app/portales-clientes', 'label' => 'Portales de clientes', 'icon' => 'fas fa-handshake', 'section' => 'operacion',
                    'description' => 'Crea el portal de cada cliente y decide qué ve: áreas, prefacturas, facturas, contratos y tarifas.',
                    'extra' => true, 'can' => ['clientes-portales']],
                ['url' => 'app/menu', 'label' => 'Menú', 'icon' => 'fas fa-bars', 'section' => 'catalogos'],
                ['url' => 'app/employers', 'label' => 'Logos y membretes', 'icon' => 'fas fa-stamp', 'section' => 'catalogos',
                    'description' => 'Logo, membrete y firma de cada empresa para PDF y correos.'],
            ],
        ],

        /* ============================ MI ESPACIO ============================= */

        'mi-correo' => [
            'name' => 'Mi asistente de correo',
            'icon' => 'fas fa-envelope-open-text',
            'color' => '#B98900',
            'description' => 'Conecta tu Gmail y tu asistente te ordena la bandeja: qué te toca, qué esperas de otros y qué puedes archivar.',
            'hub' => false,
            'prefixes' => ['mi-correo'],
            'items' => [
                ['url' => 'mi-correo', 'label' => 'Mi correo', 'icon' => 'fas fa-inbox', 'section' => 'operacion', 'primary' => true,
                    'description' => 'Tu bandeja ordenada por tu asistente, con chat y borradores.', 'extra' => true, 'todos' => true],
            ],
        ],
    ],

    'fallback' => [
        'name' => 'Otros',
        'icon' => 'fas fa-ellipsis',
        'color' => '#4F5E64',
        'description' => 'Opciones del menú que aún no tienen un área asignada en config/areas.php.',
    ],
];

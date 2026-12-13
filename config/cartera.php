<?php

/*
| Gestión Financiera · Cartera (antes Config.gs del «Dashboard Cartera»).
| Si cambian los encabezados del Excel de SAP o los datos de la empresa, se ajustan aquí.
*/
return [

    // Hoja preferida del Excel; si no existe, se busca la que tenga los encabezados.
    'hoja' => 'Cartera',

    // Campo interno => encabezados aceptados (sin importar mayúsculas, tildes ni espacios).
    'columnas' => [
        'codigo' => ['Código SN', 'Codigo SN', 'Código', 'Cliente'],
        'nombre' => ['Nombre SN', 'Nombre', 'Razón Social', 'Razon Social'],
        'tipoDoc' => ['Tipo Doc', 'TipoDoc', 'Tipo Documento'],
        'referencia' => ['No referencia', 'No. referencia', 'Referencia', 'Documento', 'N referencia'],
        'comentario' => ['Comentario SAP', 'Comentario', 'Comentarios', 'Observación', 'Observacion'],
        'fContab' => ['Fecha Contabilización', 'Fecha Contabilizacion', 'Fecha Contab', 'Fecha Documento', 'F. contabilizacion'],
        'fVenc' => ['Fecha Vencimiento', 'Vencimiento', 'Fecha Venc', 'F. vencimiento'],
        'total' => ['total cartera', 'Total Cartera', 'Total'],
        'sinVencer' => ['Sin Vencer', 'SinVencer', 'Corriente'],
        'd030' => ['0-30', '0 - 30', '1-30'],
        'd3160' => ['31-60', '31 - 60'],
        'd6190' => ['61-90', '61 - 90'],
        'd91120' => ['91-120', '91 - 120'],
        'mas120' => ['mas 120', 'más 120', '+120', '> 120', '>120', 'mas de 120', 'Mas 120'],
    ],

    // Columnas que pueden faltar. El total de cada documento se calcula SIEMPRE como Sin vencer + todos los tramos
    // (igual que el dashboard de Affine): así sirve si el Excel trae «total cartera» o «Saldo Vencido».
    // La columna de total solo se usa si el documento no trae valores por tramo.
    'opcionales' => ['total', 'comentario', 'tipoDoc', 'fContab'],

    // Empresas: cada una tiene su cartera, sus cortes y sus estados de pago. Sus datos salen en los estados de cuenta.
    'empresas' => [
        'proservis' => [
            'nombre' => 'Proservis Temporales',
            'razonSocial' => 'PROSERVIS TEMPORALES S.A.S.', 'nit' => '800.020.719-4', 'ciudad' => 'Cali, Valle del Cauca - Colombia',
            'email' => 'auxiliar.tesoreria2@proservis.com.co', 'telefono' => '316 4823783', 'contacto' => null,
        ],
        'siamo' => [
            'nombre' => 'Siamo Servicios',
            'razonSocial' => 'SIAMO SERVICIOS S.A.S.', 'nit' => '800.155.500-9', 'ciudad' => 'Cali, Valle del Cauca - Colombia',
            'email' => 'auxiliar.tesoreria2@proservis.com.co', 'telefono' => '316 482 3783', 'contacto' => 'Tania Palacios - Analista de Cartera',
        ],
        'affine' => [
            'nombre' => 'Affine',
            'razonSocial' => 'AFFINE S.A.S.', 'nit' => '901.842.331-4', 'ciudad' => 'Cali, Valle del Cauca - Colombia',
            'email' => 'cartera@affine.com.co', 'telefono' => '300 000 0000', 'contacto' => null,
        ],
    ],
    'empresa_defecto' => 'proservis',

    // DSO estimado: ventana de días de facturación y meta del sector.
    'dso_ventana_dias' => 45,
    'dso_meta_dias' => 30,

    // Límite del archivo subido (MB).
    'max_mb' => 20,

    // Auditoría 2026-12: envío del estado de cuenta por correo. El Excel de SAP no trae el correo del cliente;
    // si CARTERA_CORREO_DOMINIOS (dominios separados por coma) tiene valores, solo se envía a esos dominios y a
    // los de los correos de las empresas de arriba. Vacío = cualquier dominio (cada envío queda en el log de seguridad).
    'correo_dominios' => array_values(array_filter(array_map('trim', explode(',', (string) env('CARTERA_CORREO_DOMINIOS', ''))))),
    'correo_max_destinatarios' => 5,
];

<?php

/*
|--------------------------------------------------------------------------
| Conector SAP Business One (órdenes de compra)
|--------------------------------------------------------------------------
| Todo se configura con variables de entorno; no hay claves en el código.
| Ver docs/integraciones/sap.md.
|
| SAP_DRIVER:
|   simulado        → no llama a SAP; genera un número de documento de prueba.
|   service_layer   → SAP Business One Service Layer (/b1s/v1).
|   http            → API propia de la empresa que recibe el mismo JSON.
*/

return [
    // Compatibilidad con la versión anterior del conector: SAP_KIND=real + SAP_URL equivale a SAP_DRIVER=http.
    'driver' => env('SAP_DRIVER', env('SAP_KIND') === 'real' && env('SAP_URL') ? 'http' : 'simulado'),

    // Envío por cola (recomendado en producción). Si es falso se envía en la misma petición.
    'cola' => (bool) env('SAP_COLA', false),
    'intentos' => (int) env('SAP_INTENTOS', 3),
    'timeout' => (int) env('SAP_TIMEOUT', 30),
    'verificar_ssl' => (bool) env('SAP_VERIFICAR_SSL', true),

    'service_layer' => [
        'url' => rtrim((string) env('SAP_SL_URL', ''), '/'),            // https://servidor:50000/b1s/v1
        'company_db' => env('SAP_SL_COMPANY_DB'),
        'usuario' => env('SAP_SL_USUARIO'),
        'clave' => env('SAP_SL_CLAVE'),
        // Base de datos SAP por empresa de EcoGestion: "EMPL_ID=BASE;EMPL_ID=BASE"
        'empresas' => collect(explode(';', (string) env('SAP_SL_EMPRESAS', '')))->filter()
            ->mapWithKeys(fn ($par) => [trim(explode('=', $par)[0]) => trim(explode('=', $par)[1] ?? '')])->all(),
    ],

    'http' => [
        'url' => env('SAP_HTTP_URL', env('SAP_URL')),                     // https://api.empresa.com/sap/ordenes-compra
        'token' => env('SAP_HTTP_TOKEN', env('SAP_TOKEN')),               // se envía como Authorization: Bearer
        // b1 = documento PurchaseOrders (CardCode, DocumentLines…); plano = formato simple de la versión anterior
        'formato' => env('SAP_HTTP_FORMATO', env('SAP_KIND') === 'real' ? 'plano' : 'b1'),
        'cabecera_clave' => env('SAP_HTTP_HEADER'),                       // o como cabecera propia (p. ej. X-Api-Key)
        // Dónde viene el número del documento en la respuesta JSON (notación con puntos)
        'respuesta_docentry' => env('SAP_HTTP_RESP_DOCENTRY', 'DocEntry'),
        'respuesta_docnum' => env('SAP_HTTP_RESP_DOCNUM', 'DocNum'),
    ],

    // Cómo se arma el documento
    'documento' => [
        // items: cada línea con su ItemCode del catálogo; servicios: por descripción y cuenta contable;
        // auto: items si todas las líneas tienen código, si no servicios.
        'tipo' => env('SAP_TIPO_DOCUMENTO', 'auto'),
        // Código del proveedor (CardCode). {nit} = NIT sin dígito de verificación.
        'socio' => env('SAP_CARDCODE', 'P{nit}'),
        // Buscar el CardCode en SAP por NIT (FederalTaxID) antes de enviar (solo service_layer).
        'buscar_socio_por_nit' => (bool) env('SAP_BUSCAR_SOCIO', true),
        'dias_entrega' => (int) env('SAP_DIAS_ENTREGA', 8),
        'bodega' => env('SAP_BODEGA'),                                    // WarehouseCode por defecto (opcional)
        'codigo_otro' => 'OTRO',                                          // código de ítems que no están en el catálogo
        // Dimensiones (normas de reparto) por línea → columna del ítem de la solicitud
        'dimensiones' => [
            'CostingCode' => 'SITE_UNIDADNEGOCIO',
            'CostingCode2' => 'SITE_CLIENTE',
            'CostingCode3' => 'SITE_CONTRATO',
            'CostingCode4' => 'SITE_SUCURSAL',
            'CostingCode5' => 'SITE_CIUDAD',
        ],
        'proyecto' => 'SITE_PROYECTO',
        'cuenta' => 'SITE_CUENTAMAYOR',
        'impuesto' => 'SITE_INDICADORIMPUESTOS',
    ],
];

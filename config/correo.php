<?php

/*
|--------------------------------------------------------------------------
| EcoGestion · Mi asistente de correo (módulo Plataforma / Correo)
|--------------------------------------------------------------------------
| Cada persona conecta SU Gmail con Google (OAuth directo, sin intermediarios) y su asistente
| le ordena la bandeja: Te toca · Esperando · Leer luego · Para archivar. Lo que decide se refleja
| en Gmail con etiquetas «Mi Asistente/…». El chat y los borradores usan Gemini en el servidor.
|
| Puesta en marcha (una sola vez, el administrador): docs/modulos/asistente-correo.md
*/

return [
    // Proyecto de Google Cloud con la Gmail API habilitada → Credenciales → ID de cliente OAuth (aplicación web)
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        // Debe estar registrada tal cual en «URIs de redireccionamiento autorizados»
        'redirect' => env('GOOGLE_REDIRECT_URI', rtrim((string) env('APP_URL'), '/').'/mi-correo/google/callback'),
        'scopes' => [
            'openid', 'email', 'profile',
            'https://www.googleapis.com/auth/gmail.modify', // leer, etiquetar y archivar
            'https://www.googleapis.com/auth/gmail.send',   // responder y reenviar
            'https://www.googleapis.com/auth/calendar.events', // ver la agenda y agregar eventos (opcional)
        ],
        // Sin estos el asistente no funciona; Calendar es opcional (si no lo acepta, solo se oculta la agenda de Google).
        'requeridos' => [
            'https://www.googleapis.com/auth/gmail.modify',
            'https://www.googleapis.com/auth/gmail.send',
        ],
        'calendario' => 'https://www.googleapis.com/auth/calendar.events',
    ],

    // Avisos (campana de EcoGestion y notificaciones de escritorio): cada cuánto se recalculan por persona.
    'avisos' => [
        'cache_segundos' => (int) env('CORREO_AVISOS_CACHE', 90),
        'consulta_nuevos' => 'is:unread in:inbox newer_than:2d -category:promotions -category:social -category:updates -category:forums',
    ],

    // Dominios que pueden conectar su correo (vacío = cualquiera). Ej.: proservis.com.co,siamoservicios.com
    'dominios' => array_values(array_filter(array_map('trim', explode(',', (string) env('CORREO_DOMINIOS', ''))))),

    // Qué se trae de Gmail: la bandeja + lo enviado (para saber quién no responde) + lo que el
    // asistente sacó de la bandeja pero sigue vivo (Esperando / Leer luego).
    'consulta' => env('CORREO_CONSULTA', 'newer_than:45d (in:inbox OR in:sent OR label:mi-asistente-esperando OR label:mi-asistente-leer-luego)'),
    'maximo' => (int) env('CORREO_MAXIMO', 60),

    // Prefijo de las etiquetas que el asistente crea en Gmail
    'prefijo' => 'Mi Asistente/',

    // IA (chat y borradores). La clave nunca sale del servidor.
    'gemini' => [
        'api_key' => env('GEMINI_API_KEY'),
        'modelo' => env('GEMINI_MODEL', 'gemini-2.5-flash'),
        'alternos' => ['gemini-2.5-flash', 'gemini-flash-latest', 'gemini-2.0-flash', 'gemini-2.5-flash-lite'],
    ],
];

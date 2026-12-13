<?php

/*
| EcoGestion · Seguridad de la plataforma
| Cabeceras (App\Http\Middleware\CabecerasSeguridad), subidas (ValidarArchivosSubidos), registro y
| vigilancia (RegistroSeguridad), límites y autenticación (App\Providers\SeguridadServiceProvider).
| Revisión: php artisan seguridad:revisar
*/

return [
    // Enlaces de la app siempre con https:// (en producción o si APP_URL es https)
    'forzar_https' => env('SEGURIDAD_FORZAR_HTTPS', str_starts_with((string) env('APP_URL', ''), 'https://')),

    // Política de contenido (CSP): «reportar» (mide sin bloquear) o «exigir» (bloquea)
    'csp' => env('SEGURIDAD_CSP', 'reportar'),

    'limites' => [
        // Peticiones por minuto por usuario (o por IP si no ha entrado)
        'web_por_minuto' => (int) env('SEGURIDAD_LIMITE_WEB', 600),
    ],

    'subidas' => [
        // Tamaño máximo de cualquier archivo subido (MB); php-uploads.ini permite 32 MB
        'max_mb' => (int) env('SEGURIDAD_SUBIDA_MAX_MB', 32),
    ],

    // Eventos sospechosos de una misma IP en 10 minutos para disparar una alerta
    'alerta_umbral' => (int) env('SEGURIDAD_ALERTA_UMBRAL', 25),
    // Correo(s) separados por coma que reciben las alertas (vacío = solo el registro)
    'alerta_correo' => env('SEGURIDAD_ALERTA_CORREO'),

    // Auditoría 2026-12: días de vida de una contraseña antes de pedir cambiarla (0 = no caduca)
    'contrasena_dias' => (int) env('SEGURIDAD_CONTRASENA_DIAS', 0),

    // Auditoría 2026-12: Sistema › Carga de datos (UploadDataControlador). Las tablas de seguridad están
    // siempre bloqueadas; si esta lista (separada por comas) no está vacía, solo se aceptan esas tablas.
    'carga_datos' => [
        'tablas_permitidas' => array_values(array_filter(array_map('trim', explode(',', (string) env('SEGURIDAD_CARGA_TABLAS', ''))))),
    ],
];

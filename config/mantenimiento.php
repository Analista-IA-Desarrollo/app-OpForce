<?php

/*
| Ajustes del módulo de Mantenimiento (Administrativa). Valores por defecto razonables;
| se pueden cambiar por .env sin tocar código.
*/
return [
    // Retroceso tolerado frente a la lectura anterior antes de descartar la nueva.
    'tolerancia_retroceso' => [
        'HORAS' => (float) env('MTTO_TOLERANCIA_HORAS', 1),
        'KM' => (float) env('MTTO_TOLERANCIA_KM', 20),
    ],
    // Uso máximo creíble por día; un salto mayor queda en ADVERTENCIA (retenida) hasta que alguien la confirme.
    'uso_maximo_dia' => [
        'HORAS' => (float) env('MTTO_MAX_HORAS_DIA', 24),
        'KM' => (float) env('MTTO_MAX_KM_DIA', 1500),
    ],
    // Margen adicional para el salto (lecturas del mismo día, relojes desfasados).
    'holgura_salto' => [
        'HORAS' => (float) env('MTTO_HOLGURA_HORAS', 24),
        'KM' => (float) env('MTTO_HOLGURA_KM', 1500),
    ],
    // Ventana de lecturas para el promedio de uso diario (estimar la fecha de vencimiento).
    'dias_promedio_uso' => (int) env('MTTO_DIAS_PROMEDIO', 90),
    // Antelación para «Próximo» cuando la rutina no la define: porcentaje del intervalo.
    'aviso_porcentaje' => (float) env('MTTO_AVISO_PORCENTAJE', 10),
    // Correo diario: copia a estas direcciones además de los responsables (separadas por coma).
    'correo_copia' => array_filter(array_map('trim', explode(',', (string) env('MTTO_CORREO_COPIA', '')))),
    // Zona horaria de la programación.
    'zona' => 'America/Bogota',
];

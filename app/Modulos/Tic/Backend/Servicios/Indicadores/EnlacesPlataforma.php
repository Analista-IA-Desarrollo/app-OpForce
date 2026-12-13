<?php

namespace App\Modulos\Tic\Backend\Servicios\Indicadores;

use Illuminate\Support\Facades\Route;

/**
 * Enlaces de las pantallas de indicadores, resumen y ejecutivo hacia casos, proyectos y tareas de la Plataforma TI.
 * Nunca falla: si la ruta no existe devuelve null y la vista no enlaza.
 */
final class EnlacesPlataforma
{
    private const CANDIDATAS = [
        'caso' => ['tic.pti.casos.show'],
        'casos' => ['tic.pti.casos.index'],
        'proyecto' => ['tic.pti.proyectos.show'],
        'proyectos' => ['tic.pti.proyectos.index'],
        'tareas' => ['tic.pti.tareas.index'],
    ];

    private static array $ruta = [];

    public static function ruta(string $tipo): ?string
    {
        if (! array_key_exists($tipo, self::$ruta)) {
            self::$ruta[$tipo] = null;
            foreach (self::CANDIDATAS[$tipo] ?? [] as $n) {
                if (Route::has($n)) {
                    self::$ruta[$tipo] = $n;
                    break;
                }
            }
        }

        return self::$ruta[$tipo];
    }

    /** Enlace a un registro (caso o proyecto) por su id de base; null si no hay pantalla o id. */
    public static function registro(string $tipo, mixed $id): ?string
    {
        $n = self::ruta($tipo);

        return $n && $id ? route($n, $id) : null;
    }

    /** Enlace a una lista (casos, proyectos, tareas) con filtros opcionales. */
    public static function lista(string $tipo, array $filtros = []): ?string
    {
        $n = self::ruta($tipo);

        return $n ? route($n, $filtros) : null;
    }
}

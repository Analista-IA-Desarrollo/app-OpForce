<?php

namespace App\Http\Middleware;

use Illuminate\Routing\Middleware\ValidateSignature as Middleware;

class ValidateSignature extends Middleware
{
    /**
     * The names of the query string parameters that should be ignored.
     *
     * @var array<int, string>
     */
    // Auditoría 2026-12: se quitó 'employee'. Lo añadía la plantilla de correo a enlaces ya firmados para
    // Prospecto (modelo que ya no existe; User::isEmployee siempre es false), así que ningún enlace legítimo lo lleva.
    protected $except = [
        // 'fbclid',
        // 'utm_campaign',
        // 'utm_content',
        // 'utm_medium',
        // 'utm_source',
        // 'utm_term',
    ];
}

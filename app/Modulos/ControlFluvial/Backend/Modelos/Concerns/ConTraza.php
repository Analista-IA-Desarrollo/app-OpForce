<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos\Concerns;

/**
 * Llena la traza (CREADOPOR / MODIFICADOPOR) con el usuario en sesión o «SISTEMA».
 * El modelo define TRAZA = prefijo de 4 letras; las fechas las pone Eloquent (CREATED_AT / UPDATED_AT).
 */
trait ConTraza
{
    protected static function bootConTraza(): void
    {
        static::creating(function ($m) {
            $m->{static::TRAZA.'_CREADOPOR'} ??= static::autor();
        });
        static::updating(function ($m) {
            $m->{static::TRAZA.'_MODIFICADOPOR'} = static::autor();
        });
    }

    public static function autor(): string
    {
        return auth()->user()->username ?? 'SISTEMA';
    }
}

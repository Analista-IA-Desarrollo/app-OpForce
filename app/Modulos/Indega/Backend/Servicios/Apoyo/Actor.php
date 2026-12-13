<?php

namespace App\Modulos\Indega\Backend\Servicios\Apoyo;

/**
 * Quién hace la acción (para la bitácora y los campos «por quién»): el usuario de OpForce en sesión.
 * El personal de piso también entra con su usuario de OpForce (creado al registrarlo).
 */
final class Actor
{
    public function __construct(public readonly ?string $usuario, public readonly string $nombre) {}

    public static function actual(): self
    {
        $u = auth()->user();

        return $u ? new self($u->username, (string) ($u->name ?: $u->username)) : new self(null, 'Sistema');
    }

    public static function sistema(): self
    {
        return new self(null, 'Sistema');
    }
}

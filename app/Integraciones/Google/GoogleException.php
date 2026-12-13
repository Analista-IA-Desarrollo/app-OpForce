<?php

namespace App\Integraciones\Google;

/** Error al hablar con Google. El código 401 significa que hay que volver a conectar la cuenta. */
class GoogleException extends \RuntimeException
{
    public function __construct(string $mensaje, int $codigo = 502)
    {
        parent::__construct($mensaje, $codigo);
    }
}

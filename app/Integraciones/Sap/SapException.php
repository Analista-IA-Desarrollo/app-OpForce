<?php

namespace App\Integraciones\Sap;

use RuntimeException;

/** Error al hablar con SAP. $reintentable indica si vale la pena volver a intentar (red, sesión, 5xx). */
class SapException extends RuntimeException
{
    public function __construct(string $mensaje, public readonly bool $reintentable = false, public readonly ?string $respuesta = null)
    {
        parent::__construct($mensaje);
    }
}

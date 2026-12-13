<?php

namespace App\Modulos\Correo\Backend\Servicios;

class GeminiExceptionServicio extends \RuntimeException
{
    public function __construct(string $mensaje, int $codigo = 502)
    {
        parent::__construct($mensaje, $codigo);
    }
}

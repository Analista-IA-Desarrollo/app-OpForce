<?php

namespace App\Modulos\{Modulo}\Backend\Servicios\General;

use App\Modulos\{Modulo}\Backend\Modelos\Ejemplo;

/** La lógica de negocio vive en servicios, no en controladores ni vistas. */
class EjemploServicio
{
    public function listar()
    {
        return Ejemplo::query()->latest()->get();
    }

    public function guardar(array $datos): Ejemplo
    {
        return Ejemplo::create($datos);
    }
}

<?php

namespace App\Modulos\{Modulo}\Backend\Controladores\General;

use App\Http\Controllers\Controller;
use App\Modulos\{Modulo}\Backend\Servicios\General\EjemploServicio;
use App\Modulos\{Modulo}\Backend\Validaciones\General\GuardarEjemploValidacion;

/** El controlador solo recibe, delega al servicio y responde. */
class EjemploControlador extends Controller
{
    public function __construct(private EjemploServicio $servicio) {}

    public function index()
    {
        return view('{modulo}::general.index', ['ejemplos' => $this->servicio->listar()]);
    }

    public function guardar(GuardarEjemploValidacion $validacion)
    {
        $this->servicio->guardar($validacion->validated());

        return redirect()->route('{modulo}.inicio.ver');
    }
}

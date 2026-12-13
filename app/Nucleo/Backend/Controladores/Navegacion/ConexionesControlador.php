<?php

namespace App\Nucleo\Backend\Controladores\Navegacion;

use App\Nucleo\Backend\Servicios\Navegacion\ConexionesServicio;
use Illuminate\Routing\Controller;

/** Mi espacio › Conexiones: la red de lo que pasa de un área a otra (config/conexiones.php). */
class ConexionesControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index()
    {
        return view('nucleo::navegacion.conexiones', ['red' => ConexionesServicio::red()]);
    }
}

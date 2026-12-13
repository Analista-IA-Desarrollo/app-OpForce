<?php

namespace App\Modulos\Tic\Backend\Controladores\Soporte;

use App\Modulos\Tic\Backend\Servicios\Soporte\ConsultaCasosServicio;
use Illuminate\Routing\Controller;

/**
 * Plataforma TI · Mis solicitudes (vSolicitante html:3105-3115): los casos que pidió la persona, por su usuario o por
 * su correo (TISO_SOLICITANTECORREO: importados y externos que entraron con código).
 */
class MisSolicitudesControlador extends Controller
{
    use AutorizaSoporte;

    public function index()
    {
        $cap = $this->capacidades();
        abort_unless($cap['solicitar'], 403, 'No tienes permiso para pedir soporte a TI.');
        $casos = ConsultaCasosServicio::mias(auth()->user());

        return view('tic::soporte.mis-solicitudes', ['casos' => $casos, 'cap' => $cap]);
    }
}

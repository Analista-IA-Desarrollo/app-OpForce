<?php

namespace App\Modulos\Tic\Backend\Eventos\Escuchas;

use App\Models\User;
use App\Modulos\Tic\Backend\Correos\AvisosMesaServicio;
use App\Modulos\Tic\Backend\Eventos\AdjuntosAgregados;
use App\Modulos\Tic\Backend\Eventos\CasoAsignado;
use App\Modulos\Tic\Backend\Eventos\CasoCerrado;
use App\Modulos\Tic\Backend\Eventos\CasoCreado;
use App\Modulos\Tic\Backend\Eventos\CasoEstadoCambiado;
use App\Modulos\Tic\Backend\Eventos\CasoReabierto;
use App\Modulos\Tic\Backend\Eventos\CasoResuelto;
use App\Modulos\Tic\Backend\Eventos\ComentarioAgregado;
use Illuminate\Events\Dispatcher;

/**
 * Correos de la mesa de ayuda colgados de los eventos de dominio (§4.1). Registrada en Proveedor/TicProveedor.php.
 * Respeta la configuración `notificaciones` (CorreoTiServicio) y manda los correos a la cola.
 */
class AvisosMesaEscucha
{
    protected function avisos(): AvisosMesaServicio
    {
        return new AvisosMesaServicio;
    }

    public function creado(CasoCreado $e): void
    {
        $this->avisos()->casoCreado($e->caso);
    }

    public function asignado(CasoAsignado $e): void
    {
        $this->avisos()->casoAsignado($e->caso, $e->autoMotivo);
    }

    public function resuelto(CasoResuelto $e): void
    {
        $this->avisos()->casoResuelto($e->caso);
    }

    public function cerrado(CasoCerrado $e): void
    {
        $this->avisos()->casoCerrado($e->caso, $e->quien);
    }

    public function reabierto(CasoReabierto $e): void
    {
        $this->avisos()->casoReabierto($e->caso, $e->motivo, $e->veces);
    }

    public function estado(CasoEstadoCambiado $e): void
    {
        $this->avisos()->cambioEstado($e->caso, $e->antes);
    }

    public function adjuntos(AdjuntosAgregados $e): void
    {
        $this->avisos()->adjuntos($e->caso, $e->nombres, (string) (User::query()->whereKey($e->actorId)->value('name') ?? 'Alguien'), $e->esSolicitante);
    }

    public function comentario(ComentarioAgregado $e): void
    {
        $this->avisos()->comentario($e->caso, $e->nota, $e->esSolicitante);
    }

    public function subscribe(Dispatcher $events): array
    {
        return [
            CasoCreado::class => 'creado', CasoAsignado::class => 'asignado', CasoResuelto::class => 'resuelto', CasoCerrado::class => 'cerrado',
            CasoReabierto::class => 'reabierto', CasoEstadoCambiado::class => 'estado', AdjuntosAgregados::class => 'adjuntos', ComentarioAgregado::class => 'comentario',
        ];
    }
}

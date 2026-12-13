<?php

namespace App\Modulos\Indega\Backend\Eventos;

use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Contracts\Events\ShouldDispatchAfterCommit;

/**
 * «Algo cambió en la operación de la bodega»: reemplaza a los onSnapshot de Firestore.
 * Viaja por Reverb al canal privado indega.bodega.{id}; las pantallas (panel, armador, supervisor)
 * piden el estado nuevo al recibirlo. Lleva poco: el tipo y los ids que cambiaron.
 */
class OperacionActualizada implements ShouldBroadcastNow, ShouldDispatchAfterCommit
{
    public function __construct(public int $bodega, public string $tipo, public array $datos = []) {}

    public function broadcastOn(): PrivateChannel
    {
        return new PrivateChannel('indega.bodega.'.$this->bodega);
    }

    public function broadcastAs(): string
    {
        return 'operacion';
    }

    public function broadcastWith(): array
    {
        return ['tipo' => $this->tipo, 'datos' => $this->datos, 'at' => (int) floor(microtime(true) * 1000)];
    }
}

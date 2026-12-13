<?php

namespace App\Modulos\Inventario\Backend\Trabajos;

/** Avisa que una entrada de inventario fue rechazada. */
class SendEmailInventarioRechazada extends NotificarEntradaInventario
{
    protected function estado(): string
    {
        return 'rechazada';
    }

    protected function asunto(int|string $id): string
    {
        return 'Entrada de Inventario '.$id.' rechazada';
    }

    protected function registro(int|string $id): string
    {
        return 'Entrada de Inventario '.$id.' rechazada';
    }
}

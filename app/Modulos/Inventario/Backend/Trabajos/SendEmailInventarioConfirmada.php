<?php

namespace App\Modulos\Inventario\Backend\Trabajos;

/** Avisa que una entrada de inventario fue confirmada. */
class SendEmailInventarioConfirmada extends NotificarEntradaInventario
{
    protected function estado(): string
    {
        return 'confirmada';
    }

    protected function asunto(int|string $id): string
    {
        return 'Entrada de Inventario '.$id.' confirmada';
    }

    protected function registro(int|string $id): string
    {
        return 'Entrada de Inventario '.$id.' confirmada';
    }
}

<?php

namespace App\Modulos\Inventario\Backend\Trabajos;

/** Avisa que una entrada de inventario fue rechazada. */
class SendEmailInventarioRechazada extends NotificarEntradaInventario
{
    protected function vista(): string
    {
        return 'nucleo.correos.info_entradainventario_rechazada';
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

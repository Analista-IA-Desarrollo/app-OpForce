<?php

namespace App\Modulos\Inventario\Backend\Trabajos;

/** Avisa que una entrada de inventario está lista para confirmar o rechazar. */
class SendEmailInventarioPorAutorizar extends NotificarEntradaInventario
{
    protected function estado(): string
    {
        return 'por_autorizar';
    }

    protected function asunto(int|string $id): string
    {
        return 'Entrada de Inventario '.$id.' lista para confirmar o rechazar';
    }

    protected function registro(int|string $id): string
    {
        return 'Entrada de Inventario '.$id.' lista para autorizar';
    }
}

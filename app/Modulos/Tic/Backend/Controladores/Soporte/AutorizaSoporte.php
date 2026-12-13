<?php

namespace App\Modulos\Tic\Backend\Controladores\Soporte;

use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;

/**
 * Permisos de la mesa de ayuda (§2.1-2.2): la lista de casos y los problemas recurrentes los ven Admin, Equipo y
 * Gerencia; los costos solo Admin y Gerencia; el solicitante solo entra a Mis solicitudes y a sus casos.
 * Las reglas finas (quién edita, cierra, comenta…) las aplica CasosServicio.
 */
trait AutorizaSoporte
{
    protected function permisos(): PlataformaTiPermisos
    {
        return new PlataformaTiPermisos(auth()->user());
    }

    /** Equipo o Gerencia: ven todos los casos. */
    protected function veTodo(): bool
    {
        $p = $this->permisos();

        return $p->esEquipo() || $p->tiene('tic-gerencia');
    }

    protected function exigirVerTodo(): void
    {
        abort_unless($this->veTodo(), 403, 'No tienes permiso para ver los casos de soporte.');
    }

    protected function exigirCostos(): void
    {
        abort_unless($this->permisos()->verCostos(), 403, 'No tienes permiso para ver costos.');
    }

    /** Lo que las vistas necesitan saber del usuario. */
    protected function capacidades(): array
    {
        $p = $this->permisos();

        return ['equipo' => $p->esEquipo(), 'admin' => $p->esAdmin(), 'costos' => $p->verCostos(), 'gerencia' => $p->tiene('tic-gerencia'),
            'todo' => $this->veTodo(), 'solicitar' => $p->tiene('tic-solicitar') || $p->esEquipo()];
    }
}

<?php

namespace App\Modulos\Tic\Backend\Controladores\Proyectos;

use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;

/**
 * Permisos de la sección Proyectos (§2.1-2.2): ver = Admin, Equipo y Gerencia; editar = Admin y Equipo; borrar = Admin;
 * costos y ROI = Admin y Gerencia; costos directos del ROI = Admin.
 */
trait AutorizaProyectos
{
    protected function permisos(): PlataformaTiPermisos
    {
        return new PlataformaTiPermisos(auth()->user());
    }

    protected function puedeVer(): bool
    {
        $p = $this->permisos();

        return $p->esEquipo() || $p->verCostos();
    }

    protected function exigirVer(): void
    {
        abort_unless($this->puedeVer(), 403, 'No tienes permiso para ver los proyectos de TI.');
    }

    protected function exigirEditar(): void
    {
        abort_unless($this->permisos()->esEquipo(), 403, 'Tu rol es de solo lectura.');
    }

    protected function exigirAdmin(): void
    {
        abort_unless($this->permisos()->esAdmin(), 403, 'Solo un administrador de TI puede eliminar.');
    }

    protected function exigirCostos(): void
    {
        abort_unless($this->permisos()->verCostos(), 403, 'No tienes permiso para ver costos.');
    }

    /** Lo que las vistas necesitan saber del usuario. */
    protected function capacidades(): array
    {
        $p = $this->permisos();

        return ['edita' => $p->esEquipo(), 'admin' => $p->esAdmin(), 'costos' => $p->verCostos(), 'costosRoi' => $p->editaCostosRoi()];
    }
}

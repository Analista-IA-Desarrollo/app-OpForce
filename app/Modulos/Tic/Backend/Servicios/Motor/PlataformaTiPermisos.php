<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

/**
 * Capacidades de la Plataforma TI (§2.2). Un solo lugar para todo el módulo; los roles admin y owner de OpForce
 * pasan todo (D20). Recibe el usuario (o usa el de la sesión).
 */
class PlataformaTiPermisos
{
    public function __construct(protected $usuario = null)
    {
        $this->usuario ??= function_exists('auth') ? auth()->user() : null;
    }

    public function tiene(string $permiso): bool
    {
        $u = $this->usuario;
        if (! $u) {
            return false;
        }
        try {
            return $u->hasAnyRole(['admin', 'owner']) || $u->can($permiso);
        } catch (\Throwable) {
            return false;
        }
    }

    public function esAdmin(): bool
    {
        return $this->tiene('tic-admin');
    }

    /** Costos (CostoHora, Costo, CostoDirecto, CostoMensual, compra de equipos): Admin y Gerencia. */
    public function verCostos(): bool
    {
        return $this->tiene('tic-admin') || $this->tiene('tic-gerencia');
    }

    /** Cuenta, AnyDesk y celular del inventario: Admin y Equipo. */
    public function verSensiblesInventario(): bool
    {
        return $this->tiene('tic-admin') || $this->tiene('tic-gestionar');
    }

    public function esEquipo(): bool
    {
        return $this->tiene('tic-admin') || $this->tiene('tic-gestionar');
    }

    public function soloLectura(): bool
    {
        return $this->tiene('tic-gerencia') && ! $this->tiene('tic-gestionar') && ! $this->tiene('tic-admin');
    }

    /** Cerrar un caso: Admin, o el propio solicitante si el caso está Resuelto. */
    public function puedeCerrarCaso(?string $correoSolicitante = null): bool
    {
        if ($this->esAdmin()) {
            return true;
        }
        $email = mb_strtolower((string) ($this->usuario->email ?? ''));

        return $email !== '' && $email === mb_strtolower((string) $correoSolicitante);
    }

    public function editaCostosRoi(): bool
    {
        return $this->esAdmin();
    }

    /** KPI restringidos (retorno, presupuesto). */
    public function verKpiRestringido(): bool
    {
        return $this->verCostos();
    }
}

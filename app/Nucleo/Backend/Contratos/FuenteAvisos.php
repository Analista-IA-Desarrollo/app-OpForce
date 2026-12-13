<?php

namespace App\Nucleo\Backend\Contratos;

use App\Models\User;

/**
 * Una bandeja de solicitudes que avisa en la campana de la barra superior («Tu asistente te avisa»).
 * Cada módulo que recibe solicitudes (mesa de TI, compras, trámites…) la implementa y la registra en su
 * proveedor con: $this->app->tag(MiFuente::class, FuenteAvisos::ETIQUETA).
 * Así la campana no conoce a los módulos ni los módulos a la campana.
 */
interface FuenteAvisos
{
    public const ETIQUETA = 'avisos.solicitudes';

    /**
     * Lo que esta persona tiene por atender (solo lo que le toca por su rol, permiso o asignación).
     * Cada aviso: id (estable, único: «tic:caso:123»), tipo, icono (fa-…), titulo, texto, url,
     * y opcionales nivel ('alto' | 'normal') y fecha (ISO 8601).
     *
     * @return array<int, array{id:string,tipo:string,icono:string,titulo:string,texto:string,url:string,nivel?:string,fecha?:?string}>
     */
    public function avisos(User $u): array;
}

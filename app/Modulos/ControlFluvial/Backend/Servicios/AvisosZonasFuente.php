<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Models\User;
use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\Carbon;

/**
 * Campana de la barra superior · Control fluvial: a quien supervisa (cf-supervisar / cf-admin) le avisa de las zonas
 * capturadas en campo que esperan aprobación (PENDIENTE).
 */
class AvisosZonasFuente implements FuenteAvisos
{
    public function avisos(User $u): array
    {
        if (! $u->hasAnyRole(['admin', 'owner']) && ! $u->can('cf-supervisar') && ! $u->can('cf-admin')) {
            return [];
        }

        return Zona::query()->vigentes()->where('ZONA_ESTADO', 'PENDIENTE')
            ->orderByDesc('ZONA_FECHACREADO')->limit(15)
            ->get(['ZONA_ID', 'ZONA_NOMBRE', 'ZONA_MUNICIPIO', 'ZONA_CREADOPOR', 'ZONA_FECHACREADO'])
            ->map(fn (Zona $z) => [
                'id' => 'cf:zona:'.$z->ZONA_ID,
                'tipo' => 'solicitud',
                'icono' => 'fa-location-dot',
                'titulo' => 'Zona por aprobar · '.$z->ZONA_NOMBRE,
                'texto' => implode(' · ', array_filter([$z->ZONA_MUNICIPIO, $z->ZONA_CREADOPOR ? 'capturó '.$z->ZONA_CREADOPOR : null])),
                'fecha' => $z->ZONA_FECHACREADO ? Carbon::parse($z->ZONA_FECHACREADO)->toIso8601String() : null,
                'url' => route('cf.pendientes'),
            ])->all();
    }
}

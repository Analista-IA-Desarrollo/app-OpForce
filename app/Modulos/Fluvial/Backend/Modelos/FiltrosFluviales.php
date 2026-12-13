<?php

namespace App\Modulos\Fluvial\Backend\Modelos;

/**
 * Filtros comunes de los registros fluviales (viajes e indisponibilidades):
 * rango de fechas, empleador y embarcaciones.
 */
trait FiltrosFluviales
{
    public function scopeAddFilters($query, array $filters)
    {
        if (! empty($filters['fechaIni'])) {
            $query->where('TIFL_FECHA_INICIO', '>=', $filters['fechaIni']);
        }

        if (! empty($filters['fechaFin'])) {
            $query->where('TIFL_FECHA_INICIO', '<=', $filters['fechaFin']);
        }

        if (isset($filters['empl'])) {
            $query->whereIn('EMPL_ID', $filters['empl']);
        }

        if (isset($filters['embarcaciones'])) {
            $query->whereIn('TIFL_EMBARCACION', $filters['embarcaciones']);
        }

        return $query;
    }
}

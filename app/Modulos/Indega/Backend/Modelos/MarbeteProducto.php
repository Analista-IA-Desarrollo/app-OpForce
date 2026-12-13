<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Un producto del checklist del marbete. El armador lo marca listo (○), reporta una incidencia (!; no lo
 * completa) o lo pone por partes («12 en la capa 1 y 5 arriba»); queda listo cuando las partes suman la cantidad pedida.
 */
class MarbeteProducto extends ModeloIndega
{
    /** El checklist cambia producto a producto: la bitácora ya lo registra, no se audita campo por campo. */
    public static $auditingDisabled = true;

    protected $table = 'IDG_MARBETES_PRODUCTOS';

    protected $primaryKey = 'MAPR_ID';

    const CREATED_AT = 'MAPR_FECHACREADO';

    const UPDATED_AT = 'MAPR_FECHAMODIFICADO';

    const DELETED_AT = 'MAPR_FECHAELIMINADO';

    const ESTADOS = ['pending', 'completed', 'incident'];

    protected $fillable = ['MARB_ID', 'MAPR_ORDEN', 'MAPR_CODIGO', 'MAPR_DESCRIPCION', 'MAPR_CANTIDAD', 'MAPR_CANTIDADREAL', 'MAPR_ESTADO',
        'MAPR_COMPLETADOAT', 'MAPR_INCIDENCIAAT', 'MAPR_CAMAS', 'MAPR_SOBRA', 'MAPR_GRUPO', 'MAPR_PARTES', 'MAPR_INCIDENCIANOTA', 'MAPR_INCIDENCIARESUELTAAT',
        'MAPR_INCIDENCIARESUELTAPOR', 'MAPR_INCIDENCIARESOLUCION', 'MAPR_AGREGADOAT', 'MAPR_AGREGADOPOR', 'MAPR_QUITADOAT',
        'MAPR_ESCANEADOAT', 'MAPR_ESCANEADO', 'MAPR_ESCANEOSMAL'];

    protected $casts = [
        'MAPR_PARTES' => 'array',
        'MAPR_CANTIDAD' => 'integer',
        'MAPR_CANTIDADREAL' => 'integer',
        'MAPR_COMPLETADOAT' => 'datetime',
        'MAPR_INCIDENCIAAT' => 'datetime',
        'MAPR_INCIDENCIARESUELTAAT' => 'datetime',
        'MAPR_AGREGADOAT' => 'datetime',
        'MAPR_QUITADOAT' => 'datetime',
        'MAPR_ESCANEADOAT' => 'datetime',
        'MAPR_ESCANEOSMAL' => 'integer',
    ];

    public function marbete(): BelongsTo
    {
        return $this->belongsTo(Marbete::class, 'MARB_ID', 'MARB_ID');
    }

    public function pendiente(): bool
    {
        return ! $this->MAPR_ESTADO || $this->MAPR_ESTADO === 'pending';
    }

    // ─── Estado (marbete-productos.ts): una incidencia NO completa el producto ──────────────────
    // Reportarla deja el producto «incident» y sin completar; el armador lo completa aparte y entonces
    // se le pone MAPR_COMPLETADOAT sin perder la incidencia (el supervisor la sigue viendo hasta
    // responderla). Datos anteriores al cambio: la incidencia traía MAPR_COMPLETADOAT → cuenta lista.

    /** ¿Ya está armado? Incluye los que tuvieron incidencia y luego se completaron. */
    public function listo(): bool
    {
        return $this->MAPR_ESTADO === 'completed' || ($this->MAPR_ESTADO === 'incident' && $this->MAPR_COMPLETADOAT !== null);
    }

    public function tieneIncidencia(): bool
    {
        return $this->MAPR_ESTADO === 'incident';
    }

    /** Ya no detiene el cierre del marbete: listo, o con incidencia que el supervisor ya respondió. */
    public function cerrado(): bool
    {
        return $this->listo() || ($this->tieneIncidencia() && $this->MAPR_INCIDENCIARESUELTAAT !== null);
    }

    /** Cajas ya puestas (suma de las partes, o todo si está listo sin partes). */
    public function cajasPuestas(): int
    {
        $partes = $this->MAPR_PARTES ?? [];
        if ($partes) {
            return (int) array_sum(array_map(fn ($p) => (int) ($p['cantidad'] ?? 0), $partes));
        }

        return $this->listo() ? (int) $this->MAPR_CANTIDAD : 0;
    }

    public function cajasFaltan(): int
    {
        return max(0, (int) $this->MAPR_CANTIDAD - $this->cajasPuestas());
    }

    /** Unidades realmente armadas (solo cuenta si está listo). */
    public function unidadesArmadas(): int
    {
        return $this->listo() ? (int) ($this->MAPR_CANTIDADREAL ?? $this->MAPR_CANTIDAD) : 0;
    }

    public function paraVista(): array
    {
        return array_filter([
            'id' => $this->MAPR_ID,
            'codigo' => $this->MAPR_CODIGO,
            'descripcion' => $this->MAPR_DESCRIPCION,
            'cantidad' => (int) $this->MAPR_CANTIDAD,
            'cantidadReal' => $this->MAPR_CANTIDADREAL,
            'status' => $this->MAPR_ESTADO ?: 'pending',
            'completedAt' => $this->ms('MAPR_COMPLETADOAT'),
            'incidentAt' => $this->ms('MAPR_INCIDENCIAAT'),
            'camas' => $this->MAPR_CAMAS,
            'sobra' => $this->MAPR_SOBRA,
            'grupo' => $this->MAPR_GRUPO,
            'partes' => $this->MAPR_PARTES ?: null,
            'incidentNote' => $this->MAPR_INCIDENCIANOTA,
            'incidentResolvedAt' => $this->ms('MAPR_INCIDENCIARESUELTAAT'),
            'incidentResolvedByName' => $this->MAPR_INCIDENCIARESUELTAPOR,
            'incidentResolutionNote' => $this->MAPR_INCIDENCIARESOLUCION,
            'agregadoAt' => $this->ms('MAPR_AGREGADOAT'),
            'agregadoPorName' => $this->MAPR_AGREGADOPOR,
            // Escaneo del producto en el picking (WMS #1).
            'escaneadoAt' => $this->ms('MAPR_ESCANEADOAT'),
            'escaneosMal' => $this->MAPR_ESCANEOSMAL ?: null,
        ], fn ($v) => $v !== null);
    }
}

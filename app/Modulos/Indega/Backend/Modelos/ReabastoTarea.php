<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Tarea de reabastecimiento: bajar unidades de un SKU de la reserva (RETA_DESDE) a la posición de picking
 * (RETA_HACIA). Se cumple con un traslado del kardex (KARD_ID); el stock no se toca aquí.
 */
class ReabastoTarea extends ModeloIndega
{
    protected $table = 'IDG_REABASTO_TAREAS';

    protected $primaryKey = 'RETA_ID';

    const CREATED_AT = 'RETA_FECHACREADO';

    const UPDATED_AT = 'RETA_FECHAMODIFICADO';

    const DELETED_AT = 'RETA_FECHAELIMINADO';

    const ESTADOS = ['pendiente', 'hecha', 'cancelada'];

    protected $fillable = ['BODE_ID', 'REPU_ID', 'RETA_SKU', 'RETA_DESDE', 'RETA_HACIA', 'RETA_LOTE', 'RETA_VENCE', 'RETA_CANTIDAD', 'RETA_HECHA',
        'RETA_ESTADO', 'RETA_PRIORIDAD', 'RETA_MOTIVO', 'KARD_ID', 'RETA_ACTOR', 'RETA_CERRADAAT'];

    protected $casts = ['RETA_CANTIDAD' => 'integer', 'RETA_HECHA' => 'integer', 'RETA_CERRADAAT' => 'datetime'];

    public function punto(): BelongsTo
    {
        return $this->belongsTo(ReabastoPunto::class, 'REPU_ID', 'REPU_ID');
    }
}

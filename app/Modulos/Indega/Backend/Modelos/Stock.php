<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Saldo del WMS (WMS-FASE1 §2.3): unidades de un SKU (y lote) en una ubicación. Solo lo cambia
 * InventarioServicio, en la misma transacción que su movimiento del kardex. Un saldo en 0 se borra.
 */
class Stock extends Model
{
    protected $table = 'IDG_STOCK';

    protected $primaryKey = 'STOC_ID';

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = ['BODE_ID', 'UBIC_ID', 'STOC_SKU', 'STOC_LOTE', 'STOC_VENCE', 'STOC_CANTIDAD', 'STOC_ESTADO', 'KARD_ID', 'STOC_FECHAMODIFICADO'];

    protected $casts = ['STOC_CANTIDAD' => 'integer', 'STOC_FECHAMODIFICADO' => 'datetime'];

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class, 'UBIC_ID', 'UBIC_ID');
    }
}

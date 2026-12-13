<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mínimo y máximo (en unidades) de un SKU en una posición de picking: cuándo y hasta cuánto reabastecer. */
class ReabastoPunto extends ModeloIndega
{
    protected $table = 'IDG_REABASTO_PUNTOS';

    protected $primaryKey = 'REPU_ID';

    const CREATED_AT = 'REPU_FECHACREADO';

    const UPDATED_AT = 'REPU_FECHAMODIFICADO';

    const DELETED_AT = 'REPU_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'UBIC_ID', 'REPU_SKU', 'REPU_MINIMO', 'REPU_MAXIMO'];

    protected $casts = ['REPU_MINIMO' => 'integer', 'REPU_MAXIMO' => 'integer'];

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class, 'UBIC_ID', 'UBIC_ID');
    }
}

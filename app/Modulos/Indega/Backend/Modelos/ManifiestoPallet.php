<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pallet de un manifiesto: un marbete armado o un pallet cross-dock (llega armado y va de puerta a puerta).
 */
class ManifiestoPallet extends ModeloIndega
{
    protected $table = 'IDG_MANIFIESTOS_PALLETS';

    protected $primaryKey = 'MAPA_ID';

    protected $filterKey = 'MAPA_DESCRIPCION';

    const CREATED_AT = 'MAPA_FECHACREADO';

    const UPDATED_AT = 'MAPA_FECHAMODIFICADO';

    const DELETED_AT = 'MAPA_FECHAELIMINADO';

    protected $fillable = ['MANI_ID', 'MARB_ID', 'MAPA_ORIGEN', 'MAPA_DESCRIPCION', 'MAPA_CLIENTE', 'MAPA_UNIDADES', 'MAPA_ORDEN', 'MAPA_CARGADOAT',
        'MAPA_CARGADOPOR'];

    protected $casts = [
        'MAPA_CARGADOAT' => 'datetime',
    ];

    public function manifiesto(): BelongsTo
    {
        return $this->belongsTo(Manifiesto::class, 'MANI_ID', 'MANI_ID');
    }

    public function marbete(): BelongsTo
    {
        return $this->belongsTo(Marbete::class, 'MARB_ID', 'MARB_ID');
    }
}

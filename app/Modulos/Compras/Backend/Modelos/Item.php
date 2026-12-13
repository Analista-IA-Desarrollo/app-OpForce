<?php

namespace App\Modulos\Compras\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Item extends ModelWithSoftDeletes
{
    protected $table = 'CMP_SOLICITUDES_ITEMS';

    protected $primaryKey = 'SITE_ID';

    protected $filterKey = 'SITE_ID';

    const CREATED_AT = 'SITE_FECHACREADO';

    const UPDATED_AT = 'SITE_FECHAMODIFICADO';

    const DELETED_AT = 'SITE_FECHAELIMINADO';

    protected $guarded = ['SITE_ID'];

    protected $casts = ['SITE_CANTIDAD' => 'float', 'SITE_CANTIDADORIGINAL' => 'float', 'SITE_PRECIO' => 'float', 'SITE_VALORFACTURA' => 'float', 'SITE_FECHASOLICITADO' => 'datetime', 'SITE_FECHACOMPLETADO' => 'datetime'];

    public function solicitud()
    {
        return $this->belongsTo(Solicitud::class, 'SOLI_ID', 'SOLI_ID');
    }

    public function orden()
    {
        return $this->belongsTo(Orden::class, 'OCOM_ID', 'OCOM_ID');
    }

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'CPRO_ID', 'CPRO_ID');
    }

    /** Precio del ítem o, si no tiene, el más bajo del catálogo. */
    public function precioEstimado(): float
    {
        if ($this->SITE_PRECIO > 0) {
            return (float) $this->SITE_PRECIO;
        }
        if ($this->relationLoaded('producto') && $this->producto) {
            $min = $this->producto->relationLoaded('precios') ? $this->producto->precios->min('CPRE_PRECIO') : null;

            return (float) ($min ?: $this->producto->CPRO_PRECIO);
        }

        return 0.0;
    }

    public function getSubtotalAttribute(): float
    {
        return round($this->SITE_CANTIDAD * $this->precioEstimado(), 2);
    }
}

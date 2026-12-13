<?php

namespace App\Modulos\Compras\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Producto extends ModelWithSoftDeletes
{
    protected $table = 'CMP_PRODUCTOS';

    protected $primaryKey = 'CPRO_ID';

    protected $filterKey = 'CPRO_ID';

    const CREATED_AT = 'CPRO_FECHACREADO';

    const UPDATED_AT = 'CPRO_FECHAMODIFICADO';

    const DELETED_AT = 'CPRO_FECHAELIMINADO';

    protected $guarded = ['CPRO_ID'];

    protected $casts = ['CPRO_ACTIVO' => 'boolean', 'CPRO_PRECIO' => 'float'];

    public function precios()
    {
        return $this->hasMany(Precio::class, 'CPRO_ID', 'CPRO_ID');
    }

    public function getImagenUrlAttribute(): ?string
    {
        return $this->CPRO_IMAGEN ? asset('storage/'.$this->CPRO_IMAGEN) : null;
    }
}

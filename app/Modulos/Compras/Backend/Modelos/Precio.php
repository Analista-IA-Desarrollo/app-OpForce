<?php

namespace App\Modulos\Compras\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Precio extends ModelWithSoftDeletes
{
    protected $table = 'CMP_PRECIOS';

    protected $primaryKey = 'CPRE_ID';

    protected $filterKey = 'CPRE_ID';

    const CREATED_AT = 'CPRE_FECHACREADO';

    const UPDATED_AT = 'CPRE_FECHAMODIFICADO';

    const DELETED_AT = 'CPRE_FECHAELIMINADO';

    protected $guarded = ['CPRE_ID'];

    protected $casts = ['CPRE_PRECIO' => 'float'];

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'CPRO_ID', 'CPRO_ID');
    }
}

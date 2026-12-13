<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;

/** Manual, guía, pregunta frecuente o política de la biblioteca. */
class Articulo extends ModelWithSoftDeletes
{
    protected $table = 'TIC_ARTICULOS';

    protected $primaryKey = 'TIAR_ID';

    protected $filterKey = 'TIAR_ID';

    const CREATED_AT = 'TIAR_FECHACREADO';

    const UPDATED_AT = 'TIAR_FECHAMODIFICADO';

    const DELETED_AT = 'TIAR_FECHAELIMINADO';

    protected $guarded = ['TIAR_ID'];

    protected $casts = ['TIAR_FECHACREADO' => 'datetime', 'TIAR_FECHAMODIFICADO' => 'datetime'];

    public function autor()
    {
        return $this->belongsTo(User::class, 'USER_ID', 'id');
    }
}

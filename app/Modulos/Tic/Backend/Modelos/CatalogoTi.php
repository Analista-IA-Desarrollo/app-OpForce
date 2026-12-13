<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Valor de una lista de la Plataforma TI (Cliente, Negocio, Tipo, Fase, líneas). */
class CatalogoTi extends ModelWithSoftDeletes
{
    protected $table = 'TIC_CATALOGOS';

    protected $primaryKey = 'TICT_ID';

    protected $filterKey = 'TICT_ID';

    const CREATED_AT = 'TICT_FECHACREADO';

    const UPDATED_AT = 'TICT_FECHAMODIFICADO';

    const DELETED_AT = 'TICT_FECHAELIMINADO';

    protected $guarded = ['TICT_ID'];

    protected $casts = ['TICT_ACTIVO' => 'boolean'];
}

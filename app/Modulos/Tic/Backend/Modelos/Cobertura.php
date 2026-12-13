<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Marca manual: esta persona sabe atender este sistema. */
class Cobertura extends ModelWithSoftDeletes
{
    protected $table = 'TIC_COBERTURA';

    protected $primaryKey = 'TICB_ID';

    protected $filterKey = 'TICB_ID';

    const CREATED_AT = 'TICB_FECHACREADO';

    const UPDATED_AT = 'TICB_FECHAMODIFICADO';

    const DELETED_AT = 'TICB_FECHAELIMINADO';

    protected $guarded = ['TICB_ID'];

    protected $casts = [];
}

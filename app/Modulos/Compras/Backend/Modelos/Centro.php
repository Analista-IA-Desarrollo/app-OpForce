<?php

namespace App\Modulos\Compras\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Centro extends ModelWithSoftDeletes
{
    protected $table = 'CMP_CENTROS';

    protected $primaryKey = 'CENT_ID';

    protected $filterKey = 'CENT_ID';

    const CREATED_AT = 'CENT_FECHACREADO';

    const UPDATED_AT = 'CENT_FECHAMODIFICADO';

    const DELETED_AT = 'CENT_FECHAELIMINADO';

    protected $guarded = ['CENT_ID'];
}

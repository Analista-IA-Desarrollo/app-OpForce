<?php

namespace App\Modulos\Compras\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Nota extends ModelWithSoftDeletes
{
    protected $table = 'CMP_NOTAS';

    protected $primaryKey = 'NOTA_ID';

    protected $filterKey = 'NOTA_ID';

    const CREATED_AT = 'NOTA_FECHACREADO';

    const UPDATED_AT = 'NOTA_FECHAMODIFICADO';

    const DELETED_AT = 'NOTA_FECHAELIMINADO';

    protected $guarded = ['NOTA_ID'];
}

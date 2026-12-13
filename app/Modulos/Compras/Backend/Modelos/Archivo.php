<?php

namespace App\Modulos\Compras\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Archivo extends ModelWithSoftDeletes
{
    protected $table = 'CMP_ARCHIVOS';

    protected $primaryKey = 'ARCH_ID';

    protected $filterKey = 'ARCH_ID';

    const CREATED_AT = 'ARCH_FECHACREADO';

    const UPDATED_AT = 'ARCH_FECHAMODIFICADO';

    const DELETED_AT = 'ARCH_FECHAELIMINADO';

    protected $guarded = ['ARCH_ID'];
}

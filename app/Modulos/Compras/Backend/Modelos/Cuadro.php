<?php

namespace App\Modulos\Compras\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Cuadro extends ModelWithSoftDeletes
{
    protected $table = 'CMP_CUADROS';

    protected $primaryKey = 'CUAD_ID';

    protected $filterKey = 'CUAD_ID';

    const CREATED_AT = 'CUAD_FECHACREADO';

    const UPDATED_AT = 'CUAD_FECHAMODIFICADO';

    const DELETED_AT = 'CUAD_FECHAELIMINADO';

    protected $guarded = ['CUAD_ID'];

    protected $casts = ['CUAD_DATOS' => 'array'];
}

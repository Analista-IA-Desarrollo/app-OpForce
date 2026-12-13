<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Memoria NIT → categoría del presupuesto (facturas). */
class ProveedorTi extends ModelWithSoftDeletes
{
    protected $table = 'TIC_PROVEEDORES';

    protected $primaryKey = 'TIPV_ID';

    protected $filterKey = 'TIPV_ID';

    const CREATED_AT = 'TIPV_FECHACREADO';

    const UPDATED_AT = 'TIPV_FECHAMODIFICADO';

    const DELETED_AT = 'TIPV_FECHAELIMINADO';

    protected $guarded = ['TIPV_ID'];

    protected $casts = [];
}

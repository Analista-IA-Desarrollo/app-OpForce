<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Factura de proveedor de TI (gasto real del presupuesto). */
class Factura extends ModelWithSoftDeletes
{
    protected $table = 'TIC_FACTURAS';

    protected $primaryKey = 'TIFA_ID';

    protected $filterKey = 'TIFA_ID';

    const CREATED_AT = 'TIFA_FECHACREADO';

    const UPDATED_AT = 'TIFA_FECHAMODIFICADO';

    const DELETED_AT = 'TIFA_FECHAELIMINADO';

    protected $guarded = ['TIFA_ID'];

    protected $casts = ['TIFA_FECHA' => 'date', 'TIFA_SUBTOTAL' => 'float', 'TIFA_IVA' => 'float', 'TIFA_TOTAL' => 'float'];
}

<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Gasto operativo presupuestado por categoría, compañía y año. */
class PresupuestoGasto extends ModelWithSoftDeletes
{
    protected $table = 'TIC_PRESUPUESTO_GASTOS';

    protected $primaryKey = 'TPGA_ID';

    protected $filterKey = 'TPGA_ID';

    const CREATED_AT = 'TPGA_FECHACREADO';

    const UPDATED_AT = 'TPGA_FECHAMODIFICADO';

    const DELETED_AT = 'TPGA_FECHAELIMINADO';

    protected $guarded = ['TPGA_ID'];

    protected $casts = [];
}

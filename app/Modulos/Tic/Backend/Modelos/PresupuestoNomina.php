<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Colaborador de la nómina presupuestada (una fila por persona, compañía y año). */
class PresupuestoNomina extends ModelWithSoftDeletes
{
    protected $table = 'TIC_PRESUPUESTO_NOMINA';

    protected $primaryKey = 'TPNO_ID';

    protected $filterKey = 'TPNO_ID';

    const CREATED_AT = 'TPNO_FECHACREADO';

    const UPDATED_AT = 'TPNO_FECHAMODIFICADO';

    const DELETED_AT = 'TPNO_FECHAELIMINADO';

    protected $guarded = ['TPNO_ID'];

    protected $casts = [];
}

<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Nota de análisis y plan de acción de un indicador (por mes y compañía). */
class KpiNota extends ModelWithSoftDeletes
{
    protected $table = 'TIC_KPI_NOTAS';

    protected $primaryKey = 'TIKN_ID';

    protected $filterKey = 'TIKN_ID';

    const CREATED_AT = 'TIKN_FECHACREADO';

    const UPDATED_AT = 'TIKN_FECHAMODIFICADO';

    const DELETED_AT = 'TIKN_FECHAELIMINADO';

    protected $guarded = ['TIKN_ID'];

    protected $casts = ['TIKN_FECHACREADO' => 'datetime'];
}

<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Foto mensual de un indicador por alcance (consolidado o compañía). */
class KpiHistorial extends ModelWithSoftDeletes
{
    protected $table = 'TIC_KPI_HISTORIAL';

    protected $primaryKey = 'TIKH_ID';

    protected $filterKey = 'TIKH_ID';

    const CREATED_AT = 'TIKH_FECHACREADO';

    const UPDATED_AT = 'TIKH_FECHAMODIFICADO';

    const DELETED_AT = 'TIKH_FECHAELIMINADO';

    protected $guarded = ['TIKH_ID'];

    protected $casts = ['TIKH_RESULTADO' => 'float', 'TIKH_NUMERADOR' => 'float', 'TIKH_DENOMINADOR' => 'float'];
}

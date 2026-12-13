<?php

namespace App\Models;

class Download extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'downloads';

    protected $primaryKey = 'DOWN_ID';

    protected $filterKey = 'DOWN_NAME';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'DOWN_FECHACREADO';

    const UPDATED_AT = 'DOWN_FECHAMODIFICADO';

    const DELETED_AT = 'DOWN_FECHAELIMINADO';

    protected $fillable = [
        'DOWN_JOB_ID',
        'DOWN_NAME',
        'DOWN_COUNT_PROCESS',
        'DOWN_COUNT_ERRORS',
        'DOWN_TOTAL_PROCESS',
        'DOWN_PATHNAME_ZIP',
        'DOWN_STATE',
        'DOWN_LOG',
    ];

    protected $appends = [
        'progress_build',
    ];

    public function getProgressBuildAttribute()
    {
        return $this->DOWN_TOTAL_PROCESS == 0
            ? 100
            : round(($this->DOWN_COUNT_PROCESS + $this->DOWN_COUNT_ERRORS) / $this->DOWN_TOTAL_PROCESS * 100, 0);
    }
}

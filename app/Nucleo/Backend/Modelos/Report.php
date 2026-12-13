<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\Role;

class Report extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'reports';

    protected $primaryKey = 'REPO_ID';

    protected $filterKey = 'REPO_TITLE';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'REPO_FECHACREADO';

    const UPDATED_AT = 'REPO_FECHAMODIFICADO';

    const DELETED_AT = 'REPO_FECHAELIMINADO';

    protected $noUppercase = [
        'REPO_NAME',
        'REPO_CONTROLLER',
        'REPO_CHART_TYPE',
        'event',
        'module',
    ];

    protected $fillable = [
        'REPO_NAME',
        'REPO_TITLE',
        'REPO_TAG',
        'REPO_CHART_COLUMN',
        'REPO_CHART_TYPE',
        'REPO_FILTERREQUIRED',
        'REPO_ENABLE',
        'REPO_CONTROLLER',
        'REPO_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'REPO_NAME' => ['required', 'max:100', static::unique($id, 'REPO_NAME')],
            'REPO_TITLE' => ['required', 'max:200'],
            'REPO_TAG' => ['max:15', 'nullable'],
            'REPO_CHART_COLUMN' => ['max:50', 'nullable'],
            'REPO_CHART_TYPE' => ['max:5', 'nullable'],
            'REPO_FILTERREQUIRED' => ['nullable'],
            'REPO_ENABLE' => ['nullable'],
            'REPO_CONTROLLER' => ['max:100', 'nullable'],
            'REPO_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function roles()
    {
        $foreingKey = 'report_id';
        $otherKey = 'role_id';

        return $this->belongsToMany(Role::class, 'report_role', $foreingKey, $otherKey);
    }
}

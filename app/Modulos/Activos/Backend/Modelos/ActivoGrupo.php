<?php

namespace App\Modulos\Activos\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class ActivoGrupo extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'ACTIVOS_GRUPOS';

    protected $primaryKey = 'ACGR_ID';

    protected $filterKey = 'ACGR_CODIGO';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ACGR_FECHACREADO';

    const UPDATED_AT = 'ACGR_FECHAMODIFICADO';

    const DELETED_AT = 'ACGR_FECHAELIMINADO';

    protected $fillable = [
        'ACGR_CODIGO',
        'ACGR_DESCRIPCION',
        'ACGR_OBSERVACIONES',
        'ACGR_MEDIDOR',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'ACGR_CODIGO' => 'required|max:10|'.static::unique($id, 'ACGR_CODIGO'),
            'ACGR_DESCRIPCION' => 'required|max:100|'.static::unique($id, 'ACGR_DESCRIPCION'),
            'ACGR_OBSERVACIONES' => ['max:300', 'nullable'],
        ];

        return $rules;
    }
}

<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class UnidadMedida extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'UNIDADES_MEDIDA';

    protected $primaryKey = 'UNME_ID';

    protected $filterKey = 'UNME_DESCRIPCION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'UNME_FECHACREADO';

    const UPDATED_AT = 'UNME_FECHAMODIFICADO';

    const DELETED_AT = 'UNME_FECHAELIMINADO';

    protected $fillable = [
        'UNME_DESCRIPCION',
        'UNME_SIGLA',
        'UNME_TIPO',
        'UNME_COLOR',
        'UNME_OBSERVACIONES',
    ];

    protected $noUppercase = [
        'UNME_SIGLA',
        'UNME_COLOR',
    ];

    public static function rules($id = 0)
    {
        return [
            'UNME_DESCRIPCION' => 'required|max:100|'.static::unique($id, 'UNME_DESCRIPCION'),
            'UNME_SIGLA' => 'required|max:10|'.static::unique($id, 'UNME_SIGLA'),
            'UNME_TIPO' => ['max:50', 'in:'.getGlobalParameter('TIPOS_UNIDADES', null)],
            'UNME_COLOR' => ['max:50', 'nullable'],
            'UNME_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }
}

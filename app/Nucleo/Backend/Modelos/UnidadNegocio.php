<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class UnidadNegocio extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'UNIDADESNEGOCIOS';

    protected $primaryKey = 'UNNE_ID';

    protected $filterKey = 'UNNE_DESCRIPCION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'UNNE_FECHACREADO';

    const UPDATED_AT = 'UNNE_FECHAMODIFICADO';

    const DELETED_AT = 'UNNE_FECHAELIMINADO';

    protected $fillable = [
        'UNNE_DESCRIPCION',
        'UNNE_COLOR',
        'UNNE_OBSERVACIONES',
    ];

    protected $noUppercase = [
        'UNNE_COLOR',
    ];

    public static function rules($id = 0)
    {
        return [
            'UNNE_DESCRIPCION' => ['max:100', 'required'],
            'UNNE_COLOR' => ['max:50', 'nullable'],
            'UNNE_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }
}

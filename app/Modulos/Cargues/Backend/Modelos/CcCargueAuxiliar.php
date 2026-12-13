<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcCargueAuxiliar extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_CARGUES_AUXILIARES';

    protected $primaryKey = 'CAUX_ID';

    protected $filterKey = 'CAUX_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'CAUX_FECHACREADO';

    const UPDATED_AT = 'CAUX_FECHAMODIFICADO';

    const DELETED_AT = 'CAUX_FECHAELIMINADO';

    protected $fillable = [
        'CARG_ID',
        'TERC_ID',
        'CAUX_ESTADO',
        'CAUX_OBSERVACIONES',

    ];

    public static function rules($id = 0)
    {
        $rules = [
            'CARG_ID' => ['required', 'numeric'],
            'TERC_ID' => ['required', 'numeric'],
            'CAUX_ESTADO' => ['required', 'in:ACTIVO,INACTIVO'],
            'CAUX_OBSERVACIONES' => ['nullable', 'string', 'max:300'],
        ];

        return $rules;
    }
}

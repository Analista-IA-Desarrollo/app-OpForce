<?php

namespace App\Modulos\Transporte\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Tanqueo extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'TANQUEOS';

    protected $primaryKey = 'TANQ_ID';

    protected $filterKey = 'TANQ_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TANQ_FECHACREADO';

    const UPDATED_AT = 'TANQ_FECHAMODIFICADO';

    const DELETED_AT = 'TANQ_FECHAELIMINADO';

    protected $fillable = [
        'VEHI_ID',
        'TANQ_FECHAHORA',
        'TANQ_KMACTUAL',
        'TANQ_KMANTERIOR',
        'TANQ_VALOR',
        'TANQ_GALONES',
        'TANQ_GALONESPROMEDIO',
        'TANQ_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'VEHI_ID' => ['required', 'integer', 'exists:VEHICULOS,VEHI_ID'],
            'TANQ_FECHAHORA' => ['required', 'date'],
            'TANQ_KMACTUAL' => ['required', 'numeric', 'min:1'],
            'TANQ_KMANTERIOR' => ['nullable', 'numeric', 'min:0'],
            'TANQ_VALOR' => ['nullable', 'numeric', 'min:0'],
            'TANQ_GALONES' => ['required', 'numeric', 'min:1'],
            'TANQ_GALONESPROMEDIO' => ['nullable', 'numeric', 'min:0'],
            'TANQ_OBSERVACIONES' => ['nullable', 'max:300'],

        ];

        return $rules;
    }
}

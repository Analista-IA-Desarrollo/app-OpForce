<?php

namespace App\Modulos\Transporte\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Preoperacional extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'PREOPERACIONALES';

    protected $primaryKey = 'PREO_ID';

    protected $filterKey = 'PREO_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PREO_FECHACREADO';

    const UPDATED_AT = 'PREO_FECHAMODIFICADO';

    const DELETED_AT = 'PREO_FECHAELIMINADO';

    protected $fillable = [
        'VEHI_ID',
        'TERC_ID',
        'PREO_RUTA',
        'PREO_FECHA',
        'PREO_HORAINICIORUTA',
        'PREO_HORAFINRUTA',
        'PREO_KMINICIAL',
        'PREO_KMFINAL',
        'PREO_KMRECORRIDO',
        'PREO_CANTIDADOCUPANTES',
        'PREO_OBSERVACIONES',

    ];

    public static function rules($id = 0)
    {
        $rules = [
            'VEHI_ID' => ['required', 'integer', 'exists:VEHICULOS,VEHI_ID'],
            'TERC_ID' => ['required', 'integer', 'exists:TERCEROS,TERC_ID'],
            'PREO_RUTA' => ['required', 'string'],
            'PREO_FECHA' => ['required', 'date'],
            'PREO_HORAINICIORUTA' => ['required'],
            'PREO_HORAFINRUTA' => ['nullable'],
            'PREO_KMINICIAL' => ['required', 'numeric', 'min:1'],
            'PREO_KMRECORRIDO' => ['nullable', 'numeric', 'min:0'],
            'PREO_CANTIDADOCUPANTES' => ['required', 'integer', 'min:0'],
            'PREO_OBSERVACIONES' => ['nullable', 'max:300'],
        ];

        if ((int) $id > 0) {
            $rules['PREO_KMFINAL'] = ['required', 'numeric', 'min:0', 'gt:PREO_KMINICIAL'];
            $rules['PREO_HORAFINRUTA'] = ['required'];
        }

        return $rules;
    }
}

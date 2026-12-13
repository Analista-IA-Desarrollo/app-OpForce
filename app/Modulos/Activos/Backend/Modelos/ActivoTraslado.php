<?php

namespace App\Modulos\Activos\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;

class ActivoTraslado extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'ACTIVOS_TRASLADOS';

    protected $primaryKey = 'ACTR_ID';

    protected $filterKey = 'ACTR_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ACTR_FECHACREADO';

    const UPDATED_AT = 'ACTR_FECHAMODIFICADO';

    const DELETED_AT = 'ACTR_FECHAELIMINADO';

    protected $fillable = [
        'ACTR_FECHADESDE',
        'ACTR_FECHAHASTA',
        'ACFI_ID',
        'ACLO_ID',
        'USER_ID',
        'ACTR_FECHADECISION',
        'ACTR_ESTADO',
        'ACTR_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'ACTR_FECHADESDE' => ['date', 'required'],
            'ACTR_FECHAHASTA' => ['date', 'required', 'after_or_equal:ACTR_FECHADESDE'],
            'ACFI_ID' => ['numeric', 'required'],
            'ACLO_ID' => ['numeric', 'required'],
            'USER_ID' => ['numeric', 'required'],
            'ACTR_FECHADECISION' => ['date', 'nullable'],
            'ACTR_ESTADO' => ['max:30', 'nullable'],
            'ACTR_OBSERVACIONES' => ['max:300', 'nullable'],
        ];

        return $rules;
    }

    public function activoficha()
    {
        $foreingKey = 'ACFI_ID';

        return $this->belongsTo(ActivoFicha::class, $foreingKey);
    }

    public function activolocacion()
    {
        $foreingKey = 'ACLO_ID';

        return $this->belongsTo(ActivoLocacion::class, $foreingKey);
    }

    public function usuario()
    {
        $foreingKey = 'USER_ID';

        return $this->belongsTo(User::class, $foreingKey);
    }
}

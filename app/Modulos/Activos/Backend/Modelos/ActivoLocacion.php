<?php

namespace App\Modulos\Activos\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Nucleo\Backend\Modelos\Ciudad;

class ActivoLocacion extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'ACTIVOS_LOCACIONES';

    protected $primaryKey = 'ACLO_ID';

    protected $filterKey = 'ACLO_CODIGO';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ACLO_FECHACREADO';

    const UPDATED_AT = 'ACLO_FECHAMODIFICADO';

    const DELETED_AT = 'ACLO_FECHAELIMINADO';

    protected $fillable = [
        'ACLO_CODIGO',
        'ACLO_DESCRIPCION',
        'CIUD_ID',
        'ACLO_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'ACLO_CODIGO' => 'required|max:10|'.static::unique($id, 'ACLO_CODIGO'),
            'ACLO_DESCRIPCION' => 'required|max:100|'.static::unique($id, 'ACLO_DESCRIPCION'),
            'CIUD_ID' => ['numeric', 'required'],
            'ACLO_OBSERVACIONES' => ['max:300', 'nullable'],
        ];

        return $rules;
    }

    public function ciudad()
    {
        $foreingKey = 'CIUD_ID';

        return $this->belongsTo(Ciudad::class, $foreingKey);
    }

    public function activostralsados()
    {
        $foreingKey = 'ACLO_ID';

        return $this->hasMany(ActivoTraslado::class, $foreingKey);
    }
}

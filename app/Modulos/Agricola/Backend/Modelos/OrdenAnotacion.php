<?php

namespace App\Modulos\Agricola\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class OrdenAnotacion extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'ORDENESANOTACIONES';

    protected $primaryKey = 'ORAN_ID';

    protected $filterKey = 'ORAN_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ORAN_FECHACREADO';

    const UPDATED_AT = 'ORAN_FECHAMODIFICADO';

    const DELETED_AT = 'ORAN_FECHAELIMINADO';

    protected $fillable = [
        'ORSE_ID',
        'ORAN_TIPO',
        'ORAN_FECHA',
        'ORAN_DESCRIPCION',
        'ORAN_ARCHIVO',
        'ORAN_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'ORSE_ID' => ['numeric', 'required'],
            'ORAN_TIPO' => ['max:100', 'required'],
            'ORAN_FECHA' => ['date', 'required'],
            'ORAN_DESCRIPCION' => ['max:300', 'required'],
            'ORAN_ARCHIVO' => ['max:5120', 'nullable'],
            'ORAN_OBSERVACIONES' => ['max:300', 'nullable'],
        ];

        return $rules;
    }

    public function ordenservicio()
    {
        $foreingKey = 'ORSE_ID';

        return $this->belongsTo(OrdenServicio::class, $foreingKey);
    }
}

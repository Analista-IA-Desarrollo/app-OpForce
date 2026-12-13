<?php

namespace App\Modulos\Agricola\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Proveedor;

class OrdenPlaneacion extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'ORDENESPLANEACIONES';

    protected $primaryKey = 'ORPL_ID';

    protected $filterKey = 'ORPL_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ORPL_FECHACREADO';

    const UPDATED_AT = 'ORPL_FECHAMODIFICADO';

    const DELETED_AT = 'ORPL_FECHAELIMINADO';

    protected $fillable = [
        'ORSE_ID',
        'TERC_ID',
        'PROV_ID',
        'ORPL_FECHADESDE',
        'ORPL_FECHAHASTA',
        'ORPL_SUBACTIVIDAD',
        'ORPL_CANTIDAD',
        'ORPL_NOTAS',
    ];

    public static function rules($id = 0)
    {
        return [
            'ORSE_ID' => ['required', static::uniqueWith($id, ['TERC_ID', 'PROV_ID', 'ORPL_FECHAELIMINADO'])],
            'TERC_ID' => ['numeric', 'nullable'],
            'PROV_ID' => ['numeric', 'nullable'],
            'ORPL_FECHADESDE' => ['date', 'required'],
            'ORPL_FECHAHASTA' => ['date', 'required'],
            'ORPL_SUBACTIVIDAD' => ['max:100', 'nullable'],
            'ORPL_CANTIDAD' => ['nullable', 'numeric'],
            'ORPL_NOTAS' => ['max:300', 'nullable'],
        ];
    }

    public function ordenservicio()
    {
        $foreingKey = 'ORSE_ID';

        return $this->belongsTo(OrdenServicio::class, $foreingKey);
    }

    public function tercero()
    {
        $foreingKey = 'TERC_ID';

        return $this->belongsTo(Tercero::class, $foreingKey);
    }

    public function proveedor()
    {
        $foreingKey = 'PROV_ID';

        return $this->belongsTo(Proveedor::class, $foreingKey);
    }
}

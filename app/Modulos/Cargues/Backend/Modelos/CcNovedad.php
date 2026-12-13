<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcNovedad extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_NOVEDADES';

    protected $primaryKey = 'NOVE_ID';

    protected $filterKey = 'NOVE_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'NOVE_FECHACREADO';

    const UPDATED_AT = 'NOVE_FECHAMODIFICADO';

    const DELETED_AT = 'NOVE_FECHAELIMINADO';

    protected $fillable = [
        'CARG_ID',
        'VEHI_ID',
        'TERC_ID',
        'NOVE_TIPO',
        'NOVE_DESCRIPCION',
        'NOVE_FECHA',
        'NOVE_HORAINICIO',
        'NOVE_HORAFIN',

    ];

    public function vehiculo()
    {
        return $this->belongsTo(
            CcVehiculo::class,
            'VEHI_ID',
            'VEHI_ID'
        );
    }

    public function auxiliares()
    {
        return $this->hasMany(
            CcNovedadAuxiliar::class,
            'NOVE_ID',
            'NOVE_ID'
        );
    }

    public static function rules($id = 0)
    {
        return [
            'CARG_ID' => ['nullable', 'numeric'],
            'VEHI_ID' => ['required', 'integer', 'exists:CC_VEHICULOS,VEHI_ID'],
            'TERC_ID' => ['nullable', 'numeric'],
            'AUXILIARES' => ['required', 'array', 'min:1', 'max:12'],
            'AUXILIARES.*' => ['required', 'integer', 'distinct'],
            'NOVE_TIPO' => ['required', 'string', 'max:100'],
            'NOVE_DESCRIPCION' => ['required', 'string', 'max:300'],
            'NOVE_FECHA' => ['required', 'date'],
            'NOVE_HORAINICIO' => ['nullable', 'date_format:H:i:s'],
            'NOVE_HORAFIN' => ['nullable', 'date_format:H:i:s'],
        ];
    }
}

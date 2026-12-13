<?php

namespace App\Modulos\Transporte\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Vehiculo extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'VEHICULOS';

    protected $primaryKey = 'VEHI_ID';

    protected $filterKey = 'VEHI_PLACA';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'VEHI_FECHACREADO';

    const UPDATED_AT = 'VEHI_FECHAMODIFICADO';

    const DELETED_AT = 'VEHI_FECHAELIMINADO';

    protected $fillable = [
        'VEHI_TIPO',
        'VEHI_PLACA',
        'VEHI_DESCRIPCION',
        'VEHI_CAPACIDAD',
        'VEHI_OBSERVACIONES',
        'ACFI_ID', // Equipo de mantenimiento (ACTIVOS_FICHAS)
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'VEHI_TIPO' => ['required', 'string', 'max:50'],
            'VEHI_PLACA' => ['required', 'string', 'max:6', static::unique($id, 'VEHI_PLACA')],
            'VEHI_DESCRIPCION' => ['required', 'string', 'max:100'],
            'VEHI_CAPACIDAD' => ['required', 'numeric'],
            'VEHI_OBSERVACIONES' => ['nullable', 'string', 'max:300'],
            'ACFI_ID' => ['nullable', 'integer', 'exists:ACTIVOS_FICHAS,ACFI_ID'],
        ];

        return $rules;
    }
}

<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcVehiculo extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_VEHICULOS';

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
        'PLNT_ID',
        'VEHI_OBSERVACIONES',
    ];

    /**
     * Planta asociada. Permite que la carga masiva por Excel
     * (widgets.modals.modal-import) resuelva la Planta por su
     * nombre (columna "planta" en minuscula) en vez de requerir
     * el PLNT_ID numerico.
     */
    public function planta()
    {
        return $this->belongsTo(
            CcPlanta::class,
            'PLNT_ID',
            'PLNT_ID'
        );
    }

    public static function rules($id = 0)
    {
        $rules = [
            'VEHI_TIPO' => ['required', 'in:TRACTOMULA,SENCILLO'],
            'VEHI_PLACA' => ['required', 'string', 'max:6', static::uniqueWith($id, ['VEHI_PLACA', 'PLNT_ID', 'VEHI_FECHAELIMINADO'])],
            'VEHI_DESCRIPCION' => ['required', 'string', 'max:100'],
            'PLNT_ID' => ['nullable', 'integer'],
            'VEHI_OBSERVACIONES' => ['nullable', 'string', 'max:300'],
        ];

        return $rules;
    }
}

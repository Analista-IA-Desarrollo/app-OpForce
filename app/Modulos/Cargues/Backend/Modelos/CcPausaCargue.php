<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcPausaCargue extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_PAUSAS_CARGUES';

    protected $primaryKey = 'CPAU_ID';

    protected $filterKey = 'CPAU_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'CPAU_FECHACREADO';

    const UPDATED_AT = 'CPAU_FECHAMODIFICADO';

    const DELETED_AT = 'CPAU_FECHAELIMINADO';

    protected $fillable = [
        'CARG_ID',
        'VEHI_ID',
        'CPAU_FECHAHORAINICIO',
        'CPAU_FECHAHORAFIN',
        'CPAU_MINUTOS',
        'CPAU_CAUSA',
        'CPAU_OBSERVACIONES',
        'CPAU_ERRORCARGUE',

    ];

    /*
     * CPAU_CAUSA se guarda con un valor fijo (uno de los <option> del
     * select, igual al que usa el Monitor) y debe conservarse tal cual
     * para que al editar el valor guardado coincida exactamente con una
     * de las opciones del desplegable y quede preseleccionado.
     */
    protected $noUppercase = ['CPAU_CAUSA'];

    public static function rules($id = 0)
    {
        $rules = [
            'CARG_ID' => ['nullable', 'numeric'],
            'VEHI_ID' => ['nullable', 'integer', 'exists:CC_VEHICULOS,VEHI_ID'],
            'CPAU_FECHAHORAINICIO' => ['required', 'date'],
            'CPAU_FECHAHORAFIN' => ['nullable', 'date', 'after_or_equal:CPAU_FECHAHORAINICIO'],
            'CPAU_MINUTOS' => ['nullable', 'integer'],
            'CPAU_CAUSA' => ['required', 'string', 'max:100'],
            'CPAU_OBSERVACIONES' => ['nullable', 'string', 'max:300'],
            'CPAU_ERRORCARGUE' => ['nullable', 'string', 'max:300'],
        ];

        return $rules;
    }
}

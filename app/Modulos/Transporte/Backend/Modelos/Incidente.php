<?php

namespace App\Modulos\Transporte\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Incidente extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'INCIDENTES';

    protected $primaryKey = 'INCI_ID';

    protected $filterKey = 'INCI_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'INCI_FECHACREADO';

    const UPDATED_AT = 'INCI_FECHAMODIFICADO';

    const DELETED_AT = 'INCI_FECHAELIMINADO';

    protected $fillable = [
        'VEHI_ID',
        'TERC_ID',
        'INCI_TIPO',
        'INCI_GRAVEDAD',
        'INCI_LUGAR',
        'INCI_REFERENCIA',
        'INCI_DESCRIPCION',
        'INCI_FECHA',
        'INCI_HORA',

    ];

    public static function rules($id = 0)
    {
        $rules = [
            'VEHI_ID' => ['required', 'integer', 'exists:VEHICULOS,VEHI_ID'],
            'TERC_ID' => ['required', 'integer', 'exists:TERCEROS,TERC_ID'],
            'INCI_TIPO' => ['required', 'string', 'max:100'],
            'INCI_GRAVEDAD' => ['required', 'string', 'max:50'],
            'INCI_LUGAR' => ['required', 'string', 'max:100'],
            'INCI_REFERENCIA' => ['nullable', 'string', 'max:100'],
            'INCI_DESCRIPCION' => ['required', 'max:300'],
            'INCI_FECHA' => ['required', 'date'],
            'INCI_HORA' => ['required', 'date_format:H:i:s'],
        ];

        return $rules;
    }
}

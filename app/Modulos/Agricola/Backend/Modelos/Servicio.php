<?php

namespace App\Modulos\Agricola\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Nucleo\Backend\Modelos\UnidadNegocio;

class Servicio extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'SERVICIOS';

    protected $primaryKey = 'SERV_ID';

    protected $filterKey = 'SERV_DESCRIPCION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'SERV_FECHACREADO';

    const UPDATED_AT = 'SERV_FECHAMODIFICADO';

    const DELETED_AT = 'SERV_FECHAELIMINADO';

    protected $fillable = [
        'SERV_DESCRIPCION',
        'SERV_NOMBRECORTO',
        'SERV_COLOR',
        'UNNE_ID',
        'SERV_OBSERVACIONES',
        'SERV_UNIDADRENDIMIENTO',
    ];

    protected $noUppercase = [
        'SERV_COLOR',
    ];

    public static function rules($id = 0)
    {
        return [
            'SERV_DESCRIPCION' => ['max:100', 'required'],
            'SERV_NOMBRECORTO' => ['max:50', 'required'],
            'SERV_COLOR' => ['max:50', 'nullable'],
            'UNNE_ID' => ['numeric', 'required'],
            'SERV_OBSERVACIONES' => ['max:300', 'nullable'],
            'SERV_UNIDADRENDIMIENTO' => ['required', 'numeric'],
        ];
    }

    public function unidadnegocio()
    {
        $foreingKey = 'UNNE_ID';

        return $this->belongsTo(UnidadNegocio::class, $foreingKey);
    }
}

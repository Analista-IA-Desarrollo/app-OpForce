<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Pais extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'PAISES';

    protected $primaryKey = 'PAIS_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PAIS_FECHACREADO';

    const UPDATED_AT = 'PAIS_FECHAMODIFICADO';

    const DELETED_AT = 'PAIS_FECHAELIMINADO';

    protected $fillable = [
        'PAIS_CODIGO',
        'PAIS_ISO2',
        'PAIS_ISO3',
        'PAIS_ENABLED',
        'PAIS_NOMBRE',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'PAIS_CODIGO' => ['required', 'numeric', static::unique($id, 'PAIS_CODIGO')],
            'PAIS_ISO2' => ['required', 'size:2', static::unique($id, 'PAIS_ISO2')],
            'PAIS_ISO3' => ['required', 'size:3', static::unique($id, 'PAIS_ISO3')],
            'PAIS_ENABLED' => [],
            'PAIS_NOMBRE' => ['required', 'max:300', static::unique($id, 'PAIS_NOMBRE')],
        ];

        return $rules;
    }

    public function departamentos()
    {
        $foreingKey = 'PAIS_ID';

        return $this->hasMany(Departamento::class, $foreingKey);
    }
}

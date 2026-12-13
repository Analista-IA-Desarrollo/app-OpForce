<?php

namespace App\Modulos\Inventario\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class TallaDotacion extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TALLASDOTACIONES';

    protected $primaryKey = 'TADO_ID';

    protected $filterKey = 'TADO_NOMBRE';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TADO_FECHACREADO';

    const UPDATED_AT = 'TADO_FECHAMODIFICADO';

    const DELETED_AT = 'TADO_FECHAELIMINADO';

    protected $fillable = [
        'TADO_NOMBRE',
        'TADO_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'TADO_NOMBRE' => ['required', 'max:100', static::unique($id, 'TADO_NOMBRE')],
            'TADO_OBSERVACIONES' => ['max:300'],
        ];

        return $rules;
    }

    public function inventarios()
    {
        $foreingKey = 'TADO_ID';

        return $this->hasMany(Inventario::class, $foreingKey);
    }

    public function salidas()
    {
        $foreingKey = 'TADO_ID';

        return $this->hasMany(Salida::class, $foreingKey);
    }
}

<?php

namespace App\Modulos\Personal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class TarifaTerceroGrupo extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TARIFASTERCEROS_GRUPOS';

    protected $primaryKey = 'TATG_ID';

    protected $filterKey = 'TATG_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TATG_FECHACREADO';

    const UPDATED_AT = 'TATG_FECHAMODIFICADO';

    const DELETED_AT = 'TATG_FECHAELIMINADO';

    protected $fillable = [
        'TATG_CODIGO',
        'TATG_ACTIVO',
        'TATG_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'TATG_CODIGO' => [
                'required', 'max:20',
                static::unique($id, 'TATG_CODIGO'),
            ],
            'CLCO_ID' => ['nullable', 'numeric'],
            'TATG_ACTIVO' => ['required', 'in:true,false,1,0,ON,OFF'],
            'TATG_OBSERVACIONES' => ['nullable', 'max:300'],
        ];
    }

    public function tarifasclientes()
    {
        $foreingKey = 'TATG_ID';

        return $this->hasMany(TarifaTerceroCliente::class, $foreingKey);
    }

    public function tarifas()
    {
        $foreingKey = 'TATG_ID';

        return $this->hasMany(TarifaTercero::class, $foreingKey);
    }
}

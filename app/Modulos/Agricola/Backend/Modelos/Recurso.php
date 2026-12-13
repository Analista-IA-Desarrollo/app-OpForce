<?php

namespace App\Modulos\Agricola\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Facturacion\Backend\Modelos\Tarifa;
use App\Nucleo\Backend\Modelos\Proveedor;

class Recurso extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'RECURSOS';

    protected $primaryKey = 'RECU_ID';

    protected $filterKey = 'RECU_DESCRIPCION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'RECU_FECHACREADO';

    const UPDATED_AT = 'RECU_FECHAMODIFICADO';

    const DELETED_AT = 'RECU_FECHAELIMINADO';

    // Tipos disponibles para un recurso
    const TIPOS = ['MANOOBRA' => 'MANO DE OBRA', 'MAQUINARIA' => 'MAQUINARIA'];

    protected $fillable = [
        'RECU_CODIGO',
        'RECU_DESCRIPCION',
        'RECU_TIPO',
        'RECU_TRANSACCIONAL',
        'RECU_RENDIMIENTO',
        'RECU_TIPOPROPIETARIO',
        'PROV_ID',
        'RECU_OBRECUACIONES',
    ];

    protected $noUppercase = [];

    public static function rules($id = 0)
    {
        return [
            'RECU_CODIGO' => ['required', 'max:50', static::unique($id, 'RECU_CODIGO')],
            'RECU_DESCRIPCION' => ['max:100', 'required'],
            'RECU_TIPO' => ['in:'.implode(',', self::TIPOS), 'required'],
            'RECU_TRANSACCIONAL' => ['in:true,false,1,0,ON,OFF'],
            'RECU_RENDIMIENTO' => ['required', 'numeric'],
            'RECU_TIPOPROPIETARIO' => ['max:50', 'required'],
            'PROV_ID' => ['numeric', 'nullable'],
            'RECU_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function proveedor()
    {
        $foreingKey = 'PROV_ID';

        return $this->belongsTo(Proveedor::class, $foreingKey);
    }

    public function tarifas()
    {
        $foreingKey = 'RECU_ID';

        return $this->hasMany(Tarifa::class, $foreingKey);
    }
}

<?php

namespace App\Modulos\Activos\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Backend\Modelos\Proveedor;

class OrdenCompra extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'ORDENES_COMPRAS';

    protected $primaryKey = 'ORCO_ID';

    protected $filterKey = 'ORCO_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ORCO_FECHACREADO';

    const UPDATED_AT = 'ORCO_FECHAMODIFICADO';

    const DELETED_AT = 'ORCO_FECHAELIMINADO';

    protected $fillable = [
        'ORCO_FECHAAUTORIZADO',
        'ORCO_VALOR',
        'USER_ID',
        'ORTR_ID',
        'EMPL_ID',
        'PROV_ID',
        'ORCO_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'ORCO_FECHAAUTORIZADO' => ['date', 'nullable'],
            'ORCO_VALOR' => ['numeric', 'required'],
            'USER_ID' => ['numeric', 'required'],
            'ORTR_ID' => ['numeric', 'nullable'],
            'EMPL_ID' => ['numeric', 'nullable'],
            'PROV_ID' => ['numeric', 'required'],
            'ORCO_OBSERVACIONES' => ['max:300', 'nullable'],
        ];

        return $rules;
    }

    public function usuario()
    {
        $foreingKey = 'USER_ID';

        return $this->belongsTo(User::class, $foreingKey);
    }

    public function ordentrabajo()
    {
        $foreingKey = 'ORTR_ID';

        return $this->belongsTo(OrdenTrabajo::class, $foreingKey);
    }

    public function empleador()
    {
        $foreingKey = 'EMPL_ID';

        return $this->belongsTo(Empleador::class, $foreingKey);
    }

    public function proveedor()
    {
        $foreingKey = 'PROV_ID';

        return $this->belongsTo(Proveedor::class, $foreingKey);
    }
}

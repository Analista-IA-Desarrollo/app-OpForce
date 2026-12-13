<?php

namespace App\Modulos\Activos\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Nucleo\Backend\Modelos\Proveedor;

class MantenimientoInsumo extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'MANTENIMIENTOS_INSUMOS';

    protected $primaryKey = 'MAIN_ID';

    protected $filterKey = 'MAIN_CODIGO';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'MAIN_FECHACREADO';

    const UPDATED_AT = 'MAIN_FECHAMODIFICADO';

    const DELETED_AT = 'MAIN_FECHAELIMINADO';

    protected $fillable = [
        'MAIN_DESCRIPCION',
        'MAIN_MARCA',
        'MAIN_CANTIDAD',
        'MAIN_UNIDADMEDIDA',
        'ORTR_ID',
        'PROV_ID',
        'MAIN_VALORUNITARIO',
        'MAIN_CANTIDADCOMPRA',
        'MAIN_VALORIVA',
        'MAIN_VALORTOTAL',
        'MAIN_OBSERVACIONES',
        'PROD_ID',
        'CPRO_ID',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'MAIN_DESCRIPCION' => ['max:300', 'required'],
            'MAIN_MARCA' => ['max:50', 'required'],
            'MAIN_CANTIDAD' => ['numeric', 'required'],
            'MAIN_UNIDADMEDIDA' => ['max:10', 'required'],
            'ORTR_ID' => ['numeric', 'required'],
            'PROV_ID' => ['numeric', 'nullable'],
            'MAIN_VALORUNITARIO' => ['numeric', 'nullable'],
            'MAIN_CANTIDADCOMPRA' => ['numeric', 'nullable'],
            'MAIN_VALORIVA' => ['numeric', 'nullable'],
            'MAIN_VALORTOTAL' => ['numeric', 'nullable'],
            'MAIN_OBSERVACIONES' => ['max:300', 'nullable'],
        ];

        return $rules;
    }

    public function ordentrabajo()
    {
        $foreingKey = 'ORTR_ID';

        return $this->belongsTo(OrdenTrabajo::class, $foreingKey);
    }

    public function proveedor()
    {
        $foreingKey = 'PROV_ID';

        return $this->belongsTo(Proveedor::class, $foreingKey);
    }
}

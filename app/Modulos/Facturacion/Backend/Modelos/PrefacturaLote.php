<?php

namespace App\Modulos\Facturacion\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Facturacion\Backend\Validaciones\Reglas\PrefacturaLoteValidDateRange;
use App\Nucleo\Backend\Modelos\Cliente;

class PrefacturaLote extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'PREFACTURAS_LOTES';

    protected $primaryKey = 'PFLO_ID';

    protected $filterKey = 'PFLO_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PFLO_FECHACREADO';

    const UPDATED_AT = 'PFLO_FECHAMODIFICADO';

    const DELETED_AT = 'PFLO_FECHAELIMINADO';

    protected $casts = [
        'PFLO_FECHADESDE' => 'date:Y-m-d',
        'PFLO_FECHAHASTA' => 'date:Y-m-d',
    ];

    protected $fillable = [
        'PFLO_FECHADESDE',
        'PFLO_FECHAHASTA',
    ];

    public static function rules($id = 0)
    {
        return [
            'PFLO_FECHADESDE' => ['required', 'date', $id == 0 ? new PrefacturaLoteValidDateRange : null],
            'PFLO_FECHAHASTA' => ['required', 'date', 'after:PFLO_FECHADESDE'],
        ];
    }

    public function apuntamientos()
    {
        return $this->hasManyThrough(
            Apuntamiento::class,
            Prefactura::class,
            'PFLO_ID',
            'PRFA_ID',
            'PFLO_ID',
            'PRFA_ID'
        );
    }

    public function prefacturas()
    {
        $foreingKey = 'PFLO_ID';

        return $this->hasMany(Prefactura::class, $foreingKey);
    }

    public function clientes()
    {
        return $this->hasManyThrough(
            Cliente::class,
            Prefactura::class,
            'PFLO_ID',
            'CLIE_ID',
            'PFLO_ID',
            'CLIE_ID'
        );
    }
}

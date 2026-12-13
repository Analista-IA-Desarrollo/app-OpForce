<?php

namespace App\Modulos\Personal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;
use App\Nucleo\Backend\Modelos\Cliente;

class TarifaTerceroCliente extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TARIFASTERCEROS_CLIENTES';

    protected $primaryKey = 'TATC_ID';

    protected $filterKey = 'TATC_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TATC_FECHACREADO';

    const UPDATED_AT = 'TATC_FECHAMODIFICADO';

    const DELETED_AT = 'TATC_FECHAELIMINADO';

    protected $fillable = [
        'TATG_ID',
        'CLIE_ID',
        'CLCO_ID',
        'TATC_ACTIVO',
        'TATC_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'TATG_ID' => ['required', 'numeric'],
            'CLIE_ID' => [
                'required', 'numeric',
                static::uniqueWith($id, ['TATG_ID', 'CLCO_ID']),
            ],
            'CLCO_ID' => ['nullable', 'numeric'],
            'TATC_ACTIVO' => ['required', 'in:true,false,1,0,ON,OFF'],
            'TATC_OBSERVACIONES' => ['nullable', 'max:300'],
        ];
    }

    public function grupo()
    {
        $foreingKey = 'TATG_ID';

        return $this->belongsTo(TarifaTerceroGrupo::class, $foreingKey);
    }

    public function cliente()
    {
        $foreingKey = 'CLIE_ID';

        return $this->belongsTo(Cliente::class, $foreingKey);
    }

    public function contrato()
    {
        $foreingKey = 'CLCO_ID';

        return $this->belongsTo(ClienteContrato::class, $foreingKey);
    }
}

<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcCliente extends ModelWithSoftDeletes
{
    use HasFactory;

    protected $table = 'CC_CLIENTES';

    protected $primaryKey = 'CLIENTE_ID';

    protected $filterKey = 'CLIENTE_NOMBRE';

    // Traza
    const CREATED_AT = 'CLIENTE_FECHACREADO';

    const UPDATED_AT = 'CLIENTE_FECHAMODIFICADO';

    const DELETED_AT = 'CLIENTE_FECHAELIMINADO';

    // Generación automática del código del cliente
    protected static function booted()
    {
        static::creating(function ($cliente) {

            $ultimoCodigo = static::withTrashed()->where('CLIENTE_CODIGO', 'like', 'CLI%')
                ->get(['CLIENTE_CODIGO'])
                ->map(function ($item) {
                    return (int) substr($item->CLIENTE_CODIGO, 3);
                })
                ->max();

            $numero = ($ultimoCodigo ?? 0) + 1;

            $cliente->CLIENTE_CODIGO = 'CLI'.str_pad($numero, 3, '0', STR_PAD_LEFT);
        });
    }

    protected $fillable = [
        'CLIENTE_CODIGO',
        'CLIENTE_NOMBRE',
        'CLIENTE_ESTADO',
        'CLIENTE_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'CLIENTE_CODIGO' => [
                'nullable',
                'string',
                'max:20',
            ],

            'CLIENTE_NOMBRE' => [
                'required',
                'string',
                'max:100',
                static::unique($id, 'CLIENTE_NOMBRE'),
            ],

            'CLIENTE_ESTADO' => [
                'required',
                'in:ACTIVO,INACTIVO',
            ],

            'CLIENTE_OBSERVACIONES' => [
                'nullable',
                'string',
                'max:300',
            ],
        ];
    }
}

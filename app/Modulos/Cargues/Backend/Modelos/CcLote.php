<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcLote extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_LOTES';

    protected $primaryKey = 'LOTE_ID';

    protected $filterKey = 'LOTE_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'LOTE_FECHACREADO';

    const UPDATED_AT = 'LOTE_FECHAMODIFICADO';

    const DELETED_AT = 'LOTE_FECHAELIMINADO';

    protected $fillable = [
        'CPRO_ID',
        'LOTE_NUMERO',
        'LOTE_CANTIDAD',
        'LOTE_DESCRIPCION',
        'LOTE_BULTOS_PACTADOS',
        'LOTE_BULTOS_REALES',
        'LOTE_PESO_REAL_KG',
        'LOTE_DESCOSIDOS',
        'LOTE_ROTOS',
        'LOTE_PARTE_A',
        'LOTE_PARTE_B',
        'LOTE_PARTE_C',
        'LOTE_PARTE_D',
        'LOTE_PARTE_E',
        'LOTE_PARTE_F',

    ];

    public function cargueProducto()
    {
        return $this->belongsTo(
            CcCargueProducto::class,
            'CPRO_ID',
            'CPRO_ID'
        );
    }

    public static function rules($id = 0)
    {
        $rules = [
            'CPRO_ID' => ['required', 'numeric'],
            'LOTE_NUMERO' => ['required', 'string', 'max:100'],
            'LOTE_CANTIDAD' => ['required', 'integer'],

            'LOTE_BULTOS_PACTADOS' => ['required', 'integer', 'min:1'],
            'LOTE_BULTOS_REALES' => ['required', 'integer', 'min:1'],
            'LOTE_PESO_REAL_KG' => ['required', 'numeric', 'min:0'],
            'LOTE_DESCOSIDOS' => ['nullable', 'integer', 'min:0'],
            'LOTE_ROTOS' => ['nullable', 'integer', 'min:0'],

            'LOTE_DESCRIPCION' => ['required', 'string', 'max:300'],
        ];

        return $rules;
    }
}

<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use Illuminate\Database\Eloquent\Model;

/**
 * Movimiento: suben / bajan N de una categoría en una parada. Es la unidad mínima auditable:
 * no se edita; una corrección es otro movimiento de origen AJUSTE (cantidad ±, autor y motivo).
 */
class Movimiento extends Model
{
    use ConTraza;

    public const TRAZA = 'MOVI';

    protected $table = 'FLU_MOVIMIENTOS';

    protected $primaryKey = 'MOVI_ID';

    const CREATED_AT = 'MOVI_FECHACREADO';

    const UPDATED_AT = 'MOVI_FECHAMODIFICADO';

    public const TIPOS = ['SUBE', 'BAJA'];

    public const CATEGORIAS = ['PERSONAS', 'SEMOVIENTES', 'MOTOS', 'BULTOS_REMESA', 'BULTOS_AGRICOLA', 'BULTOS_CONSTRUCCION'];

    protected $guarded = ['MOVI_ID'];

    protected $casts = ['MOVI_CANTIDAD' => 'integer', 'MOVI_HORADISPOSITIVO' => 'datetime'];

    public function parada()
    {
        return $this->belongsTo(Parada::class, 'PRDA_ID', 'PRDA_ID');
    }
}

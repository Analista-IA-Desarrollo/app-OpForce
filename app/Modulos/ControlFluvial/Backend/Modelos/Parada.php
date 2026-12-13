<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use Illuminate\Database\Eloquent\Model;

/** Parada: llegada y zarpe en una zona. PROPUESTA → CONFIRMADA | SIN_CONFIRMAR (→ CONFIRMADA por el supervisor) | DESCARTADA. */
class Parada extends Model
{
    use ConTraza;

    public const TRAZA = 'PRDA';

    protected $table = 'FLU_PARADAS';

    protected $primaryKey = 'PRDA_ID';

    const CREATED_AT = 'PRDA_FECHACREADO';

    const UPDATED_AT = 'PRDA_FECHAMODIFICADO';

    public const ESTADOS = ['PROPUESTA', 'CONFIRMADA', 'SIN_CONFIRMAR', 'DESCARTADA'];

    protected $guarded = ['PRDA_ID'];

    protected $casts = [
        'PRDA_LLEGADA' => 'datetime', 'PRDA_ZARPE' => 'datetime', 'PRDA_FECHAREVISION' => 'datetime',
        'PRDA_LAT' => 'float', 'PRDA_LNG' => 'float', 'PRDA_PRECISION' => 'float', 'PRDA_RADIO' => 'integer',
        'PRDA_SOSPECHOSO' => 'boolean', 'PRDA_INDICIOS' => 'array',
    ];

    public function viaje()
    {
        return $this->belongsTo(Viaje::class, 'VIAJ_ID', 'VIAJ_ID');
    }

    public function zona()
    {
        return $this->belongsTo(Zona::class, 'ZONA_ID', 'ZONA_ID');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'PRDA_ID', 'PRDA_ID')->orderBy('MOVI_ID');
    }
}

<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use Illuminate\Database\Eloquent\Model;

/** Cambio de centro, radio, polígono o estado de una zona (con autor y fecha). Solo se agrega. */
class ZonaHistorial extends Model
{
    use ConTraza;

    public const TRAZA = 'ZOHI';

    protected $table = 'FLU_ZONAS_HISTORIAL';

    protected $primaryKey = 'ZOHI_ID';

    const CREATED_AT = 'ZOHI_FECHACREADO';

    const UPDATED_AT = 'ZOHI_FECHAMODIFICADO';

    protected $guarded = ['ZOHI_ID'];

    protected $casts = ['ZOHI_ANTES' => 'array', 'ZOHI_DESPUES' => 'array', 'ZOHI_FECHACREADO' => 'datetime'];

    public function zona()
    {
        return $this->belongsTo(Zona::class, 'ZONA_ID', 'ZONA_ID');
    }
}

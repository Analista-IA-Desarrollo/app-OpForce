<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use Illuminate\Database\Eloquent\Model;

/** Novedad del viaje: clima, avería, retraso, seguridad u otro, con foto opcional. */
class Novedad extends Model
{
    use ConTraza;

    public const TRAZA = 'NOVE';

    protected $table = 'FLU_NOVEDADES';

    protected $primaryKey = 'NOVE_ID';

    const CREATED_AT = 'NOVE_FECHACREADO';

    const UPDATED_AT = 'NOVE_FECHAMODIFICADO';

    public const TIPOS = ['CLIMA', 'AVERIA', 'RETRASO', 'SEGURIDAD', 'OTRO'];

    public const GRAVEDADES = ['BAJA', 'MEDIA', 'ALTA'];

    protected $guarded = ['NOVE_ID'];

    protected $casts = ['NOVE_HORA' => 'datetime', 'NOVE_FECHAREVISION' => 'datetime', 'NOVE_LAT' => 'float', 'NOVE_LNG' => 'float'];

    public function jornada()
    {
        return $this->belongsTo(Jornada::class, 'JORN_ID', 'JORN_ID');
    }

    public function parada()
    {
        return $this->belongsTo(Parada::class, 'PRDA_ID', 'PRDA_ID');
    }
}

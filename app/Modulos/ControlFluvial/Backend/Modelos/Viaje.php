<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use Illuminate\Database\Eloquent\Model;

/** Viaje: tramo cabecera → cabecera. Cada uno será una fila de TIEMPOS_FLUVIALES (Fase 3). */
class Viaje extends Model
{
    use ConTraza;

    public const TRAZA = 'VIAJ';

    protected $table = 'FLU_VIAJES';

    protected $primaryKey = 'VIAJ_ID';

    const CREATED_AT = 'VIAJ_FECHACREADO';

    const UPDATED_AT = 'VIAJ_FECHAMODIFICADO';

    protected $guarded = ['VIAJ_ID'];

    protected $casts = ['VIAJ_INICIO' => 'datetime', 'VIAJ_FIN' => 'datetime', 'VIAJ_KM' => 'float'];

    public function jornada()
    {
        return $this->belongsTo(Jornada::class, 'JORN_ID', 'JORN_ID');
    }

    public function paradas()
    {
        return $this->hasMany(Parada::class, 'VIAJ_ID', 'VIAJ_ID')->orderBy('PRDA_LLEGADA');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'VIAJ_ID', 'VIAJ_ID');
    }
}

<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use Illuminate\Database\Eloquent\Model;

/** Punto GPS de la lancha (solo con jornada abierta). Append-only. */
class Rastro extends Model
{
    protected $table = 'FLU_RASTRO';

    protected $primaryKey = 'RAST_ID';

    public $timestamps = false;

    protected $guarded = ['RAST_ID'];

    protected $casts = ['RAST_TOMADO' => 'datetime', 'RAST_SUBIDO' => 'datetime', 'RAST_LAT' => 'float', 'RAST_LNG' => 'float',
        'RAST_PRECISION' => 'float', 'RAST_VELOCIDAD' => 'float'];
}

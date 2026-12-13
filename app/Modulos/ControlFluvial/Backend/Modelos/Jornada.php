<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use App\Models\User;
use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use Illuminate\Database\Eloquent\Model;

/** Jornada: un día de trabajo de una lancha. ABIERTA → CERRADA → CONSOLIDADA (Fase 3). */
class Jornada extends Model
{
    use ConTraza;

    public const TRAZA = 'JORN';

    protected $table = 'FLU_JORNADAS';

    protected $primaryKey = 'JORN_ID';

    const CREATED_AT = 'JORN_FECHACREADO';

    const UPDATED_AT = 'JORN_FECHAMODIFICADO';

    public const ESTADOS = ['ABIERTA', 'CERRADA', 'CONSOLIDADA'];

    protected $guarded = ['JORN_ID'];

    protected $casts = [
        'JORN_FECHA' => 'date', 'JORN_ABIERTA' => 'datetime', 'JORN_CERRADA' => 'datetime',
        'JORN_TRIPULACION' => 'array', 'JORN_RESUMEN' => 'array',
        'JORN_HOROMETROINI' => 'float', 'JORN_HOROMETROFIN' => 'float',
        'JORN_CONSOLIDADA' => 'datetime', 'JORN_CONSOLIDACION' => 'array',
    ];

    public function scopeVigentes($q)
    {
        return $q->whereNull('JORN_FECHAELIMINADO');
    }

    public function viajes()
    {
        return $this->hasMany(Viaje::class, 'JORN_ID', 'JORN_ID')->orderBy('VIAJ_NUMERO')->orderBy('VIAJ_INICIO');
    }

    public function novedades()
    {
        return $this->hasMany(Novedad::class, 'JORN_ID', 'JORN_ID')->orderBy('NOVE_HORA');
    }

    public function ruta()
    {
        return $this->belongsTo(Ruta::class, 'RUTA_ID', 'RUTA_ID');
    }

    public function usuario()
    {
        return $this->belongsTo(User::class, 'USER_ID', 'id');
    }
}

<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use Illuminate\Database\Eloquent\Model;

/**
 * Ruta / servicio: secuencia ordenada de zonas + línea guía sobre el agua. RUTA_CODIGO enlaza con
 * el selector TIFL_RUTA (R001…) que usa TIEMPOS_FLUVIALES, para consolidar en Fase 3.
 */
class Ruta extends Model
{
    use ConTraza;

    public const TRAZA = 'RUTA';

    protected $table = 'FLU_RUTAS';

    protected $primaryKey = 'RUTA_ID';

    const CREATED_AT = 'RUTA_FECHACREADO';

    const UPDATED_AT = 'RUTA_FECHAMODIFICADO';

    protected $guarded = ['RUTA_ID'];

    protected $casts = ['RUTA_LINEAGUIA' => 'array', 'RUTA_ACTIVA' => 'boolean'];

    public function scopeVigentes($q)
    {
        return $q->whereNull('RUTA_FECHAELIMINADO');
    }

    public function paradas()
    {
        return $this->hasMany(RutaZona::class, 'RUTA_ID', 'RUTA_ID')->orderBy('RUZO_ORDEN');
    }

    public function paraMapa(): array
    {
        return [
            'id' => $this->RUTA_ID, 'codigo' => $this->RUTA_CODIGO, 'nombre' => $this->RUTA_NOMBRE, 'servicio' => $this->RUTA_SERVICIO,
            'color' => $this->RUTA_COLOR, 'linea' => $this->RUTA_LINEAGUIA, 'activa' => (bool) $this->RUTA_ACTIVA, 'nota' => $this->RUTA_NOTA,
            'zonas' => $this->paradas->map(fn (RutaZona $p) => [
                'zona_id' => $p->ZONA_ID, 'orden' => $p->RUZO_ORDEN, 'obligatoria' => (bool) $p->RUZO_OBLIGATORIA,
                'hora' => $p->RUZO_HORAOBJETIVO ? substr($p->RUZO_HORAOBJETIVO, 0, 5) : null,
            ])->values()->all(),
        ];
    }
}

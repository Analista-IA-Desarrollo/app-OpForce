<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use Illuminate\Database\Eloquent\Model;

/** Zona dentro de la secuencia de una ruta (orden, obligatoria, hora objetivo). */
class RutaZona extends Model
{
    protected $table = 'FLU_RUTA_ZONAS';

    protected $primaryKey = 'RUZO_ID';

    public $timestamps = false;

    protected $guarded = ['RUZO_ID'];

    protected $casts = ['RUZO_OBLIGATORIA' => 'boolean', 'RUZO_ORDEN' => 'integer'];

    public function zona()
    {
        return $this->belongsTo(Zona::class, 'ZONA_ID', 'ZONA_ID');
    }
}

<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use Illuminate\Database\Eloquent\Model;

/** Evento recibido de un celular (append-only; idempotente por SYNC_UUID). */
class Sincronizacion extends Model
{
    protected $table = 'FLU_SINCRONIZACION';

    protected $primaryKey = 'SYNC_ID';

    public $timestamps = false;

    protected $guarded = ['SYNC_ID'];

    protected $casts = ['SYNC_PAYLOAD' => 'array', 'SYNC_RECIBIDO' => 'datetime', 'SYNC_HORADISPOSITIVO' => 'datetime'];
}

<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Model;

/**
 * Bitácora de la operación (antes «activity»): solo se agrega, nunca se edita ni se borra.
 * Alimenta el Historial y los avisos del panel. Los tipos son los mismos de la app original.
 */
class Bitacora extends Model
{
    protected $table = 'IDG_BITACORA';

    protected $primaryKey = 'BITA_ID';

    public $timestamps = false;

    protected $dateFormat = 'Y-m-d H:i:s.v';

    protected $fillable = ['BODE_ID', 'BITA_TIPO', 'BITA_MENSAJE', 'BITA_FAMILIA', 'PERS_ID', 'BITA_PERSONA', 'BITA_CANTIDAD', 'BITA_ACTOR', 'BITA_ACTORNOMBRE', 'BITA_FECHA', 'BITA_FIREBASEID'];

    protected $casts = ['BITA_FECHA' => 'datetime'];

    public function paraVista(): array
    {
        return [
            'id' => $this->BITA_ID,
            'type' => $this->BITA_TIPO,
            'message' => $this->BITA_MENSAJE,
            'zoneCode' => $this->BITA_FAMILIA,
            'armadorId' => $this->PERS_ID,
            'armadorName' => $this->BITA_PERSONA,
            'quantity' => $this->BITA_CANTIDAD,
            'actorName' => $this->BITA_ACTORNOMBRE,
            'createdAt' => $this->BITA_FECHA?->getTimestampMs(),
        ];
    }
}

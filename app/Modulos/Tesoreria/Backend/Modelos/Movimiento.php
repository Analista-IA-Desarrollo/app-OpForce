<?php

namespace App\Modulos\Tesoreria\Backend\Modelos;

use Illuminate\Database\Eloquent\Model;

/**
 * Una línea del auxiliar contable (una fila de BASE). Sin traza ni auditoría por fila: son decenas de miles
 * por carga y se insertan por lotes. La traza está en la carga (FIN_CARGAS).
 */
class Movimiento extends Model
{
    protected $table = 'FIN_MOVIMIENTOS';

    protected $primaryKey = 'FIMO_ID';

    public $timestamps = false;

    protected $guarded = ['FIMO_ID'];

    protected $casts = ['FIMO_EXTRA' => 'array', 'FIMO_FECHA' => 'date', 'FIMO_SALDO' => 'float', 'FIMO_DEBITO' => 'float', 'FIMO_CREDITO' => 'float'];

    public function carga()
    {
        return $this->belongsTo(Carga::class, 'FICA_ID', 'FICA_ID');
    }
}

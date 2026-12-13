<?php

namespace App\Modulos\Tic\Backend\Modelos;

use Illuminate\Database\Eloquent\Model;

/**
 * Marca de «ya avisé» o contador de un proceso automático (reemplaza las propiedades del script del original:
 * rc_, sa_, av_, ri_, es_, ev_, tv_, MU_, IM_, ult_*). Único por (TIAV_TIPO, TIAV_CLAVE).
 */
class AvisoTi extends Model
{
    protected $table = 'TIC_AVISOS';

    protected $primaryKey = 'TIAV_ID';

    public $timestamps = false;

    protected $guarded = ['TIAV_ID'];

    protected $casts = ['TIAV_ULTIMO' => 'datetime', 'TIAV_DATOS' => 'array'];

    /** Registra (o actualiza) una marca y devuelve el modelo. */
    public static function marcar(string $tipo, string $clave, ?int $contador = null, ?array $datos = null): self
    {
        $a = static::query()->firstOrNew(['TIAV_TIPO' => $tipo, 'TIAV_CLAVE' => mb_substr($clave, 0, 80)]);
        $a->TIAV_CONTADOR = $contador ?? ((int) $a->TIAV_CONTADOR + 1);
        $a->TIAV_ULTIMO = now();
        if ($datos !== null) {
            $a->TIAV_DATOS = $datos;
        }
        $a->save();

        return $a;
    }
}

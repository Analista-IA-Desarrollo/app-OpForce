<?php

namespace App\Modulos\Indega\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Base de los modelos de INDEGA: traza, auditoría y borrado lógico de OpForce (ModelWithSoftDeletes)
 * más el manejo de tiempos en milisegundos, que es como trabaja el cronómetro del armador.
 */
abstract class ModeloIndega extends ModelWithSoftDeletes
{
    /** Las columnas de tiempo operativo son timestamp(3). */
    protected $dateFormat = 'Y-m-d H:i:s.v';

    public static function rules($id = 0)
    {
        return [];
    }

    /** Epoch en milisegundos de una columna de fecha (null si está vacía). */
    public function ms(string $columna): ?int
    {
        $v = $this->{$columna};

        return $v ? (int) Carbon::parse($v)->getTimestampMs() : null;
    }

    /** Carbon a partir de epoch ms (o null). */
    public static function desdeMs(?int $ms): ?Carbon
    {
        return $ms ? Carbon::createFromTimestampMs($ms, config('app.timezone')) : null;
    }

    /** Ahora con milisegundos. */
    public static function ahora(): Carbon
    {
        return Carbon::now();
    }
}

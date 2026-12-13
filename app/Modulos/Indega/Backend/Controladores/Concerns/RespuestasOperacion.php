<?php

namespace App\Modulos\Indega\Backend\Controladores\Concerns;

use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;

/**
 * Respuestas comunes de las pantallas del día completo: una regla de negocio que no se cumple
 * (\DomainException) llega como 422 con su mensaje; lo demás sigue el manejo normal de Laravel.
 */
trait RespuestasOperacion
{
    /** Ejecuta la acción; devuelve {ok, mensaje, …extra} o 422 con el motivo. $fn puede devolver un arreglo extra. */
    protected function intentar(callable $fn, string|callable $mensaje): JsonResponse
    {
        try {
            $r = $fn();
        } catch (\DomainException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }
        $extra = is_array($r) ? $r : [];

        return response()->json(['ok' => true, 'mensaje' => is_callable($mensaje) ? $mensaje($r) : $mensaje] + $extra);
    }

    /** 404 si el registro no es de la bodega del panel. */
    protected function deEstaBodega(Model $m): void
    {
        abort_unless((int) $m->BODE_ID === (int) Contexto::bodega()->BODE_ID, 404);
    }
}

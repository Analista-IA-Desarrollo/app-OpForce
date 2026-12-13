<?php

namespace App\Modulos\Agricola\Backend\Validaciones\Reglas;

use App\Modulos\Agricola\Backend\Modelos\OrdenRecurso;
use App\Modulos\Agricola\Backend\Modelos\OrdenServicio;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class OrdenRecursoAvanceTope implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $actionMethod = request()->route()->getActionMethod();
        $ordenRecurso = OrdenRecurso::find(request('ORRE_ID'));
        if (! $ordenRecurso) {
            $fail('Orden Recurso no existe');
        }

        if ($actionMethod != 'update') {
            $nuevoAvance = $ordenRecurso->avance + $value;
            if ($nuevoAvance > (float) $ordenRecurso->ORRE_CANTIDAD) {
                $fail('Supera valor definido en O.S');
            }

            // Bloque para cerrar la O.S cuando la cantidad en apuntamientos sea igual a la definida en la configuración
            // *** Esto se debe migrar a un evento, no debe estar en una validación. ***
            if ($nuevoAvance == $ordenRecurso->ORRE_CANTIDAD) {
                $ordenServicio = OrdenServicio::findOrFail($ordenRecurso->ORSE_ID);
                // $ordenServicio->ORSE_FECHACIERRE = Carbon::now()->toDateTimeString();
                $ordenServicio->ORSE_FECHACIERRE = Carbon::parse(request('APUN_FECHA'))->toDateTimeString();
                $ordenServicio->ORSE_OBSERVACIONES .= 'O.S cerrada porque se ha completado la cantidad en apuntamientos';
                $ordenServicio->save();
            }
        }
    }
}

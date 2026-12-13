<?php

namespace App\Modulos\Facturacion\Backend\Validaciones\Reglas;

use App\Modulos\Facturacion\Backend\Modelos\Tarifa;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class TarifaExistente implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $actionMethod = request()->route()->getActionMethod();

        if ($actionMethod != 'update') {
            // Buscar tarifas existentes
            $exist = Tarifa::where('CLIE_ID', request()->input('CLIE_ID'))
                ->where('SERV_ID', request()->input('SERV_ID'))
                ->where('ZONA_ID', request()->input('ZONA_ID'))
                ->where('RECU_ID', request()->input('RECU_ID'))
                ->where('CARG_ID', request()->input('CARG_ID'))
                ->where('UNME_ID', request()->input('UNME_ID'))
                ->where('CLCO_ID', request()->input('CLCO_ID'))
                ->exists();

            if ($exist) {
                $fail('La Tarifa ya existe para el cliente con estas condiciones.');
            }
        }
    }
}

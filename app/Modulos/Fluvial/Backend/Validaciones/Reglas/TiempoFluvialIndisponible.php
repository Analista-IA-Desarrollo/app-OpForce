<?php

namespace App\Modulos\Fluvial\Backend\Validaciones\Reglas;

use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvialIndisponibilidad;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class TiempoFluvialIndisponible implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $dateIni = request()->get('TIFL_FECHA_INICIO');
        $embar = request()->get('TIFL_EMBARCACION');
        $indisp = TiempoFluvialIndisponibilidad::where('TIFL_EMBARCACION', $embar)
            ->where('TIFL_FECHA_INICIO', '<=', $dateIni)
            ->where('TIFL_FECHA_FIN', '>=', $dateIni)
            ->exists();

        if ($indisp) {
            $fail('La embarcación se encuentra indisponible en la fecha seleccionada.');
        }
    }
}

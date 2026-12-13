<?php

namespace App\Modulos\Facturacion\Backend\Validaciones\Reglas;

use App\Modulos\Facturacion\Backend\Modelos\PrefacturaLote;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Los lotes de prefactura van seguidos, sin huecos ni cruces: cada lote empieza
 * el día siguiente al fin del último. Así ningún día queda sin facturar ni se
 * factura dos veces. Los mensajes dicen al usuario qué fecha poner y por qué.
 */
class PrefacturaLoteValidDateRange implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $startDate = request()->input('PFLO_FECHADESDE');
        $endDate = request()->input('PFLO_FECHAHASTA');

        $lastDate = PrefacturaLote::max('PFLO_FECHAHASTA');

        if (isset($lastDate)) {
            $ultimo = Carbon::parse($lastDate);
            $siguiente = $ultimo->copy()->addDay();
            if ($startDate !== $siguiente->format('Y-m-d')) {
                $fail('El último lote de prefactura terminó el '.$ultimo->format('d/m/Y')
                    .'. Los lotes van seguidos para que ningún día quede sin facturar, así que la Fecha inicio debe ser el '
                    .$siguiente->format('d/m/Y').'. Cámbiela y vuelva a consultar.');

                return;
            }
        }

        // Con las fechas al revés ya avisa la regla «after»; no hay cruce que buscar.
        if (! $endDate || $endDate < $startDate) {
            return;
        }

        // Buscar solapamientos
        $exist = PrefacturaLote::where(function ($query) use ($startDate, $endDate) {
            $query->whereBetween('PFLO_FECHADESDE', [$startDate, $endDate])
                ->orWhereBetween('PFLO_FECHAHASTA', [$startDate, $endDate])
                ->orWhere(function ($query) use ($startDate, $endDate) {
                    $query->where('PFLO_FECHADESDE', '<=', $startDate)
                        ->where('PFLO_FECHAHASTA', '>=', $endDate);
                });
        })->exists();

        if ($exist) {
            $fail('Ya existe un lote de prefactura con fechas dentro de este rango. Elija fechas que no se crucen con un lote anterior.');
        }
    }
}

<?php

namespace App\Modulos\Facturacion\Backend\Validaciones\Reglas;

use App\Modulos\Agricola\Backend\Modelos\OrdenServicio;
use App\Modulos\Facturacion\Backend\Modelos\PrefacturaLote;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Translation\PotentiallyTranslatedString;

class PrefacturacionAbierta implements ValidationRule
{
    /**
     * Run the validation rule.
     *
     * @param  Closure(string): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        // Cliente asociado al apuntamiento.
        $clieId = request()->input('CLIE_ID');

        // Contrato asociado al apuntamiento obtenido desde la Orden de Servicio.
        $clcoId = OrdenServicio::find(request()->input('ORSE_ID'))?->CLCO_ID;

        // Fecha del apuntamiento.
        $date = Carbon::parse($value);

        // Lotes de prefactura que coincidan con la fecha, ciente y contrato.
        $lotePref = PrefacturaLote::with('prefacturas')->whereHas('prefacturas', function ($query) use ($clieId, $clcoId) {
            $query->where('CLCO_ID', $clcoId)
                ->where('CLIE_ID', $clieId);
        })
            ->where(function ($query) use ($date) {
                $query->where('PFLO_FECHADESDE', '<=', $date)
                    ->where('PFLO_FECHAHASTA', '>=', $date);
            })->first();

        // Si existe un lote creado, no se debe permitir agregar el apuntamiento.
        if (isset($lotePref)) {
            $fail('Fecha prefacturada en lote '.$lotePref->getKey());
        }
    }
}

<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Controladores\Concerns\RespuestasOperacion;
use App\Modulos\Indega\Backend\Modelos\TarifaLogistica;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Facturacion\ServiciosBodegaServicio as S;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;

/**
 * Tarifas de bodega: valor de cada servicio (caja, pallet, kit, cargue, hora extra) por cliente de OpForce, con vigencia,
 * y el conteo de servicios del periodo. La prefactura se hace en Administrativa › Facturación › Lotes de prefactura.
 * Exige «indega-facturar».
 */
class TarifasControlador extends Controller
{
    use RespuestasOperacion;

    public function __construct(protected S $s) {}

    public function tablero(Request $request)
    {
        $b = Contexto::bodega();
        $desde = $request->query('desde') ?: now()->startOfMonth()->toDateString();
        $hasta = $request->query('hasta') ?: now()->toDateString();
        $dias = $this->s->contar($b, Carbon::parse($desde)->startOfDay(), Carbon::parse($hasta)->endOfDay());
        $totales = array_fill_keys(array_keys(S::SERVICIOS), 0);
        foreach ($dias as $c) {
            foreach ($c as $k => $v) {
                $totales[$k] = round($totales[$k] + $v, 2);
            }
        }

        return response()->json(['tarifas' => $this->s->tarifas($b), 'clientes' => $this->s->clientes(), 'servicios' => S::SERVICIOS,
            'conteo' => ['desde' => $desde, 'hasta' => $hasta, 'totales' => $totales]]);
    }

    protected function reglas(): array
    {
        return ['clienteId' => ['required', 'integer', 'exists:CLIENTES,CLIE_ID'], 'servicio' => ['required', 'in:'.implode(',', array_keys(S::SERVICIOS))],
            'valor' => ['required', 'numeric', 'min:0'], 'desde' => ['required', 'date_format:Y-m-d'], 'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'nota' => ['nullable', 'string', 'max:200']];
    }

    public function guardar(Request $request)
    {
        $this->s->guardarTarifa(Contexto::bodega(), $request->validate($this->reglas()));

        return response()->json(['ok' => true, 'mensaje' => 'Tarifa guardada.']);
    }

    public function actualizar(Request $request, TarifaLogistica $tarifa)
    {
        $this->deEstaBodega($tarifa);
        $this->s->guardarTarifa(Contexto::bodega(), $request->validate($this->reglas()), $tarifa);

        return response()->json(['ok' => true, 'mensaje' => 'Tarifa actualizada.']);
    }

    public function eliminar(TarifaLogistica $tarifa)
    {
        $this->deEstaBodega($tarifa);
        $tarifa->delete();

        return response()->json(['ok' => true, 'mensaje' => 'Tarifa eliminada.']);
    }
}

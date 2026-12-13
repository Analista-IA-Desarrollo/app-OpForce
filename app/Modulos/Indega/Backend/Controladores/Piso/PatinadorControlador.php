<?php

namespace App\Modulos\Indega\Backend\Controladores\Piso;

use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Operacion\ApoyoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\EstadoServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * App del patinador (port de app/(dashboard)/patinador/page.tsx): ve qué familias están en
 * VERDE (terminadas, con pallets sin recoger) y marca «Recogí los pallets».
 */
class PatinadorControlador extends Controller
{
    public function __construct(protected EstadoServicio $estado) {}

    protected function yo(Request $r): Personal
    {
        return $r->attributes->get('indega.personal');
    }

    public function app(Request $request)
    {
        $p = $this->yo($request);

        return view('indega::nativo.piso.patinador', ['p' => $p, 'estadoInicial' => $this->estado->piso($p)]);
    }

    public function estado(Request $request)
    {
        return response()->json($this->estado->piso($this->yo($request)));
    }

    public function recoger(Request $request, ApoyoServicio $apoyo, int $familia)
    {
        $yo = $this->yo($request);
        $f = Familia::where('BODE_ID', $yo->BODE_ID)->findOrFail($familia);
        $r = $apoyo->recoger($f, $yo);
        $estado = $this->estado->piso($yo);
        if (! $r['ok']) {
            return response()->json(['ok' => false, 'message' => $r['motivo'] === 'armando' ? 'Todavía están armando: podrás recoger cuando la familia termine.' : 'No hay pallets por recoger.', 'estado' => $estado], 422);
        }

        return response()->json(['ok' => true, 'mensaje' => "✓ {$r['recogidos']} pallet".($r['recogidos'] === 1 ? '' : 's')." de {$f->etiqueta} recogido".($r['recogidos'] === 1 ? '' : 's').'.', 'estado' => $estado]);
    }
}

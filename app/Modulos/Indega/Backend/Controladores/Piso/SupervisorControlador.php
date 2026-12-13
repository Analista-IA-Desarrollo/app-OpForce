<?php

namespace App\Modulos\Indega\Backend\Controladores\Piso;

use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\MarbeteProducto;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Operacion\ApoyoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\EstadoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\MarbetesServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\RosterServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * App del supervisor (celular o tablet; port de app/(dashboard)/supervisor/page.tsx):
 * ve sus familias, mueve armadores entre familias, asigna marbetes de la cola,
 * resuelve incidencias y revisa los pallets listos.
 */
class SupervisorControlador extends Controller
{
    public function __construct(protected EstadoServicio $estado) {}

    protected function yo(Request $r): Personal
    {
        return $r->attributes->get('indega.personal');
    }

    public function app(Request $request)
    {
        $p = $this->yo($request);

        return view('indega::nativo.piso.supervisor', ['p' => $p, 'estadoInicial' => $this->estado->piso($p)]);
    }

    public function estado(Request $request)
    {
        return response()->json($this->estado->piso($this->yo($request)));
    }

    protected function ok(Request $request, string $mensaje)
    {
        return response()->json(['ok' => true, 'mensaje' => $mensaje, 'estado' => $this->estado->piso($this->yo($request))]);
    }

    protected function no(Request $request, string $mensaje)
    {
        return response()->json(['ok' => false, 'message' => $mensaje, 'estado' => $this->estado->piso($this->yo($request))], 422);
    }

    /** Si el administrador le limitó familias, solo actúa sobre esas. */
    protected function puede(Request $request, ?Familia $f): bool
    {
        $lim = array_filter($this->yo($request)->PERS_FAMILIASSUPERVISA ?? []);

        return $f && (! $lim || in_array($f->FAMI_CODIGO, $lim, true));
    }

    protected function armador(Request $request, int $id): Personal
    {
        return Personal::where('BODE_ID', $this->yo($request)->BODE_ID)->where('PERS_ROL', 'armador')->findOrFail($id);
    }

    /** Mover (o asignar) un armador a una familia; familia vacía = quitarlo de su familia. */
    public function familia(Request $request, RosterServicio $roster, int $armador)
    {
        $d = $request->validate(['familia' => ['nullable', 'integer'], 'motivo' => ['nullable', 'string', 'max:200']]);
        $a = $this->armador($request, $armador);
        $actor = Actor::actual();
        if (empty($d['familia'])) {
            $roster->quitar($a, $actor);

            return $this->ok($request, "{$a->nombre} quedó sin familia.");
        }
        $f = Familia::where('BODE_ID', $a->BODE_ID)->find($d['familia']);
        if (! $this->puede($request, $f)) {
            return $this->no($request, 'Esa familia no está entre las que supervisas.');
        }
        $roster->asignar($a, $f, $d['motivo'] ?? null, $actor);

        return $this->ok($request, "{$a->nombre} → {$f->etiqueta}. Le llega el aviso con sonido.");
    }

    /** Asignar un marbete de la cola a un armador (le empieza a correr el tiempo). */
    public function asignarMarbete(Request $request, MarbetesServicio $marbetes, int $marbete)
    {
        $d = $request->validate(['armador' => ['required', 'integer']]);
        $m = Marbete::where('BODE_ID', $this->yo($request)->BODE_ID)->findOrFail($marbete);
        if (! $this->puede($request, $m->familia)) {
            return $this->no($request, 'Ese marbete no es de tus familias.');
        }
        $a = $this->armador($request, $d['armador']);
        $r = $marbetes->asignar($m, $a);
        if (! $r['ok']) {
            return $this->no($request, match ($r['motivo']) {
                'ocupado' => "{$a->nombre} ya tiene un marbete en curso.",
                'bloqueado' => 'Ese marbete está bloqueado: no se puede asignar.',
                default => 'Ese marbete ya no está en cola.',
            });
        }

        return $this->ok($request, "{$m->MARB_CODIGO} asignado a {$a->nombre}.");
    }

    public function resolver(Request $request, MarbetesServicio $marbetes, int $producto)
    {
        $p = MarbeteProducto::findOrFail($producto);
        abort_unless((int) $p->marbete->BODE_ID === (int) $this->yo($request)->BODE_ID, 404);
        $marbetes->resolverIncidencia($p, $request->validate(['nota' => ['nullable', 'string', 'max:300']])['nota'] ?? null);

        return $this->ok($request, 'Incidencia resuelta.');
    }

    public function revisar(Request $request, ApoyoServicio $apoyo, int $marbete)
    {
        $m = Marbete::where('BODE_ID', $this->yo($request)->BODE_ID)->findOrFail($marbete);
        $r = $apoyo->revisar($m, $this->yo($request), $request->validate(['nota' => ['nullable', 'string', 'max:300']])['nota'] ?? null);

        return $r['ok'] ? $this->ok($request, "✓ {$m->MARB_CODIGO} revisado.") : $this->no($request, 'Se puede revisar cuando el marbete esté listo.');
    }
}

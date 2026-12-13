<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\MarbeteProducto;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\KitsServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\MarbetesServicio;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Acciones del administrador sobre los marbetes del turno. */
class MarbetesControlador extends Controller
{
    const MOTIVOS = ['ocupado' => 'Ese armador ya tiene un marbete en curso: debe terminarlo primero.', 'ya_tomado' => 'Ese marbete ya no está en cola (alguien lo tomó).',
        'bloqueado' => 'Ese marbete está bloqueado (Bloqueos): no se puede asignar hasta desbloquearlo.'];

    public function __construct(protected MarbetesServicio $marbetes) {}

    public function asignar(Request $request, Marbete $marbete)
    {
        $this->deEstaBodega($marbete);
        $d = $request->validate(['armador' => ['required', 'integer']]);
        $a = Personal::where('BODE_ID', $marbete->BODE_ID)->findOrFail($d['armador']);
        $r = $this->marbetes->asignar($marbete, $a);

        return $r['ok'] ? response()->json(['ok' => true, 'mensaje' => "{$marbete->MARB_CODIGO} asignado a {$a->nombre}."])
            : response()->json(['message' => self::MOTIVOS[$r['motivo']] ?? $r['motivo']], 422);
    }

    public function desasignar(Marbete $marbete)
    {
        $this->deEstaBodega($marbete);
        $this->marbetes->desasignar($marbete);

        return response()->json(['ok' => true, 'mensaje' => "{$marbete->MARB_CODIGO} volvió a la cola."]);
    }

    public function cancelar(Request $request, Marbete $marbete)
    {
        $this->deEstaBodega($marbete);
        $this->marbetes->cancelar($marbete, $request->validate(['motivo' => ['nullable', 'string', 'max:200']])['motivo'] ?? null);

        return response()->json(['ok' => true, 'mensaje' => "{$marbete->MARB_CODIGO} cancelado."]);
    }

    /** Cambio rápido de estado: uno o varios marbetes a la vez (pendiente, completado o cancelado). */
    public function estado(Request $request)
    {
        $d = $request->validate(['ids' => ['required', 'array', 'min:1', 'max:500'], 'ids.*' => ['integer'], 'estado' => ['required', 'in:'.implode(',', MarbetesServicio::ESTADOS_MANUALES)]]);
        $ms = Marbete::with('familia')->where('BODE_ID', Contexto::bodega()->BODE_ID)->whereIn('MARB_ID', $d['ids'])->orderBy('MARB_ID')->get();
        $ok = 0;
        $fallos = [];
        foreach ($ms as $m) {
            $motivo = $this->marbetes->cambiarEstado($m, $d['estado']);
            $motivo ? $fallos[] = $m->MARB_CODIGO.($motivo === 'bloqueado' ? ' (bloqueado)' : '') : $ok++;
        }
        $nombre = ['pending' => 'pendiente', 'completed' => 'completado', 'cancelled' => 'cancelado'][$d['estado']];
        $msg = $ok === 1 && count($ms) === 1 ? "{$ms[0]->MARB_CODIGO} quedó {$nombre}." : "{$ok} marbete(s) quedaron {$nombre}s.";
        if ($fallos) {
            $msg .= ' No se pudo: '.implode(', ', array_slice($fallos, 0, 5)).(count($fallos) > 5 ? '…' : '').'.';
        }

        return response()->json(['ok' => $ok > 0 || ! $fallos, 'mensaje' => $msg, 'message' => $msg, 'cambiados' => $ok, 'fallos' => $fallos], $ok || ! $fallos ? 200 : 422);
    }

    public function complementar(Request $request, Marbete $marbete)
    {
        $this->deEstaBodega($marbete);
        $d = $request->validate([
            'agregar' => ['nullable', 'array'], 'agregar.*.codigo' => ['required', 'string', 'max:40'], 'agregar.*.descripcion' => ['nullable', 'string', 'max:200'],
            'agregar.*.cantidad' => ['required', 'integer', 'min:1'], 'cantidades' => ['nullable', 'array'], 'cantidades.*' => ['integer', 'min:1'],
            'quitar' => ['nullable', 'array'], 'quitar.*' => ['integer'],
        ]);
        try {
            $r = $this->marbetes->complementar($marbete, $d);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true] + $r);
    }

    public function resolver(Request $request, MarbeteProducto $producto)
    {
        $this->deEstaBodega($producto->marbete);
        $this->marbetes->resolverIncidencia($producto, $request->validate(['nota' => ['nullable', 'string', 'max:300']])['nota'] ?? null);

        return response()->json(['ok' => true, 'mensaje' => 'Incidencia marcada como resuelta.']);
    }

    /** Marca (o cambia) la prioridad de salida del camión del marbete: CRÍTICO o URGENTE, con razón opcional. */
    public function priorizar(Request $request, Marbete $marbete)
    {
        $this->deEstaBodega($marbete);
        $d = $request->validate(['nivel' => ['required', 'in:critico,urgente'], 'razon' => ['nullable', 'string', 'max:200']]);
        ColaT2Servicio::marcar($marbete, $d['nivel'], isset($d['razon']) ? trim($d['razon']) : null);
        TiempoReal::avisar($marbete->BODE_ID, 'prioridad', ['marbete' => $marbete->MARB_ID]);
        $etiqueta = T2::etiquetaCamion(ColaT2Servicio::claveCamion($marbete));

        return response()->json(['ok' => true, 'mensaje' => "{$etiqueta} marcado ".T2::NIVELES[$d['nivel']]['label'].'.']);
    }

    /** Quita la prioridad del camión del marbete. */
    public function quitarPrioridad(Marbete $marbete)
    {
        $this->deEstaBodega($marbete);
        ColaT2Servicio::quitar($marbete);
        TiempoReal::avisar($marbete->BODE_ID, 'prioridad', ['marbete' => $marbete->MARB_ID]);

        return response()->json(['ok' => true, 'mensaje' => 'Prioridad del camión quitada.']);
    }

    /** Marca el marbete como kit (tipo y cuántos) o lo vuelve normal (tipo vacío). */
    public function kit(Request $request, Marbete $marbete)
    {
        $this->deEstaBodega($marbete);
        $d = $request->validate(['tipo' => ['nullable', 'string', 'max:40'], 'kits' => ['nullable', 'integer', 'min:1', 'max:100000']]);
        try {
            KitsServicio::marcar($marbete, $d['tipo'] ?? null, $d['kits'] ?? null);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'mensaje' => ($d['tipo'] ?? null) ? "{$marbete->MARB_CODIGO} quedó como kit." : "{$marbete->MARB_CODIGO} volvió a ser un marbete normal."]);
    }

    protected function deEstaBodega(Marbete $m): void
    {
        abort_unless((int) $m->BODE_ID === (int) Contexto::bodega()->BODE_ID, 404);
    }
}

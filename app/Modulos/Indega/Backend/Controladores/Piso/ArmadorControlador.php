<?php

namespace App\Modulos\Indega\Backend\Controladores\Piso;

use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\MarbeteProducto;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Operacion\EscaneoPickingServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\EstadoServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\MarbetesServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * App del armador (celular): ver su familia y su cola, tomar marbetes, marcar el checklist,
 * pausar con motivo y terminar. Cada acción vuelve con el estado nuevo para pintar al instante.
 */
class ArmadorControlador extends Controller
{
    const MOTIVOS = [
        'jornada_inactiva' => ['La jornada no ha iniciado', 'Espera a que el administrador inicie las labores.'],
        'jornada_pausada' => ['La jornada está en pausa', 'Espera a que el administrador la reanude.'],
        'ocupado' => ['Ya tienes un marbete en curso', 'Termínalo con todos sus productos marcados para tomar otro.'],
        'sin_familia' => ['Sin familia asignada', 'Tu supervisor te asignará una familia. Cuando lo haga, aparecerá aquí al instante.'],
        'sin_acceso' => ['Ese marbete no es de tu familia', 'Solo puedes tomar marbetes de la familia que te asignaron.'],
        'sin_disponibles' => ['Tu familia está al día', 'No quedan marbetes en cola en tu familia.'],
        'ya_tomado' => ['Otro armador lo tomó', 'Alguien se llevó ese marbete un instante antes. Toma el siguiente.'],
        'faltan' => ['Faltan productos por marcar', 'Para terminar el marbete marca cada producto como listo (○) o reporta una incidencia (!).'],
        'no_activo' => ['El marbete ya no está en curso', 'Vuelve a cargar la pantalla.'],
        'almuerzo' => ['Estás en hora de almuerzo', 'El cronómetro ya está detenido por el almuerzo; no necesitas pausar.'],
        'motivo_invalido' => ['Motivo de pausa no válido', 'Elige uno de la lista.'],
        'bloqueado' => ['Marbete bloqueado', 'Calidad o el administrador lo detuvo. Cuando lo desbloqueen sigue solo; mientras tanto no te corre el tiempo.'],
    ];

    public function __construct(protected EstadoServicio $estado, protected MarbetesServicio $marbetes) {}

    protected function yo(Request $r): Personal
    {
        return $r->attributes->get('indega.personal');
    }

    public function app(Request $request)
    {
        $p = $this->yo($request);

        return view('indega::nativo.piso.armador', ['p' => $p, 'estadoInicial' => $this->estado->armador($p)]);
    }

    public function estado(Request $request)
    {
        return $this->json($request, $this->estado->armador($this->yo($request)));
    }

    /**
     * JSON comprimido con gzip si el celular lo acepta. Apache no comprime application/json y el
     * estado pesa ~80 KB en cada clic y cada refresco (queda en ~8 KB): por datos móviles se notaba.
     */
    protected function json(Request $request, array $datos, int $status = 200)
    {
        $cuerpo = json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        $cab = ['Content-Type' => 'application/json', 'Vary' => 'Accept-Encoding', 'Cache-Control' => 'no-store'];
        if (strlen($cuerpo) > 1024 && str_contains((string) $request->header('Accept-Encoding'), 'gzip') && function_exists('gzencode')) {
            $cuerpo = gzencode($cuerpo, 5);
            $cab['Content-Encoding'] = 'gzip';
        }

        return response($cuerpo, $status, $cab);
    }

    protected function respuesta(Request $request, array $r, array $extra = [])
    {
        if (! ($r['ok'] ?? true)) {
            $m = self::MOTIVOS[$r['motivo']] ?? ['No se pudo', $r['motivo']];
            if ($r['motivo'] === 'motivo_agotado') {
                $m = ["Ya usaste «{$r['nombre']}» {$r['max']} ".($r['max'] == 1 ? 'vez' : 'veces'), 'Es el máximo permitido por turno para ese motivo. Si es urgente, avisa a tu supervisor.'];
            }
            if ($r['motivo'] === 'faltan') {
                $inc = (int) ($r['conIncidencia'] ?? 0);
                $m = $r['faltan'] > 0
                    ? ["Faltan {$r['faltan']} producto".($r['faltan'] == 1 ? '' : 's').' por marcar', 'Para terminar el marbete marca cada producto como listo (○).'.($inc ? " Además tienes {$inc} con incidencia sin completar." : '').' Si hay un problema, repórtalo con (!) y complétalo cuando se solucione.']
                    : ["{$inc} producto".($inc == 1 ? '' : 's').' con incidencia sin completar', 'Complétalo (○) cuando lo tengas, o espera a que el supervisor responda la incidencia para poder terminar el marbete.'];
            }

            return $this->json($request, ['ok' => false, 'motivo' => $r['motivo'], 'titulo' => $m[0], 'message' => $m[1], 'estado' => $this->estado->armador($this->yo($request))], 422);
        }

        return $this->json($request, ['ok' => true, 'estado' => $this->estado->armador($this->yo($request))] + $extra);
    }

    public function tomar(Request $request)
    {
        $d = $request->validate(['marbete' => ['nullable', 'integer'], 'pref' => ['nullable', 'array']]);
        $r = $this->marbetes->tomar($this->yo($request), $d['marbete'] ?? null, $d['pref'] ?? []);

        return $this->respuesta($request, $r, ['marbete' => ($r['marbete'] ?? null)?->MARB_ID]);
    }

    /** Marbete en curso del armador (las acciones solo valen sobre el suyo). */
    protected function miMarbete(Request $request, int $id): Marbete
    {
        $m = Marbete::where('PERS_ID', $this->yo($request)->PERS_ID)->findOrFail($id);
        abort_unless($m->MARB_ESTADO === 'active', 422, 'El marbete ya no está en curso.');

        return $m;
    }

    protected function miProducto(Request $request, int $id): MarbeteProducto
    {
        $p = MarbeteProducto::whereNull('MAPR_QUITADOAT')->findOrFail($id);
        $this->miMarbete($request, $p->MARB_ID);

        return $p;
    }

    public function marcar(Request $request, int $producto)
    {
        $d = $request->validate(['estado' => ['required', 'in:completed,incident,pending'], 'nota' => ['nullable', 'string', 'max:300'], 'cantidadReal' => ['nullable', 'integer', 'min:0'], 'at' => ['nullable', 'integer']]);
        if ($d['estado'] === 'incident' && empty(trim($d['nota'] ?? ''))) {
            return response()->json(['message' => 'Cuenta qué pasó con el producto.'], 422);
        }
        $p = $this->miProducto($request, $producto);
        if ($d['estado'] === 'completed' && app(EscaneoPickingServicio::class)->exige($p)) {
            return $this->sinEscanear($request);
        }
        $this->marbetes->marcarProducto($p, $d['estado'], $d['nota'] ?? null, $d['cantidadReal'] ?? null, $d['at'] ?? null);

        return $this->respuesta($request, ['ok' => true]);
    }

    public function parte(Request $request, int $producto)
    {
        $d = $request->validate(['cantidad' => ['required', 'integer', 'min:-1', 'max:100000'], 'capa' => ['nullable', 'integer', 'min:1', 'max:50'], 'at' => ['nullable', 'integer']]);
        $p = $this->miProducto($request, $producto);
        if ($d['cantidad'] > 0 && app(EscaneoPickingServicio::class)->exige($p)) {
            return $this->sinEscanear($request);
        }
        $this->marbetes->ponerParte($p, (int) $d['cantidad'], $d['capa'] ?? null, $d['at'] ?? null);

        return $this->respuesta($request, ['ok' => true]);
    }

    /** Escaneo del producto en el picking (WMS #1): ¿la caja leída es la de esta línea? */
    public function escanear(Request $request, int $producto, EscaneoPickingServicio $e)
    {
        $d = $request->validate(['codigo' => ['required', 'string', 'max:80'], 'at' => ['nullable', 'integer']]);
        $r = $e->escanear($this->miProducto($request, $producto), $d['codigo'], $d['at'] ?? null);
        if (! $r['ok']) {
            return $this->json($request, ['ok' => false, 'motivo' => 'escaneo', 'titulo' => 'No es este producto', 'message' => $r['mensaje'],
                'estado' => $this->estado->armador($this->yo($request))], 422);
        }

        return $this->respuesta($request, ['ok' => true]);
    }

    /** Modo obligatorio: un producto con EAN no se marca sin escanearlo. */
    protected function sinEscanear(Request $request)
    {
        return $this->json($request, ['ok' => false, 'motivo' => 'escanear', 'titulo' => 'Escanea el producto primero', 'message' => 'Esta bodega pide escanear la caja antes de marcarla lista.',
            'estado' => $this->estado->armador($this->yo($request))], 422);
    }

    public function pausar(Request $request, int $marbete)
    {
        $d = $request->validate(['motivo' => ['nullable', 'string', 'max:80']]);

        return $this->respuesta($request, $this->marbetes->pausar($this->miMarbete($request, $marbete), $d['motivo'] ?? null));
    }

    public function reanudar(Request $request, int $marbete)
    {
        try {
            $this->marbetes->reanudar($this->miMarbete($request, $marbete));
        } catch (\DomainException) {
            return $this->respuesta($request, ['ok' => false, 'motivo' => 'bloqueado']);
        }

        return $this->respuesta($request, ['ok' => true]);
    }

    public function terminar(Request $request, int $marbete)
    {
        $r = $this->marbetes->terminar($this->miMarbete($request, $marbete));

        return $this->respuesta($request, $r, ['resumen' => $r['resumen'] ?? null]);
    }

    public function feedback(Request $request, int $marbete)
    {
        $d = $request->validate(['ok' => ['required', 'boolean'], 'motivo' => ['nullable', 'string', 'max:200']]);
        $this->marbetes->feedbackPlan($this->miMarbete($request, $marbete), $d['ok'], $d['motivo'] ?? null);

        return $this->respuesta($request, ['ok' => true]);
    }
}

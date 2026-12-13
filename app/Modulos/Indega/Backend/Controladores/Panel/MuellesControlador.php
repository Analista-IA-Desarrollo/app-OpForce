<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Controladores\Concerns\RespuestasOperacion;
use App\Modulos\Indega\Backend\Modelos\Cita;
use App\Modulos\Indega\Backend\Modelos\EventoPorteria;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Muelle\CitasServicio;
use App\Modulos\Indega\Backend\Servicios\Muelle\PorteriaServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Muelles y patio: citas por puerta, fila del patio, llamar a puerta, salidas y lecturas de portería. */
class MuellesControlador extends Controller
{
    use RespuestasOperacion;

    public function __construct(protected CitasServicio $citas, protected PorteriaServicio $porteria) {}

    public function tablero(Request $request)
    {
        $b = Contexto::bodega();

        return response()->json($this->citas->agenda($b, $request->query('fecha')) + [
            'patio' => $this->citas->fila($b)->all(),
            'enPuerta' => $this->citas->enPuerta($b)->all(),
            'porteria' => $this->porteria->tablero($b),
            'estados' => CitasServicio::ESTADOS,
        ]);
    }

    public function sugerir()
    {
        return response()->json(['sugerencias' => $this->citas->sugerir(Contexto::bodega())]);
    }

    protected function datos(Request $request): array
    {
        return $request->validate([
            'fecha' => ['nullable', 'date_format:Y-m-d'], 'puerta' => ['nullable', 'string', 'max:60'], 'inicio' => ['nullable', 'date_format:H:i'],
            'fin' => ['nullable', 'date_format:H:i'], 'camion' => ['nullable', 'string', 'max:80'], 'etiqueta' => ['nullable', 'string', 'max:80'],
            'placa' => ['nullable', 'string', 'max:12'], 'transportador' => ['nullable', 'string', 'max:120'], 'nota' => ['nullable', 'string', 'max:300'],
            'estado' => ['nullable', 'in:programada,confirmada,cancelada,no_llego'],
        ]);
    }

    public function guardar(Request $request)
    {
        $d = $this->datos($request);

        return $this->intentar(fn () => ['id' => $this->citas->guardar(Contexto::bodega(), $d)->CITA_ID], 'Cita guardada.');
    }

    public function actualizar(Request $request, Cita $cita)
    {
        $this->deEstaBodega($cita);
        $d = $this->datos($request);

        return $this->intentar(fn () => $this->citas->guardar(Contexto::bodega(), $d, $cita), 'Cita actualizada.');
    }

    /** Acepta varias sugerencias de una vez: [{camion, puerta, inicio, fin}]. */
    public function aceptar(Request $request)
    {
        $d = $request->validate(['citas' => ['required', 'array', 'max:200'], 'citas.*.camion' => ['required', 'string'], 'citas.*.puerta' => ['required', 'string'],
            'citas.*.inicio' => ['required', 'date_format:H:i'], 'citas.*.fin' => ['nullable', 'date_format:H:i']]);
        $b = Contexto::bodega();
        $ok = 0;
        $fallas = [];
        foreach ($d['citas'] as $c) {
            try {
                $this->citas->guardar($b, $c);
                $ok++;
            } catch (\DomainException $e) {
                $fallas[] = $e->getMessage();
            }
        }

        return response()->json(['ok' => true, 'mensaje' => "{$ok} cita(s) programadas.".($fallas ? ' '.count($fallas).' no: '.$fallas[0] : ''), 'fallas' => $fallas]);
    }

    /** Llegada registrada a mano (sin cámara o cuando la cámara falló). */
    public function llegada(Request $request)
    {
        $d = $request->validate(['placa' => ['nullable', 'string', 'max:12'], 'camion' => ['nullable', 'string', 'max:80']]);

        return $this->intentar(function () use ($d) {
            [$c, $como, $sinCita] = $this->citas->llegada(Contexto::bodega(), $d['placa'] ?? null, $d['camion'] ?? null);

            return ['id' => $c->CITA_ID, 'como' => $como, 'texto' => CitasServicio::mensajeLlegada($c, $como, $sinCita)];
        }, fn ($r) => $r['texto']);
    }

    public function puerta(Request $request, Cita $cita)
    {
        $this->deEstaBodega($cita);
        $d = $request->validate(['puerta' => ['nullable', 'string', 'max:60']]);

        return $this->intentar(fn () => ['avisoT2' => $this->citas->pasarAPuerta($cita, $d['puerta'] ?? null)], fn ($r) => 'Pasó a puerta.'.($r['avisoT2'] ? ' '.$r['avisoT2'] : ''));
    }

    public function salida(Cita $cita)
    {
        $this->deEstaBodega($cita);

        return $this->intentar(fn () => ['avisos' => $this->citas->salida(Contexto::bodega(), $cita)], fn ($r) => $r['avisos'] ? implode(' ', $r['avisos']) : 'Salida registrada.');
    }

    public function corregirLectura(Request $request, EventoPorteria $evento)
    {
        $this->deEstaBodega($evento);
        $d = $request->validate(['placa' => ['nullable', 'string', 'max:12']]);

        return $this->intentar(fn () => ['estado' => $this->porteria->corregir($evento, $d['placa'] ?? null)->PORT_ESTADO], 'Lectura confirmada.');
    }

    public function descartarLectura(EventoPorteria $evento)
    {
        $this->deEstaBodega($evento);
        $this->porteria->descartar($evento);

        return response()->json(['ok' => true, 'mensaje' => 'Lectura descartada.']);
    }

    /** Clave nueva para la cámara (se muestra una sola vez). */
    public function clavePorteria(ConfiguracionServicio $config)
    {
        $b = Contexto::bodega();

        return response()->json(['ok' => true, 'clave' => $config->nuevaClavePorteria($b), 'url' => route('indega.porteria.evento', ['bodega' => $b->BODE_ID]),
            'mensaje' => 'Clave nueva creada. Cópiala ahora en la cámara: no se vuelve a mostrar.']);
    }
}

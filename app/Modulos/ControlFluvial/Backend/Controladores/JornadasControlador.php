<?php

namespace App\Modulos\ControlFluvial\Backend\Controladores;

use App\Modulos\ControlFluvial\Backend\Modelos\Jornada;
use App\Modulos\ControlFluvial\Backend\Modelos\Movimiento;
use App\Modulos\ControlFluvial\Backend\Modelos\Novedad;
use App\Modulos\ControlFluvial\Backend\Modelos\Parada;
use App\Modulos\ControlFluvial\Backend\Modelos\Ruta;
use App\Modulos\ControlFluvial\Backend\Servicios\ConsolidacionServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\JornadasServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\MapaDatosServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Oficina · jornadas de campo: lista con filtros y totales, detalle (mapa con rastro, línea de tiempo,
 * conteos con su auditoría) y bandeja del supervisor (paradas sin confirmar y novedades por revisar).
 */
class JornadasControlador extends Controller
{
    public function index(Request $request)
    {
        $f = $request->validate([
            'desde' => 'nullable|date', 'hasta' => 'nullable|date', 'lancha' => 'nullable|string|max:60',
            'estado' => 'nullable|in:'.implode(',', Jornada::ESTADOS), 'ruta' => 'nullable|integer',
        ]);
        $datos = JornadasServicio::lista($f);

        return view('control-fluvial::oficina.jornadas', $datos + [
            'f' => $f, 'lanchas' => JornadasServicio::lanchas(),
            'rutas' => Ruta::query()->orderBy('RUTA_NOMBRE')->get(['RUTA_ID', 'RUTA_NOMBRE', 'RUTA_SERVICIO']),
            'categorias' => config('control_fluvial.categorias', []),
        ]);
    }

    public function show(Jornada $jornada)
    {
        return view('control-fluvial::oficina.jornada', JornadasServicio::detalle($jornada) + [
            'rutasLista' => Ruta::query()->orderBy('RUTA_NOMBRE')->get(['RUTA_ID', 'RUTA_NOMBRE', 'RUTA_SERVICIO', 'RUTA_CODIGO']),
            'puedeRevertir' => (bool) request()->user()?->can('cf-admin'),
            'datos' => MapaDatosServicio::paquete('activas'),
            'categorias' => config('control_fluvial.categorias', []),
            'novedadesCfg' => config('control_fluvial.novedades', []),
            'puedeSupervisar' => (bool) request()->user()?->canAny(['cf-supervisar', 'cf-admin']),
        ]);
    }

    public function bandeja()
    {
        return view('control-fluvial::oficina.bandeja', JornadasServicio::bandeja() + [
            'datos' => MapaDatosServicio::paquete('activas'),
            'novedadesCfg' => config('control_fluvial.novedades', []),
        ]);
    }

    public function confirmar(Request $request, Parada $parada)
    {
        $d = $request->validate(['zona' => 'nullable|integer', 'nota' => 'nullable|string|max:300']);
        JornadasServicio::confirmar($parada, isset($d['zona']) ? (int) $d['zona'] : null, $d['nota'] ?? null);

        return response()->json(['ok' => true, 'mensaje' => 'Parada confirmada.']);
    }

    public function descartar(Request $request, Parada $parada)
    {
        $d = $request->validate(['nota' => 'required|string|min:3|max:300'], ['nota.required' => 'Escribe por qué se descarta.']);
        JornadasServicio::descartar($parada, $d['nota']);

        return response()->json(['ok' => true, 'mensaje' => 'Parada descartada.']);
    }

    public function ajuste(Request $request, Parada $parada)
    {
        $d = $request->validate([
            'tipo' => 'required|in:'.implode(',', Movimiento::TIPOS),
            'categoria' => 'required|in:'.implode(',', Movimiento::CATEGORIAS),
            'cantidad' => 'required|integer|between:-9999,9999',
            'motivo' => 'required|string|min:3|max:300',
        ], ['motivo.required' => 'El ajuste necesita un motivo.']);
        $m = JornadasServicio::ajustar($parada, $d['tipo'], $d['categoria'], (int) $d['cantidad'], $d['motivo']);

        return response()->json(['ok' => true, 'mensaje' => 'Ajuste registrado.', 'movimiento' => [
            'id' => $m->MOVI_ID, 'tipo' => $m->MOVI_TIPO, 'categoria' => $m->MOVI_CATEGORIA, 'cantidad' => $m->MOVI_CANTIDAD,
            'origen' => 'AJUSTE', 'donde' => 'OFICINA', 'motivo' => $m->MOVI_MOTIVO, 'autor' => $m->MOVI_AUTOR,
        ]]);
    }

    public function novedadRevisada(Request $request, Novedad $novedad)
    {
        $d = $request->validate(['nota' => 'nullable|string|max:300']);
        $novedad->fill(['NOVE_REVISADOPOR' => Novedad::autor(), 'NOVE_FECHAREVISION' => now(), 'NOVE_NOTAREVISION' => $d['nota'] ?? null])->save();

        return response()->json(['ok' => true, 'mensaje' => 'Novedad marcada como revisada.']);
    }

    /* ── Fase 3 · consolidación en TIEMPOS_FLUVIALES ── */

    protected function opcionesConsolidar(Request $request): array
    {
        return $request->validate([
            'ruta_id' => 'nullable|integer|exists:FLU_RUTAS,RUTA_ID',
            'horometro_ini' => 'nullable|numeric|min:0|max:99999999',
            'horometro_fin' => 'nullable|numeric|min:0|max:99999999',
        ]);
    }

    /** Vista previa: filas que se crearían, problemas que lo impiden y avisos. */
    public function previaConsolidar(Request $request, Jornada $jornada)
    {
        $p = ConsolidacionServicio::revisar($jornada, $this->opcionesConsolidar($request));
        $p['filas'] = array_map(fn ($f) => array_merge($f, [
            'inicio' => $f['inicio']?->format('H:i'), 'fin' => $f['fin']?->format('H:i'),
        ]), $p['filas']);

        return response()->json($p);
    }

    public function consolidar(Request $request, Jornada $jornada)
    {
        $n = ConsolidacionServicio::consolidar($jornada, $this->opcionesConsolidar($request));

        return response()->json(['ok' => true, 'mensaje' => $n === 1 ? 'Jornada consolidada: 1 viaje pasó a Viajes registrados.' : "Jornada consolidada: $n viajes pasaron a Viajes registrados."]);
    }

    public function consolidarLote(Request $request)
    {
        $d = $request->validate(['ids' => 'required|array|min:1|max:200', 'ids.*' => 'integer']);
        $r = ConsolidacionServicio::lote($d['ids']);
        $ok = collect($r)->where('ok', true);

        return response()->json(['ok' => true, 'resultados' => $r,
            'mensaje' => $ok->count().' de '.count($r).' jornadas consolidadas ('.$ok->sum('filas').' viajes).']);
    }

    public function revertir(Request $request, Jornada $jornada)
    {
        $d = $request->validate(['motivo' => 'required|string|min:3|max:300'], ['motivo.required' => 'Escribe por qué se revierte.']);
        $n = ConsolidacionServicio::revertir($jornada, $d['motivo']);

        return response()->json(['ok' => true, 'mensaje' => "Consolidación revertida: se retiraron $n ".($n === 1 ? 'viaje' : 'viajes').' de Viajes registrados.']);
    }

    /** Fotos: horómetro inicial/final de la jornada o la de una novedad. */
    public function foto(Jornada $jornada, string $cual)
    {
        $ruta = match ($cual) {
            'inicio' => $jornada->JORN_FOTOINI,
            'fin' => $jornada->JORN_FOTOFIN,
            default => null,
        };

        return $this->archivo($ruta);
    }

    public function fotoNovedad(Novedad $novedad)
    {
        return $this->archivo($novedad->NOVE_FOTO);
    }

    protected function archivo(?string $ruta)
    {
        abort_unless($ruta && disco_archivos()->exists($ruta), 404);

        return disco_archivos()->response($ruta, null, ['Cache-Control' => 'private, max-age=86400'], 'inline');
    }
}

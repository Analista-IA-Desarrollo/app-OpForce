<?php

namespace App\Modulos\ControlFluvial\Backend\Controladores;

use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use App\Modulos\ControlFluvial\Backend\Servicios\ExcelZonasServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\MapaDatosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\ParametrosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\ZonasServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Mapa del embalse: zonas (ficha, centro y radio en el mapa, polígono, historial, foto, inactivar),
 * capas (en la misma pantalla, cf-admin) e importación/exportación en Excel.
 */
class ZonasControlador extends Controller
{
    public function index(Request $request)
    {
        $u = $request->user();
        $alcance = $u->canAny(['cf-admin', 'cf-supervisar']) ? 'todas' : 'activas';

        return view('control-fluvial::oficina.zonas', [
            'datos' => MapaDatosServicio::paquete($alcance),
            'puede' => ['admin' => $u->can('cf-admin'), 'supervisar' => $u->canAny(['cf-supervisar', 'cf-admin'])],
            'pendientes' => Zona::query()->vigentes()->where('ZONA_ESTADO', 'PENDIENTE')->count(),
        ]);
    }

    public function guardar(Request $request, ?Zona $zona = null)
    {
        $d = $request->validate(ZonasServicio::reglas(), ZonasServicio::mensajes());
        $d['ZONA_POLIGONO'] = $request->input('ZONA_POLIGONO') ?: null;
        $z = $zona ? ZonasServicio::actualizar($zona, $d, $request->input('nota_cambio')) : ZonasServicio::crear($d);

        return response()->json([
            'ok' => true, 'zona' => $z->refresh()->paraMapa(),
            'mensaje' => $zona ? 'Zona actualizada.' : 'Zona creada y activa.',
            'cercanas' => $this->cercanasDe($z),
        ]);
    }

    public function estado(Request $request, Zona $zona)
    {
        $d = $request->validate(['estado' => 'required|in:ACTIVA,INACTIVA', 'nota' => 'nullable|string|max:500']);
        $rutas = $d['estado'] === 'INACTIVA' ? ZonasServicio::rutasQueLaUsan($zona) : [];
        ZonasServicio::cambiarEstado($zona, $d['estado'], $d['nota'] ?? null);

        return response()->json(['ok' => true, 'zona' => $zona->refresh()->paraMapa(),
            'mensaje' => $d['estado'] === 'INACTIVA' ? 'Zona inactivada.'.($rutas ? ' Sigue en las rutas: '.implode(', ', $rutas).'.' : '') : 'Zona activada.']);
    }

    public function historial(Zona $zona)
    {
        return response()->json($zona->historial()->limit(100)->get()->map(fn ($h) => [
            'accion' => $h->ZOHI_ACCION, 'antes' => $h->ZOHI_ANTES, 'despues' => $h->ZOHI_DESPUES, 'nota' => $h->ZOHI_NOTA,
            'por' => $h->ZOHI_CREADOPOR, 'fecha' => optional($h->ZOHI_FECHACREADO)->format('d/m/Y H:i'),
        ]));
    }

    public function ficha(Zona $zona)
    {
        return response()->json(['zona' => $zona->paraMapa() + [
            'creado_por' => $zona->ZONA_CREADOPOR, 'creado' => optional($zona->ZONA_FECHACREADO)->format('d/m/Y H:i'),
            'lecturas' => $zona->ZONA_LECTURAS, 'sospechoso' => $zona->ZONA_SOSPECHOSO, 'resolucion' => $zona->ZONA_RESOLUCION,
            'rutas' => ZonasServicio::rutasQueLaUsan($zona),
        ], 'cercanas' => $this->cercanasDe($zona)]);
    }

    public function cercanas(Request $request)
    {
        $d = $request->validate(['lat' => 'required|numeric', 'lng' => 'required|numeric', 'excluir' => 'nullable|integer']);
        $r = ZonasServicio::cercanas((float) $d['lat'], (float) $d['lng'], null, $d['excluir'] ?? null);

        return response()->json(['cercanas' => array_map(fn ($c) => ['id' => $c['zona']->ZONA_ID, 'nombre' => $c['zona']->ZONA_NOMBRE, 'd' => $c['d']], $r),
            'dentro' => ZonasServicio::dentroDelEmbalse((float) $d['lat'], (float) $d['lng'])]);
    }

    public function foto(Zona $zona)
    {
        abort_unless($zona->ZONA_FOTO && disco_archivos()->exists($zona->ZONA_FOTO), 404);

        return disco_archivos()->response($zona->ZONA_FOTO, null, ['Cache-Control' => 'private, max-age=86400'], 'inline');
    }

    public function exportar()
    {
        return response()->download(ExcelZonasServicio::exportar(), 'zonas-embalse-'.now()->format('Ymd').'.xlsx')->deleteFileAfterSend();
    }

    public function plantilla()
    {
        return response()->download(ExcelZonasServicio::plantilla(), 'plantilla-zonas-embalse.xlsx')->deleteFileAfterSend();
    }

    public function importarAnalizar(Request $request)
    {
        $request->validate(['archivo' => 'required|file|max:5120|mimes:xlsx,xls,csv,txt,ods'],
            ['archivo.required' => 'Elige el archivo de Excel.', 'archivo.mimes' => 'El archivo debe ser Excel (.xlsx) o CSV.']);
        $f = $request->file('archivo');
        $r = ExcelZonasServicio::analizar($f->getRealPath(), $f->getClientOriginalName());
        $r['filas'] = array_map(fn ($x) => array_diff_key($x, ['datos' => 1]), $r['filas']);

        return response()->json($r);
    }

    public function importarConfirmar(Request $request)
    {
        $d = $request->validate(['token' => 'required|uuid']);
        $r = ExcelZonasServicio::importar($d['token']);

        return response()->json(['ok' => true, 'mensaje' => $r['creadas'].' zonas importadas.', 'datos' => MapaDatosServicio::paquete('todas')]);
    }

    protected function cercanasDe(Zona $z): array
    {
        if ($z->ZONA_ESTADO === 'INACTIVA') {
            return [];
        }

        return array_map(fn ($c) => ['id' => $c['zona']->ZONA_ID, 'nombre' => $c['zona']->ZONA_NOMBRE, 'd' => $c['d']],
            ZonasServicio::cercanas($z->ZONA_LAT, $z->ZONA_LNG, (float) ParametrosServicio::valor('cercania_aviso_m', 300), $z->ZONA_ID));
    }
}

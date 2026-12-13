<?php

namespace App\Modulos\ControlFluvial\Backend\Controladores;

use App\Modulos\ControlFluvial\Backend\Servicios\CapasServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Capas propias del mapa (cf-admin): guardar el trazo y leer GeoJSON/KML subidos. */
class CapasControlador extends Controller
{
    public function guardar(Request $request, string $clave)
    {
        $request->validate(['geojson' => 'nullable|array', 'nombre' => 'nullable|string|max:120']);
        $c = CapasServicio::guardar($clave, $request->input('geojson') ?: null, $request->input('nombre'));

        return response()->json(['ok' => true, 'capa' => $c->paraMapa(),
            'mensaje' => $c->CAPA_GEOJSON ? '«'.$c->CAPA_NOMBRE.'» guardada (versión '.$c->CAPA_VERSION.').' : 'Trazo borrado.']);
    }

    /** Lee el archivo y devuelve el GeoJSON para revisarlo en el mapa antes de guardar. */
    public function leer(Request $request)
    {
        $request->validate(['archivo' => 'required|file|max:10240'], ['archivo.required' => 'Elige un archivo GeoJSON o KML.']);
        $ext = strtolower($request->file('archivo')->getClientOriginalExtension());
        abort_unless(in_array($ext, ['geojson', 'json', 'kml', 'xml', 'txt'], true), 422, 'Sube un GeoJSON (.geojson/.json) o un KML (.kml). Si tienes KMZ, ábrelo en Google Earth y guárdalo como KML.');

        return response()->json(['geojson' => CapasServicio::leerArchivo((string) file_get_contents($request->file('archivo')->getRealPath()))]);
    }
}

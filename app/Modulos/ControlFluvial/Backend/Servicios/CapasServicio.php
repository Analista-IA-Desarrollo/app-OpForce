<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Modulos\ControlFluvial\Backend\Modelos\Capa;
use Illuminate\Validation\ValidationException;

/**
 * Capas propias del mapa (contorno del embalse, orillas a nivel máximo/mínimo, referencias).
 * Se trazan sobre el satélite o se importan de GeoJSON / KML de Google Earth. Cada guardado sube
 * CAPA_VERSION (el celular refresca su copia).
 */
class CapasServicio
{
    public static function claves(): array
    {
        return config('control_fluvial.capas');
    }

    /** Guarda la geometría (null = borrar el trazo). */
    public static function guardar(string $clave, ?array $geojson, ?string $nombre = null): Capa
    {
        $def = static::claves()[$clave] ?? null;
        abort_unless($def, 422, 'Capa no válida.');
        if ($geojson) {
            if ($err = GeoServicio::errorGeojson($geojson)) {
                throw ValidationException::withMessages(['geojson' => $err]);
            }
            $geojson = static::normalizar($geojson, $clave);
        }
        $c = Capa::query()->firstOrNew(['CAPA_CLAVE' => $clave]);
        $c->CAPA_NOMBRE = $nombre ?: ($c->CAPA_NOMBRE ?: $def['nombre']);
        $c->CAPA_GEOJSON = $geojson;
        $c->CAPA_ESTILO ??= $def['estilo'];
        $c->CAPA_ORDEN = array_search($clave, array_keys(static::claves()), true);
        $c->CAPA_VERSION = ($c->exists ? (int) $c->CAPA_VERSION : 0) + 1;
        $c->save();

        return $c;
    }

    /** Texto subido (GeoJSON o KML) → GeoJSON. */
    public static function leerArchivo(string $contenido): array
    {
        $t = ltrim($contenido, "\xEF\xBB\xBF \t\r\n");
        if ($t !== '' && ($t[0] === '{' || $t[0] === '[')) {
            $g = json_decode($t, true);
            if (! is_array($g)) {
                throw ValidationException::withMessages(['archivo' => 'El GeoJSON no es válido.']);
            }

            return $g;
        }
        if (stripos($t, '<coordinates') !== false) {
            $g = GeoServicio::desdeKml($t);
            if (! $g['features']) {
                throw ValidationException::withMessages(['archivo' => 'El KML no tiene líneas ni polígonos.']);
            }

            return $g;
        }
        throw ValidationException::withMessages(['archivo' => 'Sube un archivo GeoJSON (.geojson/.json) o KML de Google Earth (.kml).']);
    }

    /** El contorno del embalse se guarda como polígonos; las orillas como líneas. Recorta precisión a 7 decimales. */
    protected static function normalizar(array $g, string $clave): array
    {
        $red = function ($c) use (&$red) {
            if (is_array($c) && isset($c[0]) && is_numeric($c[0])) {
                return [round((float) $c[0], 7), round((float) $c[1], 7)];
            }

            return is_array($c) ? array_map($red, $c) : $c;
        };
        $limpiar = function ($g) use (&$limpiar, $red) {
            if (($g['type'] ?? '') === 'FeatureCollection') {
                $g['features'] = array_values(array_map($limpiar, $g['features'] ?? []));
            } elseif (($g['type'] ?? '') === 'Feature') {
                $g['geometry'] = $limpiar($g['geometry'] ?? null);
                $g['properties'] = (object) ($g['properties'] ?? []);
            } elseif (isset($g['coordinates'])) {
                $g['coordinates'] = $red($g['coordinates']);
            }

            return $g;
        };
        $g = $limpiar($g);
        if ($clave === 'embalse') {
            // Una línea cerrada de KML se vuelve polígono
            $conv = function ($geom) {
                if (($geom['type'] ?? '') === 'LineString' && count($geom['coordinates']) >= 4 && $geom['coordinates'][0] == end($geom['coordinates'])) {
                    return ['type' => 'Polygon', 'coordinates' => [$geom['coordinates']]];
                }

                return $geom;
            };
            if (($g['type'] ?? '') === 'FeatureCollection') {
                foreach ($g['features'] as &$f) {
                    $f['geometry'] = $conv($f['geometry']);
                }
                unset($f);
            } elseif (($g['type'] ?? '') === 'Feature') {
                $g['geometry'] = $conv($g['geometry']);
            } else {
                $g = $conv($g);
            }
        }

        return $g;
    }
}

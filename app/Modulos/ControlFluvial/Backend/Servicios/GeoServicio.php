<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

/**
 * Cálculos geográficos simples (sin PostGIS): distancia haversine, punto en polígono,
 * bbox de un GeoJSON y lectura de <coordinates> de un KML de Google Earth.
 */
class GeoServicio
{
    public const R = 6371008.8;

    /** Distancia en metros entre dos puntos. */
    public static function distancia(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $p1 = deg2rad($lat1);
        $p2 = deg2rad($lat2);
        $dp = $p2 - $p1;
        $dl = deg2rad($lng2 - $lng1);
        $a = sin($dp / 2) ** 2 + cos($p1) * cos($p2) * sin($dl / 2) ** 2;

        return 2 * self::R * asin(min(1, sqrt($a)));
    }

    /** Todas las posiciones [lng, lat] de una geometría / Feature / FeatureCollection. */
    public static function posiciones(?array $g): array
    {
        if (! $g) {
            return [];
        }
        $tipo = $g['type'] ?? null;
        if ($tipo === 'FeatureCollection') {
            return array_merge([], ...array_map(fn ($f) => static::posiciones($f), $g['features'] ?? []));
        }
        if ($tipo === 'Feature') {
            return static::posiciones($g['geometry'] ?? null);
        }
        if ($tipo === 'GeometryCollection') {
            return array_merge([], ...array_map(fn ($x) => static::posiciones($x), $g['geometries'] ?? []));
        }
        $out = [];
        $aplanar = function ($c) use (&$aplanar, &$out) {
            if (is_array($c) && count($c) >= 2 && is_numeric($c[0]) && is_numeric($c[1])) {
                $out[] = [(float) $c[0], (float) $c[1]];
            } elseif (is_array($c)) {
                foreach ($c as $x) {
                    $aplanar($x);
                }
            }
        };
        $aplanar($g['coordinates'] ?? []);

        return $out;
    }

    /** [minLat, minLng, maxLat, maxLng] o null. */
    public static function bbox(?array $g): ?array
    {
        $ps = static::posiciones($g);
        if (! $ps) {
            return null;
        }
        $lngs = array_column($ps, 0);
        $lats = array_column($ps, 1);

        return [min($lats), min($lngs), max($lats), max($lngs)];
    }

    /** Anillos exteriores [[lng,lat]…] de los polígonos de un GeoJSON. */
    public static function anillos(?array $g): array
    {
        if (! $g) {
            return [];
        }
        $tipo = $g['type'] ?? null;
        if ($tipo === 'FeatureCollection') {
            return array_merge([], ...array_map(fn ($f) => static::anillos($f), $g['features'] ?? []));
        }
        if ($tipo === 'Feature') {
            return static::anillos($g['geometry'] ?? null);
        }
        if ($tipo === 'Polygon') {
            return [$g['coordinates'][0] ?? []];
        }
        if ($tipo === 'MultiPolygon') {
            return array_map(fn ($p) => $p[0] ?? [], $g['coordinates'] ?? []);
        }

        return [];
    }

    /** Distancia en metros de un punto al segmento [a, b] (a y b como [lng, lat]); proyección local, válida a escala de embalse. */
    public static function distanciaASegmento(float $lat, float $lng, array $a, array $b): float
    {
        $k = cos(deg2rad($lat)) * 111320;
        $ax = ($a[0] - $lng) * $k;
        $ay = ($a[1] - $lat) * 110540;
        $bx = ($b[0] - $lng) * $k;
        $by = ($b[1] - $lat) * 110540;
        $dx = $bx - $ax;
        $dy = $by - $ay;
        $l2 = $dx * $dx + $dy * $dy;
        $t = $l2 > 0 ? max(0, min(1, -($ax * $dx + $ay * $dy) / $l2)) : 0;

        return hypot($ax + $t * $dx, $ay + $t * $dy);
    }

    public static function dentroDeAnillo(float $lat, float $lng, array $anillo): bool
    {
        $dentro = false;
        $n = count($anillo);
        for ($i = 0, $j = $n - 1; $i < $n; $j = $i++) {
            [$xi, $yi] = $anillo[$i];
            [$xj, $yj] = $anillo[$j];
            if ((($yi > $lat) !== ($yj > $lat)) && ($lng < ($xj - $xi) * ($lat - $yi) / (($yj - $yi) ?: 1e-12) + $xi)) {
                $dentro = ! $dentro;
            }
        }

        return $dentro;
    }

    /**
     * Valida una geometría GeoJSON (Polygon, MultiPolygon, LineString, MultiLineString, Feature, FeatureCollection)
     * con coordenadas válidas. Devuelve el mensaje de error o null.
     */
    public static function errorGeojson($g): ?string
    {
        if (! is_array($g) || ! isset($g['type'])) {
            return 'El GeoJSON no tiene «type».';
        }
        $ps = static::posiciones($g);
        if (count($ps) < 2) {
            return 'La geometría necesita al menos dos puntos.';
        }
        foreach ($ps as [$lng, $lat]) {
            if ($lat < -90 || $lat > 90 || $lng < -180 || $lng > 180) {
                return 'Hay coordenadas fuera de rango (¿latitud y longitud invertidas?).';
            }
        }

        return null;
    }

    /**
     * Lee un KML simple (Google Earth): cada <coordinates> (lng,lat[,alt] separados por espacios) se vuelve
     * un Polygon si viene dentro de <Polygon> o si está cerrado, si no un LineString. Devuelve FeatureCollection.
     */
    public static function desdeKml(string $kml): array
    {
        $features = [];
        if (! preg_match_all('#<(Polygon|LineString|LinearRing|Point)\b[^>]*>(.*?)</\1>#si', $kml, $bloques, PREG_SET_ORDER)) {
            $bloques = [];
        }
        foreach ($bloques as [, $tipo, $cuerpo]) {
            if (! preg_match('#<coordinates[^>]*>(.*?)</coordinates>#si', $cuerpo, $m)) {
                continue;
            }
            $coords = static::coordenadasKml($m[1]);
            if (strcasecmp($tipo, 'Point') === 0 || count($coords) < 2) {
                continue;
            }
            $poligono = strcasecmp($tipo, 'Polygon') === 0 || strcasecmp($tipo, 'LinearRing') === 0;
            if ($poligono) {
                if ($coords[0] !== end($coords)) {
                    $coords[] = $coords[0];
                }
                $features[] = ['type' => 'Feature', 'properties' => new \stdClass, 'geometry' => ['type' => 'Polygon', 'coordinates' => [$coords]]];
            } else {
                $features[] = ['type' => 'Feature', 'properties' => new \stdClass, 'geometry' => ['type' => 'LineString', 'coordinates' => $coords]];
            }
        }
        if (! $features && preg_match_all('#<coordinates[^>]*>(.*?)</coordinates>#si', $kml, $todas)) {
            foreach ($todas[1] as $txt) {
                $coords = static::coordenadasKml($txt);
                if (count($coords) >= 2) {
                    $features[] = ['type' => 'Feature', 'properties' => new \stdClass, 'geometry' => ['type' => 'LineString', 'coordinates' => $coords]];
                }
            }
        }

        return ['type' => 'FeatureCollection', 'features' => $features];
    }

    protected static function coordenadasKml(string $txt): array
    {
        $out = [];
        foreach (preg_split('/\s+/', trim($txt)) as $tupla) {
            $p = explode(',', $tupla);
            if (count($p) >= 2 && is_numeric($p[0]) && is_numeric($p[1])) {
                $out[] = [round((float) $p[0], 7), round((float) $p[1], 7)];
            }
        }

        return $out;
    }
}

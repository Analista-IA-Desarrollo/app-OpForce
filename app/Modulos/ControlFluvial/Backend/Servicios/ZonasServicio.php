<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Modulos\ControlFluvial\Backend\Modelos\Capa;
use App\Modulos\ControlFluvial\Backend\Modelos\RutaZona;
use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use App\Modulos\ControlFluvial\Backend\Modelos\ZonaHistorial;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de las zonas: crear/editar con historial (centro, radio, polígono, estado), cercanía,
 * validación del encuadre del embalse y el flujo de aprobación de las capturadas en campo
 * (aprobar ajustando, fusionar con una existente o rechazar). El pasado no se reinterpreta:
 * cada cambio geográfico queda en FLU_ZONAS_HISTORIAL y las paradas de Fase 2 guardarán el radio vigente.
 */
class ZonasServicio
{
    /** Campos que la oficina puede escribir (ficha). */
    public const CAMPOS = ['ZONA_NOMBRE', 'ZONA_NOMBRELOCAL', 'ZONA_VEREDA', 'ZONA_MUNICIPIO', 'ZONA_MARGEN', 'ZONA_TIPO',
        'ZONA_LAT', 'ZONA_LNG', 'ZONA_RADIO', 'ZONA_POLIGONO', 'ZONA_PK', 'ZONA_ORDEN', 'ZONA_NOTA'];

    public static function reglas(): array
    {
        return [
            'ZONA_NOMBRE' => ['required', 'string', 'max:120'],
            'ZONA_NOMBRELOCAL' => ['nullable', 'string', 'max:120'],
            'ZONA_VEREDA' => ['nullable', 'string', 'max:120'],
            'ZONA_MUNICIPIO' => ['nullable', 'string', 'max:80'],
            'ZONA_MARGEN' => ['nullable', 'in:'.implode(',', Zona::MARGENES)],
            'ZONA_TIPO' => ['nullable', 'in:'.implode(',', Zona::TIPOS)],
            'ZONA_LAT' => ['required', 'numeric', 'between:-90,90'],
            'ZONA_LNG' => ['required', 'numeric', 'between:-180,180'],
            'ZONA_RADIO' => ['required', 'integer', 'between:20,5000'],
            'ZONA_POLIGONO' => ['nullable', 'array'],
            'ZONA_PK' => ['nullable', 'numeric', 'between:0,999'],
            'ZONA_ORDEN' => ['nullable', 'integer', 'min:0'],
            'ZONA_NOTA' => ['nullable', 'string', 'max:500'],
        ];
    }

    public static function mensajes(): array
    {
        return [
            'ZONA_NOMBRE.required' => 'Escribe el nombre de la zona.',
            'ZONA_LAT.required' => 'Falta la latitud: toca el mapa para ubicar la zona.',
            'ZONA_LNG.required' => 'Falta la longitud: toca el mapa para ubicar la zona.',
            'ZONA_RADIO.between' => 'El radio debe estar entre 20 y 5.000 m.',
            'ZONA_MARGEN.in' => 'Margen no válido (Oriental, Occidental, Isla o Cabecera).',
        ];
    }

    /** Crea una zona de oficina/Excel (ACTIVA por defecto). */
    public static function crear(array $d, string $origen = 'OFICINA', string $estado = 'ACTIVA'): Zona
    {
        static::validarPoligono($d['ZONA_POLIGONO'] ?? null);

        return DB::transaction(function () use ($d, $origen, $estado) {
            $z = new Zona(array_intersect_key($d, array_flip(static::CAMPOS)));
            $z->ZONA_TIPO ??= 'EMBARQUE';
            $z->ZONA_ORDEN ??= 0;
            $z->ZONA_RADIO ??= (int) ParametrosServicio::valor('radio_defecto_m', 300);
            $z->ZONA_ORIGEN = $origen;
            $z->ZONA_ESTADO = $estado;
            $z->save();
            static::historial($z, $origen === 'EXCEL' ? 'IMPORTAR' : 'CREAR', null, $z->geo());

            return $z;
        });
    }

    /** Actualiza la ficha y deja historial si cambió lo geográfico. */
    public static function actualizar(Zona $z, array $d, ?string $nota = null): Zona
    {
        if (array_key_exists('ZONA_POLIGONO', $d)) {
            static::validarPoligono($d['ZONA_POLIGONO']);
        }

        return DB::transaction(function () use ($z, $d, $nota) {
            $antes = $z->geo();
            $z->fill(array_intersect_key($d, array_flip(static::CAMPOS)));
            $z->ZONA_ORDEN ??= 0;
            $z->ZONA_TIPO ??= 'EMBARQUE';
            if ($z->ZONA_ESTADO === 'BORRADOR') {
                $z->ZONA_ESTADO = 'ACTIVA'; // la oficina guarda la ficha → activa
            }
            $z->save();
            $despues = $z->geo();
            if (static::cambioGeo($antes, $despues)) {
                static::historial($z, $antes['estado'] !== $despues['estado'] ? 'ESTADO' : 'EDITAR', $antes, $despues, $nota);
            }

            return $z;
        });
    }

    public static function cambiarEstado(Zona $z, string $estado, ?string $nota = null): Zona
    {
        abort_unless(in_array($estado, Zona::ESTADOS, true), 422, 'Estado no válido.');
        if ($z->ZONA_ESTADO === $estado) {
            return $z;
        }
        $antes = $z->geo();
        $z->ZONA_ESTADO = $estado;
        $z->save();
        static::historial($z, 'ESTADO', $antes, $z->geo(), $nota);

        return $z;
    }

    /**
     * Crea una zona capturada en el celular (PENDIENTE, origen CAMPO). Idempotente por uuid.
     * $d: uuid, nombre_local (obligatorio), nombre?, vereda?, margen?, lat, lng, precision?, radio?, nota?,
     *     lecturas? (array resumen), sospechoso?, similar_id?, foto? (ruta ya guardada en storage).
     */
    public static function crearDesdeCampo(array $d, ?string $dispUuid = null): Zona
    {
        if (! empty($d['uuid']) && ($ya = Zona::query()->where('ZONA_UUID', $d['uuid'])->first())) {
            return $ya;
        }
        $local = trim((string) ($d['nombre_local'] ?? $d['nombre'] ?? ''));
        if ($local === '' || ! is_numeric($d['lat'] ?? null) || ! is_numeric($d['lng'] ?? null)) {
            throw ValidationException::withMessages(['zona' => 'La zona necesita nombre local y coordenadas.']);
        }
        $margen = strtoupper((string) ($d['margen'] ?? ''));

        return DB::transaction(function () use ($d, $local, $margen, $dispUuid) {
            $z = new Zona([
                'ZONA_UUID' => $d['uuid'] ?? null,
                'ZONA_NOMBRE' => mb_substr(trim((string) ($d['nombre'] ?? '')) ?: $local, 0, 120),
                'ZONA_NOMBRELOCAL' => mb_substr($local, 0, 120),
                'ZONA_VEREDA' => isset($d['vereda']) ? mb_substr((string) $d['vereda'], 0, 120) : null,
                'ZONA_MUNICIPIO' => isset($d['municipio']) ? mb_substr((string) $d['municipio'], 0, 80) : null,
                'ZONA_MARGEN' => in_array($margen, Zona::MARGENES, true) ? $margen : null,
                'ZONA_TIPO' => 'EMBARQUE',
                'ZONA_LAT' => round((float) $d['lat'], 7), 'ZONA_LNG' => round((float) $d['lng'], 7),
                'ZONA_RADIO' => (int) ($d['radio'] ?? ParametrosServicio::valor('radio_defecto_m', 300)),
                'ZONA_PRECISIONCAPTURA' => isset($d['precision']) ? round((float) $d['precision'], 1) : null,
                'ZONA_NOTA' => isset($d['nota']) ? mb_substr((string) $d['nota'], 0, 500) : null,
                'ZONA_LECTURAS' => $d['lecturas'] ?? null,
                'ZONA_SOSPECHOSO' => (bool) ($d['sospechoso'] ?? false),
                'ZONA_SIMILARID' => ! empty($d['similar_id']) && Zona::query()->whereKey($d['similar_id'])->exists() ? (int) $d['similar_id'] : null,
                'ZONA_FOTO' => $d['foto'] ?? null,
                'ZONA_ORIGEN' => ($d['origen'] ?? 'CAMPO') === 'PASIVA' ? 'PASIVA' : 'CAMPO',
                'ZONA_ESTADO' => 'PENDIENTE',
                'DISP_UUID' => $dispUuid,
            ]);
            $z->save();
            static::historial($z, 'CREAR', null, $z->geo(), 'Capturada en campo');

            return $z;
        });
    }

    /** Aprueba una pendiente (opcionalmente ajustando centro/radio/nombre). */
    public static function aprobar(Zona $z, array $ajustes = []): Zona
    {
        abort_unless($z->ZONA_ESTADO === 'PENDIENTE', 422, 'Solo se aprueban zonas pendientes.');

        return DB::transaction(function () use ($z, $ajustes) {
            $antes = $z->geo();
            $z->fill(array_intersect_key($ajustes, array_flip(static::CAMPOS)));
            $z->ZONA_ESTADO = 'ACTIVA';
            $z->ZONA_RESOLUCION = 'APROBADA';
            $z->ZONA_REVISADOPOR = Zona::autor();
            $z->ZONA_FECHAREVISION = now();
            $z->save();
            static::historial($z, 'APROBAR', $antes, $z->geo(), $ajustes['nota'] ?? null);

            return $z;
        });
    }

    /**
     * Fusiona una pendiente con una zona existente: la pendiente queda INACTIVA (FUSIONADA) y, si se pide,
     * la existente toma el centro promedio (ponderado por precisión) o el de la captura.
     * $centro: 'conservar' | 'promedio' | 'captura'
     */
    public static function fusionar(Zona $pendiente, Zona $destino, string $centro = 'conservar', ?string $nota = null): Zona
    {
        abort_unless($pendiente->ZONA_ESTADO === 'PENDIENTE', 422, 'Solo se fusionan zonas pendientes.');
        abort_if($pendiente->ZONA_ID === $destino->ZONA_ID, 422, 'Elige otra zona para fusionar.');
        abort_if($destino->ZONA_ESTADO === 'INACTIVA', 422, 'No se puede fusionar con una zona inactiva.');

        return DB::transaction(function () use ($pendiente, $destino, $centro, $nota) {
            if ($centro !== 'conservar') {
                $antesD = $destino->geo();
                if ($centro === 'captura') {
                    $destino->ZONA_LAT = $pendiente->ZONA_LAT;
                    $destino->ZONA_LNG = $pendiente->ZONA_LNG;
                } else {
                    $w1 = 1 / max(5, (float) ($destino->ZONA_PRECISIONCAPTURA ?: 20)) ** 2;
                    $w2 = 1 / max(5, (float) ($pendiente->ZONA_PRECISIONCAPTURA ?: 20)) ** 2;
                    $destino->ZONA_LAT = round(($destino->ZONA_LAT * $w1 + $pendiente->ZONA_LAT * $w2) / ($w1 + $w2), 7);
                    $destino->ZONA_LNG = round(($destino->ZONA_LNG * $w1 + $pendiente->ZONA_LNG * $w2) / ($w1 + $w2), 7);
                }
                if (! $destino->ZONA_NOMBRELOCAL && $pendiente->ZONA_NOMBRELOCAL) {
                    $destino->ZONA_NOMBRELOCAL = $pendiente->ZONA_NOMBRELOCAL;
                }
                $destino->save();
                static::historial($destino, 'EDITAR', $antesD, $destino->geo(), 'Centro ajustado al fusionar con «'.$pendiente->ZONA_NOMBRE.'»');
            }
            $antes = $pendiente->geo();
            $pendiente->ZONA_ESTADO = 'INACTIVA';
            $pendiente->ZONA_RESOLUCION = 'FUSIONADA';
            $pendiente->ZONA_FUSIONADACON = $destino->ZONA_ID;
            $pendiente->ZONA_REVISADOPOR = Zona::autor();
            $pendiente->ZONA_FECHAREVISION = now();
            $pendiente->save();
            static::historial($pendiente, 'FUSIONAR', $antes, $pendiente->geo() + ['con' => $destino->ZONA_ID], $nota ?: 'Fusionada con «'.$destino->ZONA_NOMBRE.'»');

            return $destino;
        });
    }

    public static function rechazar(Zona $z, string $motivo): Zona
    {
        abort_unless($z->ZONA_ESTADO === 'PENDIENTE', 422, 'Solo se rechazan zonas pendientes.');
        $antes = $z->geo();
        $z->ZONA_ESTADO = 'INACTIVA';
        $z->ZONA_RESOLUCION = 'RECHAZADA';
        $z->ZONA_REVISADOPOR = Zona::autor();
        $z->ZONA_FECHAREVISION = now();
        $z->save();
        static::historial($z, 'RECHAZAR', $antes, $z->geo(), mb_substr($motivo, 0, 500));

        return $z;
    }

    /** Zonas vigentes (no inactivas) a menos de $metros de un punto: [['zona' => Zona, 'd' => m]]. */
    public static function cercanas(float $lat, float $lng, ?float $metros = null, ?int $excluir = null, bool $inclPendientes = true): array
    {
        $metros ??= (float) ParametrosServicio::valor('cercania_aviso_m', 300);
        $gLat = $metros / 111320;
        $gLng = $metros / (111320 * max(0.2, cos(deg2rad($lat))));
        $q = Zona::query()->vigentes()
            ->whereIn('ZONA_ESTADO', $inclPendientes ? ['ACTIVA', 'PENDIENTE', 'BORRADOR'] : ['ACTIVA'])
            ->whereBetween('ZONA_LAT', [$lat - $gLat, $lat + $gLat])->whereBetween('ZONA_LNG', [$lng - $gLng, $lng + $gLng])
            ->when($excluir, fn ($q) => $q->where('ZONA_ID', '<>', $excluir));
        $out = [];
        foreach ($q->get() as $z) {
            $d = GeoServicio::distancia($lat, $lng, $z->ZONA_LAT, $z->ZONA_LNG);
            if ($d < $metros) {
                $out[] = ['zona' => $z, 'd' => (int) round($d)];
            }
        }
        usort($out, fn ($a, $b) => $a['d'] <=> $b['d']);

        return $out;
    }

    /**
     * Pendientes agrupadas por conflicto: cada grupo reúne pendientes a < conflicto_m entre sí (componentes
     * conexos) y las zonas activas a < conflicto_m de cualquiera de ellas.
     * Devuelve [['pendientes' => [Zona…], 'existentes' => [['zona'=>Zona,'d'=>m]…]]]
     */
    public static function gruposPendientes(): array
    {
        $lim = (float) ParametrosServicio::valor('conflicto_m', 120);
        $pend = Zona::query()->vigentes()->where('ZONA_ESTADO', 'PENDIENTE')->with('similar')->orderBy('ZONA_FECHACREADO')->get()->values();
        $n = $pend->count();
        $padre = range(0, max(0, $n - 1));
        $raiz = function ($i) use (&$padre, &$raiz) {
            return $padre[$i] === $i ? $i : ($padre[$i] = $raiz($padre[$i]));
        };
        for ($i = 0; $i < $n; $i++) {
            for ($j = $i + 1; $j < $n; $j++) {
                if (GeoServicio::distancia($pend[$i]->ZONA_LAT, $pend[$i]->ZONA_LNG, $pend[$j]->ZONA_LAT, $pend[$j]->ZONA_LNG) < $lim) {
                    $padre[$raiz($i)] = $raiz($j);
                }
            }
        }
        $grupos = [];
        for ($i = 0; $i < $n; $i++) {
            $grupos[$raiz($i)][] = $pend[$i];
        }
        $out = [];
        foreach ($grupos as $miembros) {
            $existentes = [];
            foreach ($miembros as $p) {
                foreach (static::cercanas($p->ZONA_LAT, $p->ZONA_LNG, $lim, $p->ZONA_ID, false) as $c) {
                    $id = $c['zona']->ZONA_ID;
                    if (! isset($existentes[$id]) || $existentes[$id]['d'] > $c['d']) {
                        $existentes[$id] = $c;
                    }
                }
                if ($p->similar && $p->similar->ZONA_ESTADO === 'ACTIVA' && ! isset($existentes[$p->similar->ZONA_ID])) {
                    $existentes[$p->similar->ZONA_ID] = ['zona' => $p->similar,
                        'd' => (int) round(GeoServicio::distancia($p->ZONA_LAT, $p->ZONA_LNG, $p->similar->ZONA_LAT, $p->similar->ZONA_LNG))];
                }
            }
            usort($existentes, fn ($a, $b) => $a['d'] <=> $b['d']);
            $out[] = ['pendientes' => $miembros, 'existentes' => array_values($existentes),
                'conflicto' => count($miembros) > 1 || count($existentes) > 0];
        }
        usort($out, fn ($a, $b) => $b['conflicto'] <=> $a['conflicto']);

        return $out;
    }

    /**
     * ¿La coordenada cae en el área del embalse? Dentro del contorno trazado (con tolerancia en metros)
     * o, si no hay contorno, a menos de encuadre_radio_km del encuadre inicial.
     */
    public static function dentroDelEmbalse(float $lat, float $lng, float $toleranciaM = 1500, ?array $anillos = null): bool
    {
        $anillos ??= static::anillosEmbalse();
        if ($anillos) {
            foreach ($anillos as $a) {
                if (GeoServicio::dentroDeAnillo($lat, $lng, $a)) {
                    return true;
                }
                for ($i = 1, $n = count($a); $i < $n; $i++) {
                    if (GeoServicio::distanciaASegmento($lat, $lng, $a[$i - 1], $a[$i]) < $toleranciaM) {
                        return true;
                    }
                }
            }

            return false;
        }

        return GeoServicio::distancia($lat, $lng, (float) ParametrosServicio::valor('encuadre_lat', 2.94), (float) ParametrosServicio::valor('encuadre_lng', -76.70))
            <= (float) ParametrosServicio::valor('encuadre_radio_km', 40) * 1000;
    }

    /** Anillos exteriores del contorno del embalse trazado (vacío si aún no hay). */
    public static function anillosEmbalse(): array
    {
        return GeoServicio::anillos(Capa::query()->where('CAPA_CLAVE', 'embalse')->whereNull('CAPA_FECHAELIMINADO')->first()?->CAPA_GEOJSON);
    }

    /** Rutas que usan la zona (para avisar antes de inactivar). */
    public static function rutasQueLaUsan(Zona $z): array
    {
        return RutaZona::query()->join('FLU_RUTAS', 'FLU_RUTAS.RUTA_ID', '=', 'FLU_RUTA_ZONAS.RUTA_ID')
            ->where('ZONA_ID', $z->ZONA_ID)->whereNull('RUTA_FECHAELIMINADO')->distinct()->pluck('RUTA_NOMBRE')->all();
    }

    public static function historial(Zona $z, string $accion, ?array $antes, ?array $despues, ?string $nota = null): void
    {
        ZonaHistorial::create(['ZONA_ID' => $z->ZONA_ID, 'ZOHI_ACCION' => $accion, 'ZOHI_ANTES' => $antes, 'ZOHI_DESPUES' => $despues, 'ZOHI_NOTA' => $nota]);
    }

    protected static function cambioGeo(array $a, array $b): bool
    {
        return abs($a['lat'] - $b['lat']) > 1e-7 || abs($a['lng'] - $b['lng']) > 1e-7 || $a['radio'] !== $b['radio']
            || json_encode($a['poligono']) !== json_encode($b['poligono']) || $a['estado'] !== $b['estado'];
    }

    protected static function validarPoligono($p): void
    {
        if ($p === null || $p === []) {
            return;
        }
        $err = GeoServicio::errorGeojson($p);
        if (! $err && ! in_array($p['type'] ?? '', ['Polygon', 'MultiPolygon'], true)) {
            $err = 'El polígono de la zona debe ser de tipo Polygon.';
        }
        if (! $err && count(GeoServicio::posiciones($p)) < 4) {
            $err = 'El polígono necesita al menos tres puntos.';
        }
        if ($err) {
            throw ValidationException::withMessages(['ZONA_POLIGONO' => $err]);
        }
    }
}

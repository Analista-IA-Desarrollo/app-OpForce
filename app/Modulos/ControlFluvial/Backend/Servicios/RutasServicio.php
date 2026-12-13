<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Modulos\ControlFluvial\Backend\Modelos\Ruta;
use App\Modulos\ControlFluvial\Backend\Modelos\RutaZona;
use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rutas y servicios: ficha, secuencia ordenada de zonas (obligatoria, hora objetivo) y línea guía.
 * RUTA_CODIGO es el código del selector TIFL_RUTA (R001…) que usa TIEMPOS_FLUVIALES: así la Fase 3
 * consolida cada viaje en la ruta correcta sin duplicar catálogos.
 */
class RutasServicio
{
    public static function reglas(?int $id = null): array
    {
        return [
            'RUTA_CODIGO' => ['nullable', 'string', 'max:20', 'unique:FLU_RUTAS,RUTA_CODIGO'.($id ? ','.$id.',RUTA_ID' : '')],
            'RUTA_NOMBRE' => ['required', 'string', 'max:150'],
            'RUTA_SERVICIO' => ['nullable', 'string', 'max:80'],
            'RUTA_COLOR' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'RUTA_LINEAGUIA' => ['nullable', 'array'],
            'RUTA_NOTA' => ['nullable', 'string', 'max:500'],
            'RUTA_ACTIVA' => ['boolean'],
            'zonas' => ['array'],
            'zonas.*.zona_id' => ['required', 'integer'],
            'zonas.*.obligatoria' => ['boolean'],
            'zonas.*.hora' => ['nullable', 'date_format:H:i'],
        ];
    }

    /** Opciones del selector TIFL_RUTA: código => texto. */
    public static function codigosTiflRuta(): array
    {
        return DB::table('SELECTORES_OPCIONES')->join('SELECTORES', 'SELECTORES.SELE_ID', '=', 'SELECTORES_OPCIONES.SELE_ID')
            ->where('SELE_NAME', 'TIFL_RUTA')->orderBy('SEOP_VALUE')->pluck('SEOP_TEXT', 'SEOP_VALUE')->all();
    }

    public static function guardar(?Ruta $r, array $d): Ruta
    {
        if (! empty($d['RUTA_LINEAGUIA'])) {
            $err = GeoServicio::errorGeojson($d['RUTA_LINEAGUIA']);
            if (! $err && ($d['RUTA_LINEAGUIA']['type'] ?? '') !== 'LineString') {
                $err = 'La línea guía debe ser una línea (LineString).';
            }
            if ($err) {
                throw ValidationException::withMessages(['RUTA_LINEAGUIA' => $err]);
            }
        }
        if (! empty($d['RUTA_CODIGO']) && ! array_key_exists($d['RUTA_CODIGO'], static::codigosTiflRuta())) {
            throw ValidationException::withMessages(['RUTA_CODIGO' => 'El código no existe en el selector de rutas (TIFL_RUTA).']);
        }
        $zonas = $d['zonas'] ?? null;
        if ($zonas !== null) {
            $ids = array_map(fn ($z) => (int) $z['zona_id'], $zonas);
            $validas = Zona::query()->vigentes()->whereIn('ZONA_ID', $ids)->whereIn('ZONA_ESTADO', ['ACTIVA', 'PENDIENTE'])->pluck('ZONA_ID')->all();
            if ($faltan = array_diff($ids, $validas)) {
                throw ValidationException::withMessages(['zonas' => 'Hay zonas inactivas o inexistentes en la secuencia (id '.implode(', ', $faltan).').']);
            }
        }

        return DB::transaction(function () use ($r, $d, $zonas) {
            $r ??= new Ruta;
            $r->fill(array_intersect_key($d, array_flip(['RUTA_CODIGO', 'RUTA_NOMBRE', 'RUTA_SERVICIO', 'RUTA_COLOR', 'RUTA_LINEAGUIA', 'RUTA_NOTA', 'RUTA_ACTIVA'])));
            $r->RUTA_CODIGO = $r->RUTA_CODIGO ?: null;
            $r->save();
            if ($zonas !== null) {
                RutaZona::query()->where('RUTA_ID', $r->RUTA_ID)->delete();
                foreach (array_values($zonas) as $i => $z) {
                    RutaZona::create(['RUTA_ID' => $r->RUTA_ID, 'ZONA_ID' => (int) $z['zona_id'], 'RUZO_ORDEN' => $i + 1,
                        'RUZO_OBLIGATORIA' => (bool) ($z['obligatoria'] ?? true), 'RUZO_HORAOBJETIVO' => $z['hora'] ?? null]);
                }
                // La secuencia no tiene traza: se «toca» la ruta para que cambie la versión del mapa.
                $r->touch();
            }

            return $r->refresh()->load('paradas');
        });
    }

    public static function eliminar(Ruta $r): void
    {
        $r->RUTA_ELIMINADOPOR = Ruta::autor();
        $r->RUTA_FECHAELIMINADO = now();
        $r->RUTA_ACTIVA = false;
        $r->save();
    }
}

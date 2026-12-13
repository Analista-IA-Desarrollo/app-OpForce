<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Modulos\ControlFluvial\Backend\Excepciones\ReintentarEvento;
use App\Modulos\ControlFluvial\Backend\Modelos\Dispositivo;
use App\Modulos\ControlFluvial\Backend\Modelos\Sincronizacion;
use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use App\Modulos\ControlFluvial\Backend\Servicios\Concerns\ManejaJornadasServicio;
use Carbon\Carbon;
use Illuminate\Database\QueryException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Recibe los lotes de la cola de salida del celular (POST campo-fluvial/api/sync).
 *
 * - Append-only: cada evento queda en FLU_SINCRONIZACION tal como llegó (payload, hora del
 *   dispositivo, desfase, dispositivo y usuario). Nada se actualiza ni se borra ahí.
 * - Idempotente por uuid: si el uuid ya existe se responde DUPLICADO con el resultado original
 *   (el celular lo da por subido). Dos peticiones simultáneas: la llave única decide.
 * - Cada evento se aplica en su propia transacción junto con su fila de bitácora: o quedan
 *   ambos o ninguno. Un evento malo (RECHAZADO) no frena al resto del lote.
 * - Entidades/acciones desconocidas (p. ej. de una app más nueva) se guardan como ACEPTADO
 *   sin procesar: no se pierden y se pueden reprocesar luego.
 * - La hora del dispositivo nunca es motivo de rechazo (documento §7).
 *
 * Fase 2: agregar manejadores en MANEJADORES ('jornada.abrir', 'parada.confirmar', …).
 */
class SincronizacionCampoServicio
{
    use ManejaJornadasServicio;

    public const MANEJADORES = [
        'zona.crear' => 'zonaCrear',
        // Fase 2 · la jornada en el agua (Concerns\ManejaJornadas)
        'jornada.abrir' => 'jornadaAbrir',
        'jornada.cerrar' => 'jornadaCerrar',
        'viaje.iniciar' => 'viajeIniciar',
        'viaje.cerrar' => 'viajeCerrar',
        'parada.registrar' => 'paradaRegistrar',
        'parada.confirmar' => 'paradaConfirmar',
        'parada.descartar' => 'paradaDescartar',
        'parada.zarpe' => 'paradaZarpe',
        'movimiento.crear' => 'movimientoCrear',
        'novedad.crear' => 'novedadCrear',
        'rastro.lote' => 'rastroLote',
    ];

    public const MAX_EVENTOS = 100;

    /** Carpeta de fotos de campo en el disco privado «local». */
    public const CARPETA_FOTOS = 'control-fluvial/fotos';

    public function procesar(Dispositivo $disp, array $eventos): array
    {
        $resultados = [];
        foreach (array_slice($eventos, 0, self::MAX_EVENTOS) as $ev) {
            $resultados[] = $this->uno($disp, is_array($ev) ? $ev : []);
        }

        return $resultados;
    }

    protected function uno(Dispositivo $disp, array $ev): array
    {
        $uuid = (string) ($ev['uuid'] ?? '');
        if (! Str::isUuid($uuid)) {
            return ['uuid' => $uuid, 'resultado' => 'RECHAZADO', 'mensaje' => 'Evento sin uuid válido.'];
        }
        $previo = Sincronizacion::query()->where('SYNC_UUID', $uuid)->first();
        if ($previo) {
            return $this->duplicado($previo);
        }
        $entidad = Str::limit((string) ($ev['entidad'] ?? ''), 30, '');
        $accion = Str::limit((string) ($ev['accion'] ?? ''), 30, '');
        $payload = is_array($ev['payload'] ?? null) ? $ev['payload'] : [];
        $meta = ['desfase_ms' => $ev['desfase_ms'] ?? null, 'intentos' => $ev['intentos'] ?? null];

        try {
            return DB::transaction(function () use ($disp, $uuid, $entidad, $accion, $payload, $meta, $ev) {
                $metodo = self::MANEJADORES[$entidad.'.'.$accion] ?? null;
                $r = $metodo ? $this->{$metodo}($disp, $payload) : ['resultado' => 'ACEPTADO', 'mensaje' => 'Guardado sin procesar (entidad desconocida).'];
                Sincronizacion::query()->create([
                    'SYNC_UUID' => $uuid,
                    'SYNC_ENTIDAD' => $entidad ?: 'desconocida',
                    'SYNC_ACCION' => $accion ?: 'desconocida',
                    'SYNC_PAYLOAD' => $payload + ['_meta' => $meta],
                    'SYNC_RECIBIDO' => now(),
                    'DISP_UUID' => $disp->DISP_UUID,
                    'USER_ID' => $disp->USER_ID,
                    'SYNC_RESULTADO' => Str::limit($r['resultado'].(isset($r['id']) ? ' #'.$r['id'] : '').(isset($r['mensaje']) ? ' · '.$r['mensaje'] : ''), 300, ''),
                    'SYNC_HORADISPOSITIVO' => $this->fecha($ev['hora_dispositivo'] ?? null),
                ]);

                return ['uuid' => $uuid] + $r;
            });
        } catch (ReintentarEvento $e) {
            // Llegó antes que aquello de lo que depende: nada se guarda y el celular reintenta.
            return ['uuid' => $uuid, 'resultado' => 'ERROR', 'mensaje' => $e->getMessage()];
        } catch (ValidationException $e) {
            return ['uuid' => $uuid, 'resultado' => 'RECHAZADO', 'mensaje' => Str::limit(implode(' ', $e->validator->errors()->all()), 250)];
        } catch (QueryException $e) {
            // Llave única: otra petición guardó el mismo evento al mismo tiempo.
            $previo = Sincronizacion::query()->where('SYNC_UUID', $uuid)->first();
            if ($previo) {
                return $this->duplicado($previo);
            }
            Log::error('Control Fluvial · error al sincronizar', ['uuid' => $uuid, 'error' => $e->getMessage()]);

            return ['uuid' => $uuid, 'resultado' => 'ERROR', 'mensaje' => 'No se pudo guardar; se reintentará.'];
        }
    }

    protected function duplicado(Sincronizacion $previo): array
    {
        $txt = (string) $previo->SYNC_RESULTADO;
        preg_match('/#(\d+)/', $txt, $m);
        $rechazado = str_starts_with($txt, 'RECHAZADO');

        return array_filter([
            'uuid' => $previo->SYNC_UUID,
            'resultado' => $rechazado ? 'RECHAZADO' : 'DUPLICADO',
            'id' => isset($m[1]) ? (int) $m[1] : null,
            'mensaje' => $rechazado ? trim(substr($txt, strpos($txt, '·') ?: 9), ' ·') : null,
        ], fn ($v) => $v !== null);
    }

    /** «Registrar esta zona»: crea la zona PENDIENTE (origen CAMPO) para que el supervisor la apruebe. */
    protected function zonaCrear(Dispositivo $disp, array $p): array
    {
        $v = Validator::make($p, [
            'uuid' => 'required|uuid',
            'nombre_local' => 'required|string|max:120',
            'vereda' => 'nullable|string|max:120',
            'margen' => 'nullable|in:'.implode(',', Zona::MARGENES),
            'lat' => 'required|numeric|between:-90,90',
            'lng' => 'required|numeric|between:-180,180',
            'precision' => 'nullable|numeric|min:0|max:100000',
            'nota' => 'nullable|string|max:400',
            'misma_que' => 'nullable|integer',
            'foto_uuid' => 'nullable|uuid',
            'indicios' => 'nullable|array',
            'lecturas' => 'nullable|array',
        ], [], ['nombre_local' => 'nombre', 'lat' => 'latitud', 'lng' => 'longitud']);
        if ($v->fails()) {
            return ['resultado' => 'RECHAZADO', 'mensaje' => Str::limit(implode(' ', $v->errors()->all()), 250)];
        }
        $existente = Zona::query()->where('ZONA_UUID', $p['uuid'])->first();
        if ($existente) {
            return ['resultado' => 'DUPLICADO', 'id' => $existente->ZONA_ID];
        }
        $similar = isset($p['misma_que']) ? Zona::query()->find((int) $p['misma_que']) : null;
        $indicios = array_values(array_filter(array_map('strval', $p['indicios'] ?? []), fn ($i) => preg_match('/^[a-z_]{3,40}$/', $i)));
        $lecturas = array_slice(array_values(array_filter($p['lecturas'] ?? [], 'is_array')), 0, 200);
        $nota = trim(implode(' ', array_filter([
            $p['nota'] ?? null,
            $similar ? '(En campo dijeron que es la misma que «'.$similar->ZONA_NOMBRE.'».)' : null,
        ])));
        $foto = ! empty($p['foto_uuid']) ? self::CARPETA_FOTOS.'/'.$p['foto_uuid'].'.webp' : null;

        $zona = ZonasServicio::crearDesdeCampo([
            'uuid' => $p['uuid'],
            'nombre_local' => trim($p['nombre_local']),
            'vereda' => $p['vereda'] ?? null,
            'margen' => $p['margen'] ?? null,
            'lat' => (float) $p['lat'],
            'lng' => (float) $p['lng'],
            'precision' => $p['precision'] ?? null,
            'nota' => $nota !== '' ? $nota : null,
            'foto' => $foto && disco_archivos()->exists($foto) ? $foto : null,
            'lecturas' => [
                'n' => (int) ($p['aceptadas'] ?? count($lecturas)),
                'descartadas' => (int) ($p['descartadas'] ?? 0),
                'segundos' => (int) ($p['segundos'] ?? 0),
                'precision_m' => isset($p['precision']) ? (float) $p['precision'] : null,
                'dispersion_m' => isset($p['dispersion']) ? (float) $p['dispersion'] : null,
                'indicios' => $indicios,
                'foto_uuid' => $p['foto_uuid'] ?? null,
                'dispositivo' => $disp->DISP_NOMBRE,
                'lecturas' => $lecturas,
            ],
            'sospechoso' => (bool) ($p['sospechoso'] ?? false) || count($indicios) > 0,
            'similar_id' => $similar?->ZONA_ID,
        ], $disp->DISP_UUID);

        return ['resultado' => 'CREADO', 'id' => $zona->ZONA_ID];
    }

    /** Foto (u otro binario) de una entidad ya enviada o por enviar. Idempotente por uuid. */
    public function archivo(Dispositivo $disp, array $datos, UploadedFile $archivo): array
    {
        $uuid = $datos['uuid'];
        $previo = Sincronizacion::query()->where('SYNC_UUID', $uuid)->first();
        if ($previo) {
            return $this->duplicado($previo);
        }
        // Auditoría 2026-12: no se pegan fotos a jornadas, novedades ni zonas de otro celular.
        if ($this->archivoAjeno($disp, $datos['entidad'] ?? null, $datos['entidad_uuid'] ?? null)) {
            Log::warning('Control Fluvial · foto para un registro de otro celular', ['disp' => $disp->DISP_UUID, 'entidad' => $datos['entidad'] ?? null, 'uuid' => $datos['entidad_uuid'] ?? null]);

            return ['uuid' => $uuid, 'resultado' => 'RECHAZADO', 'mensaje' => 'Ese registro no es de este celular.'];
        }
        $ruta = self::CARPETA_FOTOS.'/'.$datos['archivo_uuid'].'.webp';
        // Auditoría 2026-12: una foto ya guardada no se reemplaza (otro evento con el mismo archivo_uuid).
        if (! disco_archivos()->exists($ruta)) {
            disco_archivos()->putFileAs(self::CARPETA_FOTOS, $archivo, $datos['archivo_uuid'].'.webp');
        }

        try {
            return DB::transaction(function () use ($disp, $datos, $uuid, $ruta, $archivo) {
                $id = $this->adjuntarArchivo($disp, $datos['entidad'] ?? null, $datos['entidad_uuid'] ?? null, $datos['tipo'] ?? null, $ruta);
                if (($datos['entidad'] ?? '') === 'zona' && ! empty($datos['entidad_uuid'])) {
                    $zona = Zona::query()->where('ZONA_UUID', $datos['entidad_uuid'])->where('DISP_UUID', $disp->DISP_UUID)->first();
                    if ($zona && ! $zona->ZONA_FOTO) {
                        $zona->ZONA_FOTO = $ruta;
                        $zona->save();
                    }
                    $id = $zona?->ZONA_ID;
                }
                Sincronizacion::query()->create([
                    'SYNC_UUID' => $uuid,
                    'SYNC_ENTIDAD' => 'archivo',
                    'SYNC_ACCION' => $datos['tipo'] ?? 'foto',
                    'SYNC_PAYLOAD' => ['ruta' => $ruta, 'bytes' => $archivo->getSize(), 'tipo' => $archivo->getMimeType(),
                        'entidad' => $datos['entidad'] ?? null, 'entidad_uuid' => $datos['entidad_uuid'] ?? null],
                    'SYNC_RECIBIDO' => now(),
                    'DISP_UUID' => $disp->DISP_UUID,
                    'USER_ID' => $disp->USER_ID,
                    'SYNC_RESULTADO' => 'CREADO'.($id ? ' #'.$id : ''),
                    'SYNC_HORADISPOSITIVO' => $this->fecha($datos['hora_dispositivo'] ?? null),
                ]);

                return ['uuid' => $uuid, 'resultado' => 'CREADO', 'id' => $id];
            });
        } catch (QueryException $e) {
            $previo = Sincronizacion::query()->where('SYNC_UUID', $uuid)->first();

            return $previo ? $this->duplicado($previo) : ['uuid' => $uuid, 'resultado' => 'ERROR', 'mensaje' => 'No se pudo guardar; se reintentará.'];
        }
    }

    protected function fecha($valor): ?Carbon
    {
        try {
            return $valor ? Carbon::parse((string) $valor)->setTimezone(config('app.timezone')) : null;
        } catch (\Throwable) {
            return null;
        }
    }
}

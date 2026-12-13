<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios\Concerns;

use App\Modulos\ControlFluvial\Backend\Excepciones\ReintentarEvento;
use App\Modulos\ControlFluvial\Backend\Modelos\Dispositivo;
use App\Modulos\ControlFluvial\Backend\Modelos\Jornada;
use App\Modulos\ControlFluvial\Backend\Modelos\Movimiento;
use App\Modulos\ControlFluvial\Backend\Modelos\Novedad;
use App\Modulos\ControlFluvial\Backend\Modelos\Parada;
use App\Modulos\ControlFluvial\Backend\Modelos\Rastro;
use App\Modulos\ControlFluvial\Backend\Modelos\Ruta;
use App\Modulos\ControlFluvial\Backend\Modelos\Viaje;
use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Fase 2 · eventos de la jornada que sube el celular (los usa SincronizacionCampo).
 *
 *   jornada.abrir / jornada.cerrar        viaje.iniciar / viaje.cerrar
 *   parada.registrar / parada.confirmar / parada.descartar / parada.zarpe
 *   movimiento.crear   novedad.crear   rastro.lote
 *
 * Reglas: idempotentes por el uuid de la entidad (además del uuid del evento); la hora del celular nunca
 * es motivo de rechazo; si llega algo antes que su «padre» se lanza ReintentarEvento (el celular reintenta).
 * Lo de campo no se edita en el servidor: los estados solo avanzan (ABIERTA → CERRADA, SIN_CONFIRMAR → CONFIRMADA).
 */
trait ManejaJornadasServicio
{
    protected function rechazo($v): array
    {
        return ['resultado' => 'RECHAZADO', 'mensaje' => Str::limit(implode(' ', $v->errors()->all()), 250)];
    }

    /** Auditoría 2026-12: ¿la jornada es de este celular (y de su usuario actual)? */
    protected function jornadaPropia(Dispositivo $disp, $jornId): bool
    {
        return $jornId && Jornada::query()->whereKey($jornId)
            ->where('DISP_UUID', $disp->DISP_UUID)->where('USER_ID', $disp->USER_ID)->exists();
    }

    /** Auditoría 2026-12: el uuid es de otro celular → RECHAZADO (mismo camino que un evento inválido). */
    protected function ajeno(Dispositivo $disp, string $que, ?string $uuid): never
    {
        Log::warning('Control Fluvial · evento sobre un registro de otro celular', ['disp' => $disp->DISP_UUID, 'entidad' => $que, 'uuid' => $uuid]);

        throw ValidationException::withMessages(['uuid' => 'Ese registro ('.$que.') no es de este celular.']);
    }

    protected function jornadaDe(Dispositivo $disp, ?string $uuid): Jornada
    {
        $j = $uuid ? Jornada::query()->where('JORN_UUID', $uuid)->first() : null;
        if (! $j) {
            throw new ReintentarEvento('Esperando la jornada.');
        }
        // Auditoría 2026-12: antes se buscaba por uuid global sin mirar el dueño.
        if ($j->DISP_UUID !== $disp->DISP_UUID || (int) $j->USER_ID !== (int) $disp->USER_ID) {
            $this->ajeno($disp, 'jornada', $uuid);
        }

        return $j;
    }

    protected function viajeDe(Dispositivo $disp, ?string $uuid): Viaje
    {
        $v = $uuid ? Viaje::query()->where('VIAJ_UUID', $uuid)->first() : null;
        if (! $v) {
            throw new ReintentarEvento('Esperando el viaje.');
        }
        if (! $this->jornadaPropia($disp, $v->JORN_ID)) {
            $this->ajeno($disp, 'viaje', $uuid);
        }

        return $v;
    }

    protected function paradaDe(Dispositivo $disp, ?string $uuid): Parada
    {
        $p = $uuid ? Parada::query()->where('PRDA_UUID', $uuid)->first() : null;
        if (! $p) {
            throw new ReintentarEvento('Esperando la parada.');
        }
        if (! $this->jornadaPropia($disp, Viaje::query()->whereKey($p->VIAJ_ID)->value('JORN_ID'))) {
            $this->ajeno($disp, 'parada', $uuid);
        }

        return $p;
    }

    /** Ruta de una foto ya subida (si llegó antes que su evento). */
    protected function fotoSubida(?string $fotoUuid): ?string
    {
        if (! $fotoUuid || ! Str::isUuid($fotoUuid)) {
            return null;
        }
        $ruta = self::CARPETA_FOTOS.'/'.$fotoUuid.'.webp';

        return disco_archivos()->exists($ruta) ? $ruta : null;
    }

    protected function jornadaAbrir(Dispositivo $disp, array $p): array
    {
        $v = Validator::make($p, [
            'uuid' => 'required|uuid', 'fecha' => 'required|date_format:Y-m-d', 'lancha' => 'required|string|max:20',
            'ruta_id' => 'nullable|integer', 'tripulacion' => 'nullable|array|max:12', 'abierta' => 'required|string|max:40',
            'horometro_ini' => 'nullable|numeric|min:0|max:99999999', 'sin_foto' => 'nullable|string|max:200',
            'foto_uuid' => 'nullable|uuid', 'nota' => 'nullable|string|max:500',
        ]);
        if ($v->fails()) {
            return $this->rechazo($v);
        }
        if ($j = Jornada::query()->where('JORN_UUID', $p['uuid'])->first()) {
            // Auditoría 2026-12: si el uuid es de otro celular → RECHAZADO (no se devuelve el id ajeno).
            if ($j->DISP_UUID !== $disp->DISP_UUID || (int) $j->USER_ID !== (int) $disp->USER_ID) {
                $this->ajeno($disp, 'jornada', $p['uuid']);
            }

            return ['resultado' => 'DUPLICADO', 'id' => $j->JORN_ID];
        }
        $trip = array_values(array_map(fn ($t) => [
            'id' => isset($t['id']) ? (int) $t['id'] : null,
            'nombre' => Str::limit((string) ($t['nombre'] ?? ''), 120, ''),
            'rol' => Str::limit((string) ($t['rol'] ?? ''), 20, ''),
        ], array_filter($p['tripulacion'] ?? [], 'is_array')));
        $j = Jornada::query()->create([
            'JORN_UUID' => $p['uuid'],
            'JORN_FECHA' => $p['fecha'],
            'JORN_LANCHA' => mb_strtoupper(trim($p['lancha'])),
            'RUTA_ID' => ! empty($p['ruta_id']) && Ruta::query()->whereKey($p['ruta_id'])->exists() ? (int) $p['ruta_id'] : null,
            'USER_ID' => $disp->USER_ID,
            'JORN_TRIPULACION' => $trip,
            'JORN_ESTADO' => 'ABIERTA',
            'JORN_ABIERTA' => $this->fecha($p['abierta']) ?? now(),
            'JORN_HOROMETROINI' => isset($p['horometro_ini']) ? round((float) $p['horometro_ini'], 1) : null,
            'JORN_SINFOTOINI' => $p['sin_foto'] ?? null,
            'JORN_FOTOINI' => $this->fotoSubida($p['foto_uuid'] ?? null),
            'JORN_NOTA' => $p['nota'] ?? null,
            'DISP_UUID' => $disp->DISP_UUID,
        ]);

        return ['resultado' => 'CREADO', 'id' => $j->JORN_ID];
    }

    protected function jornadaCerrar(Dispositivo $disp, array $p): array
    {
        $v = Validator::make($p, [
            'uuid' => 'required|uuid', 'cerrada' => 'required|string|max:40',
            'horometro_fin' => 'nullable|numeric|min:0|max:99999999', 'sin_foto' => 'nullable|string|max:200',
            'foto_uuid' => 'nullable|uuid', 'resumen' => 'nullable|array', 'nota' => 'nullable|string|max:500',
        ]);
        if ($v->fails()) {
            return $this->rechazo($v);
        }
        $j = $this->jornadaDe($disp, $p['uuid']);
        if ($j->JORN_ESTADO !== 'ABIERTA') {
            return ['resultado' => 'DUPLICADO', 'id' => $j->JORN_ID];
        }
        $cerrada = $this->fecha($p['cerrada']) ?? now();
        $j->fill([
            'JORN_ESTADO' => 'CERRADA',
            'JORN_CERRADA' => $cerrada,
            'JORN_HOROMETROFIN' => isset($p['horometro_fin']) ? round((float) $p['horometro_fin'], 1) : null,
            'JORN_SINFOTOFIN' => $p['sin_foto'] ?? null,
            'JORN_RESUMEN' => $p['resumen'] ?? null,
        ]);
        if ($foto = $this->fotoSubida($p['foto_uuid'] ?? null)) {
            $j->JORN_FOTOFIN = $foto;
        }
        if (! empty($p['nota'])) {
            $j->JORN_NOTA = trim(($j->JORN_NOTA ? $j->JORN_NOTA.' · ' : '').$p['nota']);
        }
        $j->save();
        // Viajes que quedaron abiertos (p. ej. si el celular no alcanzó a mandar su cierre).
        Viaje::query()->where('JORN_ID', $j->JORN_ID)->where('VIAJ_ESTADO', 'EN_CURSO')
            ->update(['VIAJ_ESTADO' => 'CERRADO', 'VIAJ_FIN' => $cerrada, 'VIAJ_MODIFICADOPOR' => 'SISTEMA', 'VIAJ_FECHAMODIFICADO' => now()]);

        return ['resultado' => 'ACTUALIZADO', 'id' => $j->JORN_ID];
    }

    protected function viajeIniciar(Dispositivo $disp, array $p): array
    {
        $v = Validator::make($p, [
            'uuid' => 'required|uuid', 'jornada_uuid' => 'required|uuid', 'numero' => 'nullable|integer|min:1|max:999',
            'ruta_id' => 'nullable|integer', 'inicio' => 'required|string|max:40',
        ]);
        if ($v->fails()) {
            return $this->rechazo($v);
        }
        if ($x = Viaje::query()->where('VIAJ_UUID', $p['uuid'])->first()) {
            // Auditoría 2026-12: uuid de otro celular → RECHAZADO.
            if (! $this->jornadaPropia($disp, $x->JORN_ID)) {
                $this->ajeno($disp, 'viaje', $p['uuid']);
            }

            return ['resultado' => 'DUPLICADO', 'id' => $x->VIAJ_ID];
        }
        $j = $this->jornadaDe($disp, $p['jornada_uuid']);
        $viaje = Viaje::query()->create([
            'VIAJ_UUID' => $p['uuid'], 'JORN_ID' => $j->JORN_ID,
            'RUTA_ID' => ! empty($p['ruta_id']) && Ruta::query()->whereKey($p['ruta_id'])->exists() ? (int) $p['ruta_id'] : $j->RUTA_ID,
            'VIAJ_NUMERO' => (int) ($p['numero'] ?? 1), 'VIAJ_ESTADO' => 'EN_CURSO',
            'VIAJ_INICIO' => $this->fecha($p['inicio']) ?? now(),
        ]);

        return ['resultado' => 'CREADO', 'id' => $viaje->VIAJ_ID];
    }

    protected function viajeCerrar(Dispositivo $disp, array $p): array
    {
        $v = Validator::make($p, ['uuid' => 'required|uuid', 'fin' => 'required|string|max:40', 'km' => 'nullable|numeric|min:0|max:9999']);
        if ($v->fails()) {
            return $this->rechazo($v);
        }
        $viaje = $this->viajeDe($disp, $p['uuid']);
        if ($viaje->VIAJ_ESTADO !== 'EN_CURSO') {
            return ['resultado' => 'DUPLICADO', 'id' => $viaje->VIAJ_ID];
        }
        $viaje->fill(['VIAJ_ESTADO' => 'CERRADO', 'VIAJ_FIN' => $this->fecha($p['fin']) ?? now(),
            'VIAJ_KM' => isset($p['km']) ? round((float) $p['km'], 2) : null])->save();

        return ['resultado' => 'ACTUALIZADO', 'id' => $viaje->VIAJ_ID];
    }

    protected function paradaRegistrar(Dispositivo $disp, array $p): array
    {
        $v = Validator::make($p, [
            'uuid' => 'required|uuid', 'viaje_uuid' => 'required|uuid', 'zona_id' => 'nullable|integer', 'zona_uuid' => 'nullable|uuid',
            'llegada' => 'required|string|max:40', 'zarpe' => 'nullable|string|max:40',
            'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180',
            'precision' => 'nullable|numeric|min:0|max:100000', 'radio' => 'nullable|integer|min:0|max:100000',
            'origen' => 'nullable|in:GPS,MANUAL', 'estado' => 'required|in:CONFIRMADA,SIN_CONFIRMAR,DESCARTADA,PROPUESTA',
            'sospechoso' => 'nullable|boolean', 'indicios' => 'nullable|array', 'nombre_sitio' => 'nullable|string|max:120',
        ]);
        if ($v->fails()) {
            return $this->rechazo($v);
        }
        if ($x = Parada::query()->where('PRDA_UUID', $p['uuid'])->first()) {
            // Auditoría 2026-12: uuid de otro celular → RECHAZADO.
            if (! $this->jornadaPropia($disp, Viaje::query()->whereKey($x->VIAJ_ID)->value('JORN_ID'))) {
                $this->ajeno($disp, 'parada', $p['uuid']);
            }

            return ['resultado' => 'DUPLICADO', 'id' => $x->PRDA_ID];
        }
        $viaje = $this->viajeDe($disp, $p['viaje_uuid']);
        $zona = null;
        if (! empty($p['zona_id'])) {
            $zona = Zona::query()->find((int) $p['zona_id']);
        }
        if (! $zona && ! empty($p['zona_uuid'])) {
            // Zona registrada en el celular que quizá aún no llega: si no está, se reintenta.
            $zona = Zona::query()->where('ZONA_UUID', $p['zona_uuid'])->first();
            if (! $zona) {
                throw new ReintentarEvento('Esperando la zona registrada en campo.');
            }
            if ($zona->ZONA_FUSIONADACON) {
                $zona = Zona::query()->find($zona->ZONA_FUSIONADACON) ?? $zona;
            }
        }
        $indicios = array_values(array_filter(array_map('strval', $p['indicios'] ?? []), fn ($i) => preg_match('/^[a-z_]{3,40}$/', $i)));
        $parada = Parada::query()->create([
            'PRDA_UUID' => $p['uuid'], 'VIAJ_ID' => $viaje->VIAJ_ID, 'ZONA_ID' => $zona?->ZONA_ID,
            'PRDA_LLEGADA' => $this->fecha($p['llegada']) ?? now(),
            'PRDA_ZARPE' => isset($p['zarpe']) ? $this->fecha($p['zarpe']) : null,
            'PRDA_LAT' => $p['lat'] ?? null, 'PRDA_LNG' => $p['lng'] ?? null, 'PRDA_PRECISION' => $p['precision'] ?? null,
            'PRDA_RADIO' => $p['radio'] ?? $zona?->ZONA_RADIO,
            'PRDA_ORIGEN' => $p['origen'] ?? 'GPS',
            'PRDA_ESTADO' => $p['estado'] === 'PROPUESTA' ? 'SIN_CONFIRMAR' : $p['estado'],
            'PRDA_SOSPECHOSO' => (bool) ($p['sospechoso'] ?? false) || count($indicios) > 0,
            'PRDA_INDICIOS' => $indicios ?: null,
            'PRDA_NOMBRESITIO' => $p['nombre_sitio'] ?? null,
        ]);

        return ['resultado' => 'CREADO', 'id' => $parada->PRDA_ID];
    }

    /** La tripulación confirma después una parada que quedó SIN_CONFIRMAR (o elige la zona). */
    protected function paradaConfirmar(Dispositivo $disp, array $p): array
    {
        $v = Validator::make($p, ['uuid' => 'required|uuid', 'zona_id' => 'nullable|integer']);
        if ($v->fails()) {
            return $this->rechazo($v);
        }
        $parada = $this->paradaDe($disp, $p['uuid']);
        if ($parada->PRDA_ESTADO === 'CONFIRMADA') {
            return ['resultado' => 'DUPLICADO', 'id' => $parada->PRDA_ID];
        }
        $parada->PRDA_ESTADO = 'CONFIRMADA';
        if (! empty($p['zona_id']) && ! $parada->ZONA_ID && Zona::query()->whereKey($p['zona_id'])->exists()) {
            $parada->ZONA_ID = (int) $p['zona_id'];
        }
        $parada->save();

        return ['resultado' => 'ACTUALIZADO', 'id' => $parada->PRDA_ID];
    }

    protected function paradaDescartar(Dispositivo $disp, array $p): array
    {
        if (! Str::isUuid((string) ($p['uuid'] ?? ''))) {
            return ['resultado' => 'RECHAZADO', 'mensaje' => 'Parada sin uuid válido.'];
        }
        $parada = $this->paradaDe($disp, $p['uuid'] ?? null);
        if ($parada->PRDA_ESTADO === 'DESCARTADA') {
            return ['resultado' => 'DUPLICADO', 'id' => $parada->PRDA_ID];
        }
        if ($parada->movimientos()->exists()) {
            return ['resultado' => 'RECHAZADO', 'mensaje' => 'La parada ya tiene conteos; no se descarta.'];
        }
        $parada->PRDA_ESTADO = 'DESCARTADA';
        $parada->save();

        return ['resultado' => 'ACTUALIZADO', 'id' => $parada->PRDA_ID];
    }

    protected function paradaZarpe(Dispositivo $disp, array $p): array
    {
        if (! Str::isUuid((string) ($p['uuid'] ?? ''))) {
            return ['resultado' => 'RECHAZADO', 'mensaje' => 'Parada sin uuid válido.'];
        }
        $parada = $this->paradaDe($disp, $p['uuid'] ?? null);
        if ($parada->PRDA_ZARPE) {
            return ['resultado' => 'DUPLICADO', 'id' => $parada->PRDA_ID];
        }
        $parada->PRDA_ZARPE = $this->fecha($p['zarpe'] ?? null) ?? now();
        $parada->save();

        return ['resultado' => 'ACTUALIZADO', 'id' => $parada->PRDA_ID];
    }

    protected function movimientoCrear(Dispositivo $disp, array $p): array
    {
        $v = Validator::make($p, [
            'uuid' => 'required|uuid', 'parada_uuid' => 'required|uuid',
            'tipo' => 'required|in:'.implode(',', Movimiento::TIPOS),
            'categoria' => 'required|in:'.implode(',', Movimiento::CATEGORIAS),
            'cantidad' => 'required|integer|between:-9999,9999|not_in:0',
            'origen' => 'nullable|in:CONTEO,AJUSTE', 'motivo' => 'nullable|string|max:300', 'hora' => 'nullable|string|max:40',
        ]);
        if ($v->fails()) {
            return $this->rechazo($v);
        }
        if ($x = Movimiento::query()->where('MOVI_UUID', $p['uuid'])->first()) {
            // Auditoría 2026-12: uuid de otro celular → RECHAZADO.
            if (! $this->jornadaPropia($disp, Viaje::query()->whereKey($x->VIAJ_ID)->value('JORN_ID'))) {
                $this->ajeno($disp, 'movimiento', $p['uuid']);
            }

            return ['resultado' => 'DUPLICADO', 'id' => $x->MOVI_ID];
        }
        $origen = $p['origen'] ?? 'CONTEO';
        if ($origen === 'CONTEO' && $p['cantidad'] < 0) {
            return ['resultado' => 'RECHAZADO', 'mensaje' => 'Un conteo no puede ser negativo (usa un ajuste).'];
        }
        if ($origen === 'AJUSTE' && blank($p['motivo'] ?? null)) {
            return ['resultado' => 'RECHAZADO', 'mensaje' => 'El ajuste necesita un motivo.'];
        }
        $parada = $this->paradaDe($disp, $p['parada_uuid']);
        $m = Movimiento::query()->create([
            'MOVI_UUID' => $p['uuid'], 'PRDA_ID' => $parada->PRDA_ID, 'VIAJ_ID' => $parada->VIAJ_ID,
            'MOVI_TIPO' => $p['tipo'], 'MOVI_CATEGORIA' => $p['categoria'], 'MOVI_CANTIDAD' => (int) $p['cantidad'],
            'MOVI_ORIGEN' => $origen, 'MOVI_MOTIVO' => $p['motivo'] ?? null,
            'MOVI_AUTOR' => $disp->usuario->username ?? 'CAMPO', 'MOVI_DONDE' => 'CAMPO',
            'MOVI_HORADISPOSITIVO' => $this->fecha($p['hora'] ?? null),
        ]);

        return ['resultado' => 'CREADO', 'id' => $m->MOVI_ID];
    }

    protected function novedadCrear(Dispositivo $disp, array $p): array
    {
        $v = Validator::make($p, [
            'uuid' => 'required|uuid', 'jornada_uuid' => 'required|uuid', 'viaje_uuid' => 'nullable|uuid', 'parada_uuid' => 'nullable|uuid',
            'tipo' => 'required|in:'.implode(',', Novedad::TIPOS), 'gravedad' => 'nullable|in:'.implode(',', Novedad::GRAVEDADES),
            'descripcion' => 'nullable|string|max:500', 'lat' => 'nullable|numeric|between:-90,90', 'lng' => 'nullable|numeric|between:-180,180',
            'hora' => 'required|string|max:40', 'foto_uuid' => 'nullable|uuid',
        ]);
        if ($v->fails()) {
            return $this->rechazo($v);
        }
        if ($x = Novedad::query()->where('NOVE_UUID', $p['uuid'])->first()) {
            // Auditoría 2026-12: uuid de otro celular → RECHAZADO.
            if (! $this->jornadaPropia($disp, $x->JORN_ID)) {
                $this->ajeno($disp, 'novedad', $p['uuid']);
            }

            return ['resultado' => 'DUPLICADO', 'id' => $x->NOVE_ID];
        }
        $j = $this->jornadaDe($disp, $p['jornada_uuid']);
        $viaje = ! empty($p['viaje_uuid']) ? Viaje::query()->where('VIAJ_UUID', $p['viaje_uuid'])->first() : null;
        $parada = ! empty($p['parada_uuid']) ? Parada::query()->where('PRDA_UUID', $p['parada_uuid'])->first() : null;
        // Auditoría 2026-12: el viaje y la parada (opcionales) tienen que ser de la misma jornada.
        if ($viaje && (int) $viaje->JORN_ID !== (int) $j->JORN_ID) {
            $this->ajeno($disp, 'viaje', $p['viaje_uuid']);
        }
        if ($parada && ! Viaje::query()->whereKey($parada->VIAJ_ID)->where('JORN_ID', $j->JORN_ID)->exists()) {
            $this->ajeno($disp, 'parada', $p['parada_uuid']);
        }
        $n = Novedad::query()->create([
            'NOVE_UUID' => $p['uuid'], 'JORN_ID' => $j->JORN_ID, 'VIAJ_ID' => $viaje?->VIAJ_ID, 'PRDA_ID' => $parada?->PRDA_ID,
            'NOVE_TIPO' => $p['tipo'], 'NOVE_GRAVEDAD' => $p['gravedad'] ?? 'MEDIA', 'NOVE_DESCRIPCION' => $p['descripcion'] ?? null,
            'NOVE_LAT' => $p['lat'] ?? null, 'NOVE_LNG' => $p['lng'] ?? null, 'NOVE_HORA' => $this->fecha($p['hora']) ?? now(),
            'NOVE_FOTO' => $this->fotoSubida($p['foto_uuid'] ?? null),
        ]);

        return ['resultado' => 'CREADO', 'id' => $n->NOVE_ID];
    }

    /** Lote de puntos del rastro: [[lat, lng, precisión, velocidad m/s, rumbo, tiempo ms], …]. */
    protected function rastroLote(Dispositivo $disp, array $p): array
    {
        $v = Validator::make($p, ['jornada_uuid' => 'required|uuid', 'viaje_uuid' => 'nullable|uuid', 'puntos' => 'required|array|max:600']);
        if ($v->fails()) {
            return $this->rechazo($v);
        }
        $j = $this->jornadaDe($disp, $p['jornada_uuid']);
        $viaje = ! empty($p['viaje_uuid']) ? Viaje::query()->where('VIAJ_UUID', $p['viaje_uuid'])->first(['VIAJ_ID', 'JORN_ID']) : null;
        // Auditoría 2026-12: el viaje del rastro tiene que ser de la misma jornada.
        if ($viaje && (int) $viaje->JORN_ID !== (int) $j->JORN_ID) {
            $this->ajeno($disp, 'viaje', $p['viaje_uuid']);
        }
        $viajeId = $viaje?->VIAJ_ID;
        $filas = [];
        $zona = config('app.timezone');
        foreach ($p['puntos'] as $x) {
            if (! is_array($x) || count($x) < 6 || ! is_numeric($x[0]) || ! is_numeric($x[1]) || ! is_numeric($x[5])) {
                continue;
            }
            $lat = (float) $x[0];
            $lng = (float) $x[1];
            if (abs($lat) > 90 || abs($lng) > 180) {
                continue;
            }
            $filas[] = [
                'JORN_ID' => $j->JORN_ID, 'VIAJ_ID' => $viajeId, 'RAST_LAT' => $lat, 'RAST_LNG' => $lng,
                'RAST_PRECISION' => is_numeric($x[2]) ? min(99999, (float) $x[2]) : null,
                'RAST_VELOCIDAD' => is_numeric($x[3]) ? max(0, min(999, (float) $x[3])) : null,
                'RAST_RUMBO' => is_numeric($x[4]) ? (int) round((float) $x[4]) % 360 : null,
                'RAST_TOMADO' => Carbon::createFromTimestampMs((int) $x[5])->setTimezone($zona),
                'RAST_SUBIDO' => now(),
            ];
        }
        foreach (array_chunk($filas, 200) as $lote) {
            Rastro::query()->insert($lote);
        }

        return ['resultado' => 'CREADO', 'mensaje' => count($filas).' puntos'];
    }

    /**
     * Auditoría 2026-12: ¿la foto apunta a una jornada, novedad o zona que ya existe y es de otro celular?
     * (Si aún no existe no es ajena: la foto puede llegar antes que su evento.)
     */
    protected function archivoAjeno(Dispositivo $disp, ?string $entidad, ?string $entidadUuid): bool
    {
        if (! $entidadUuid) {
            return false;
        }

        return match ($entidad) {
            'jornada' => ($j = Jornada::query()->where('JORN_UUID', $entidadUuid)->first(['JORN_ID'])) && ! $this->jornadaPropia($disp, $j->JORN_ID),
            'novedad' => ($n = Novedad::query()->where('NOVE_UUID', $entidadUuid)->first(['JORN_ID'])) && ! $this->jornadaPropia($disp, $n->JORN_ID),
            'zona' => ($z = Zona::query()->where('ZONA_UUID', $entidadUuid)->first(['DISP_UUID'])) && $z->DISP_UUID !== $disp->DISP_UUID,
            default => false,
        };
    }

    /** Foto subida para una jornada (horómetro) o una novedad. */
    protected function adjuntarArchivo(Dispositivo $disp, ?string $entidad, ?string $entidadUuid, ?string $tipo, string $ruta): ?int
    {
        // Auditoría 2026-12: solo a entidades de este celular (archivo() ya lo revisó antes de guardar).
        if (! $entidadUuid || $this->archivoAjeno($disp, $entidad, $entidadUuid)) {
            return null;
        }
        if ($entidad === 'jornada') {
            $j = Jornada::query()->where('JORN_UUID', $entidadUuid)->first();
            if (! $j) {
                return null;
            }
            $campo = $tipo === 'horometro-fin' ? 'JORN_FOTOFIN' : 'JORN_FOTOINI';
            if (! $j->{$campo}) {
                $j->{$campo} = $ruta;
                $j->save();
            }

            return $j->JORN_ID;
        }
        if ($entidad === 'novedad') {
            $n = Novedad::query()->where('NOVE_UUID', $entidadUuid)->first();
            if ($n && ! $n->NOVE_FOTO) {
                $n->NOVE_FOTO = $ruta;
                $n->save();
            }

            return $n?->NOVE_ID;
        }

        return null;
    }
}

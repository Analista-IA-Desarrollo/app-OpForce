<?php

namespace App\Modulos\ControlFluvial\Backend\Controladores;

use App\Modulos\ControlFluvial\Backend\Modelos\Dispositivo;
use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use App\Modulos\ControlFluvial\Backend\Servicios\CampoCatalogosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\CampoDispositivosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\MapaDatosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\SincronizacionCampoServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

/**
 * API de la app de campo. Toda respuesta trae `hora_servidor` (ms) para que el celular mida el
 * desfase de su reloj, y las autenticadas con token traen `expira` (el celular decide sin red).
 */
class CampoApiControlador extends Controller
{
    protected function ms(): int
    {
        return (int) floor(microtime(true) * 1000);
    }

    protected function disp(Request $r): Dispositivo
    {
        return $r->attributes->get('cf_dispositivo');
    }

    protected function base(Dispositivo $d): array
    {
        return [
            'hora_servidor' => $this->ms(),
            'expira' => $d->DISP_EXPIRA?->toIso8601String(),
            'usuario' => ['nombre' => $d->usuario->name, 'usuario' => $d->usuario->username],
        ];
    }

    /** Sesión web (cookie) disponible: la app la usa la primera vez para pedir el token. */
    public function sesion(Request $request)
    {
        $u = $request->user();
        $disp = Str::isUuid((string) $request->query('dispositivo'))
            ? Dispositivo::query()->where('DISP_UUID', $request->query('dispositivo'))->first() : null;

        return response()->json([
            'autenticado' => (bool) $u,
            'puede' => $u ? $u->can('cf-campo') : false,
            'usuario' => $u ? ['nombre' => $u->name, 'usuario' => $u->username] : null,
            'csrf' => $u ? csrf_token() : null,
            'consentimiento' => $u && $disp && (int) $disp->USER_ID === (int) $u->id ? $disp->DISP_CONSENTIMIENTO?->toIso8601String() : null,
            'horas' => CampoDispositivosServicio::horas(),
            'hora_servidor' => $this->ms(),
        ])->header('Cache-Control', 'no-store');
    }

    /** Consentimiento + token del dispositivo (con la sesión web). */
    public function dispositivo(Request $request)
    {
        $datos = $request->validate([
            'dispositivo' => 'required|uuid',
            'consentimiento' => 'nullable|boolean',
        ]);
        $r = CampoDispositivosServicio::emitir($request->user(), $datos['dispositivo'], $request->userAgent(), $datos['consentimiento'] ?? false);
        if (($r['error'] ?? null) === CampoDispositivosServicio::AJENO) {
            // Auditoría 2026-12: el celular es de otro usuario; antes se le reasignaba.
            return response()->json(['codigo' => $r['error'], 'mensaje' => 'Este celular está registrado a otro usuario. Primero debe «Salir de este celular» o pedir a la oficina que lo retire.', 'hora_servidor' => $this->ms()], 409);
        }
        if (isset($r['error'])) {
            return response()->json(['codigo' => $r['error'], 'mensaje' => 'Falta aceptar el consentimiento.', 'hora_servidor' => $this->ms()], 422);
        }
        $d = $r['dispositivo'];
        $d->setRelation('usuario', $request->user());

        return response()->json($this->base($d) + [
            'token' => $r['token'],
            'dispositivo' => $d->DISP_UUID,
            'consentimiento' => $d->DISP_CONSENTIMIENTO?->toIso8601String(),
            'horas' => CampoDispositivosServicio::horas(),
        ])->header('Cache-Control', 'no-store');
    }

    /** ¿Sigue vigente? (al abrir la app con red). Renueva el vencimiento. */
    public function estado(Request $request)
    {
        $d = CampoDispositivosServicio::renovar($this->disp($request), $this->desfase($request));

        return response()->json($this->base($d) + ['version' => MapaDatosServicio::version('activas')]);
    }

    /** Paquete para trabajar sin red: zonas activas, rutas, capas, parámetros + mis zonas capturadas. */
    public function paquete(Request $request)
    {
        $d = $this->disp($request);
        $catalogos = CampoCatalogosServicio::datos();
        $version = MapaDatosServicio::version('activas');
        $etag = '"cfc-'.$version.'-'.$d->USER_ID.'-'.substr(md5(json_encode($catalogos)), 0, 8).'"';
        $cab = ['ETag' => $etag, 'Cache-Control' => 'private, no-cache', 'X-CF-Version' => $version];
        if (trim((string) $request->header('If-None-Match')) === $etag) {
            return response('', 304, $cab);
        }
        $paquete = MapaDatosServicio::paquete('activas', $version);
        // Fase 2: lanchas, tripulación, último horómetro y catálogos de conteo / novedades.
        $paquete['campo'] = $catalogos;
        // Estado de lo que este usuario registró en campo (para ver si ya lo aprobaron).
        $paquete['mis_zonas'] = Zona::query()->where('ZONA_ORIGEN', 'CAMPO')
            ->where(fn ($q) => $q->where('DISP_UUID', $d->DISP_UUID)->orWhere('ZONA_CREADOPOR', $d->usuario->username))
            ->orderByDesc('ZONA_ID')->limit(200)
            ->get(['ZONA_ID', 'ZONA_UUID', 'ZONA_ESTADO', 'ZONA_RESOLUCION', 'ZONA_NOMBRE'])
            ->map(fn ($z) => ['id' => $z->ZONA_ID, 'uuid' => $z->ZONA_UUID, 'estado' => $z->ZONA_ESTADO, 'resolucion' => $z->ZONA_RESOLUCION, 'nombre' => $z->ZONA_NOMBRE])
            ->all();

        return response()->json($paquete + $this->base($d), 200, $cab, JSON_UNESCAPED_UNICODE);
    }

    /** Lote de la cola de salida (idempotente por uuid). */
    public function sync(Request $request, SincronizacionCampoServicio $sinc)
    {
        $request->validate([
            'eventos' => 'required|array|max:'.SincronizacionCampoServicio::MAX_EVENTOS,
            'eventos.*' => 'array',
        ]);
        $d = $this->disp($request);
        $resultados = $sinc->procesar($d, $request->input('eventos'));
        CampoDispositivosServicio::renovar($d, $this->desfase($request));

        return response()->json($this->base($d) + [
            'resultados' => $resultados,
            'version' => MapaDatosServicio::version('activas'),
        ]);
    }

    public function archivo(Request $request, SincronizacionCampoServicio $sinc)
    {
        $datos = $request->validate([
            'uuid' => 'required|uuid',
            'archivo_uuid' => 'required|uuid',
            'entidad' => 'nullable|string|max:30',
            'entidad_uuid' => 'nullable|uuid',
            'tipo' => 'nullable|string|max:30',
            'hora_dispositivo' => 'nullable|string|max:40',
            'archivo' => 'required|file|max:3072|mimes:webp,jpg,jpeg,png',
        ]);
        $d = $this->disp($request);
        $r = $sinc->archivo($d, $datos, $request->file('archivo'));
        CampoDispositivosServicio::renovar($d);

        return response()->json($this->base($d) + $r);
    }

    /** «Salir de este celular»: revoca el token de este dispositivo. */
    public function salir(Request $request)
    {
        CampoDispositivosServicio::revocar($this->disp($request));

        return response()->json(['ok' => true, 'hora_servidor' => $this->ms()]);
    }

    /** Desfase que midió el celular (servidor − celular) → se guarda como celular − servidor. */
    protected function desfase(Request $request): ?int
    {
        $v = $request->input('desfase_ms', $request->header('X-CF-Desfase'));

        return is_numeric($v) ? -1 * (int) $v : null;
    }
}

<?php

namespace App\Modulos\Correo\Backend\Controladores;

use App\Integraciones\Google\Gmail;
use App\Integraciones\Google\GoogleCalendar;
use App\Integraciones\Google\GoogleException;
use App\Integraciones\Google\GoogleOAuth;
use App\Modulos\Correo\Backend\Modelos\CorreoAsistente;
use App\Modulos\Correo\Backend\Servicios\AvisosServicio;
use App\Modulos\Correo\Backend\Servicios\GeminiServicio;
use App\Nucleo\Backend\Servicios\Avisos\AvisosSolicitudesServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Mi asistente de correo: cada persona conecta su Gmail y el asistente le ordena la bandeja.
 * Todo lo que llega aquí es de la persona que inició sesión: nunca se lee ni se envía con otra cuenta.
 */
class CorreoControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function asistente(): CorreoAsistente
    {
        return CorreoAsistente::de((int) auth()->id());
    }

    protected function gmail(): Gmail
    {
        $a = $this->asistente();
        abort_unless($a->conectado(), 409, 'Conecta tu Gmail primero.');

        return new Gmail($a);
    }

    /** Respuesta JSON de error entendible (y 401 cuando hay que reconectar). */
    protected function falla(\Throwable $e, string $que)
    {
        if ($e instanceof GoogleException) {
            return response()->json(['error' => $e->getMessage(), 'reconectar' => $e->getCode() === 401], $e->getCode() === 401 ? 401 : 502);
        }
        Log::error("Mi asistente de correo · $que", ['usuario' => auth()->id(), 'error' => $e->getMessage()]);

        return response()->json(['error' => "No se pudo $que. Intenta de nuevo."], 500);
    }

    // ───────────────────────── Página ─────────────────────────

    public function index()
    {
        return view('correo::app', [
            'page_heading' => false,
            'googleConfigurado' => GoogleOAuth::configurado(),
        ]);
    }

    /** Código del asistente (módulos ES) servido desde resources/, sin compilar. */
    public function recurso(string $ruta)
    {
        $base = realpath(app_path('Modulos/Correo/Frontend/Scripts'));
        $archivo = realpath($base.'/'.$ruta);
        abort_unless($archivo && str_starts_with($archivo, $base.DIRECTORY_SEPARATOR) && str_ends_with($archivo, '.js'), 404);

        return response()->file($archivo, ['Content-Type' => 'application/javascript; charset=utf-8', 'Cache-Control' => 'no-cache']);
    }

    // ───────────────────────── Conexión con Google ─────────────────────────

    public function conectar(Request $request)
    {
        if (! GoogleOAuth::configurado()) {
            flash_alert('El administrador aún no ha configurado la conexión con Google (GOOGLE_CLIENT_ID y GOOGLE_CLIENT_SECRET).', 'warning');

            return redirect()->route('correo.index');
        }
        $estado = Str::random(40);
        $request->session()->put('correo_oauth_estado', $estado);

        return redirect()->away(GoogleOAuth::urlAutorizacion($estado, auth()->user()->email ?? null));
    }

    public function callback(Request $request)
    {
        $esperado = $request->session()->pull('correo_oauth_estado');
        if ($request->query('error')) {
            flash_alert('No se conectó tu Gmail: cancelaste o no aceptaste los permisos.', 'warning');

            return redirect()->route('correo.index');
        }
        if (! $esperado || ! hash_equals($esperado, (string) $request->query('state'))) {
            flash_alert('La conexión con Google venció o no es válida. Inténtalo de nuevo.', 'danger');

            return redirect()->route('correo.index');
        }
        try {
            $t = GoogleOAuth::canjear((string) $request->query('code'));
            $dominios = config('correo.dominios');
            if ($dominios && ! in_array(Str::after($t['email'], '@'), $dominios, true)) {
                flash_alert('Solo se pueden conectar cuentas de '.implode(', ', array_map(fn ($d) => '@'.$d, $dominios)).'. Elegiste '.$t['email'].'.', 'danger');

                return redirect()->route('correo.index');
            }
            foreach (config('correo.google.requeridos') as $s) {
                if (! str_contains($t['scope'], $s)) {
                    flash_alert('Para que el asistente funcione debes aceptar todos los permisos de Gmail. Vuelve a conectarlo.', 'warning');

                    return redirect()->route('correo.index');
                }
            }
            $a = $this->asistente();
            $a->forceFill([
                'CRAS_EMAIL' => $t['email'],
                'CRAS_NOMBRE' => $t['nombre'] ?: (auth()->user()->name ?? null),
                'CRAS_TOKENACCESO' => $t['access_token'],
                'CRAS_TOKENVENCE' => now()->addSeconds($t['expires_in']),
                'CRAS_TOKENREFRESCO' => $t['refresh_token'] ?: $a->CRAS_TOKENREFRESCO,
                'CRAS_ALCANCES' => Str::limit($t['scope'], 500, ''),
                'CRAS_CONECTADO' => now(),
            ])->save();
            if (! $a->CRAS_TOKENREFRESCO) {
                flash_alert('Google no entregó el permiso permanente. Quita el acceso de «EcoGestion» en tu cuenta de Google y vuelve a conectar.', 'warning');
            } elseif (! str_contains($t['scope'], (string) config('correo.google.calendario'))) {
                flash_alert('¡Listo! Tu Gmail '.$t['email'].' quedó conectado (sin Google Calendar: puedes conectarlo después desde la pestaña Calendario).', 'success');
            } else {
                flash_alert('¡Listo! Tu Gmail '.$t['email'].' y tu Google Calendar quedaron conectados.', 'success');
            }
            AvisosServicio::olvidar((int) auth()->id());
        } catch (\Throwable $e) {
            Log::warning('Mi asistente de correo · conexión con Google', ['usuario' => auth()->id(), 'error' => $e->getMessage()]);
            flash_alert('No se pudo conectar tu Gmail: '.$e->getMessage(), 'danger');
        }

        return redirect()->route('correo.index');
    }

    public function desconectar()
    {
        GoogleOAuth::revocar($this->asistente());
        flash_alert('Tu Gmail quedó desconectado de EcoGestion. Lo que le enseñaste a tu asistente se conserva.', 'info');

        return redirect()->route('correo.index');
    }

    // ───────────────────────── API del asistente ─────────────────────────

    public function estado()
    {
        $a = $this->asistente();
        $u = auth()->user();

        return response()->json([
            'conectado' => $a->conectado(),
            'cuenta' => $a->CRAS_EMAIL,
            'usuario' => ['nombre' => $a->CRAS_NOMBRE ?: ($u->name ?? ''), 'email' => $a->CRAS_EMAIL ?: ($u->email ?? '')],
            'google' => GoogleOAuth::configurado(),
            'ia' => GeminiServicio::configurado(),
            'calendario' => $a->conCalendario(),
            'perfil' => [
                'config' => $a->CRAS_CONFIG ?: (object) [],
                'entrenamiento' => $a->CRAS_ENTRENAMIENTO ?: (object) [],
                'memoria' => $a->CRAS_MEMORIA ?: [],
                'estados' => $a->CRAS_ESTADOS ?: (object) [],
                'progreso' => $a->CRAS_PROGRESO ?: (object) [],
                'tareas' => $a->CRAS_TAREAS ?: [],
                'recordatorios' => $a->CRAS_RECORDATORIOS ?: [],
            ],
        ]);
    }

    public function correos(Request $request)
    {
        try {
            $q = trim((string) $request->query('q'));

            return response()->json(['mensajes' => $this->gmail()->listar($q !== '' ? $q : config('correo.consulta'), min(100, (int) config('correo.maximo', 60)))]);
        } catch (\Throwable $e) {
            return $this->falla($e, 'leer tu Gmail');
        }
    }

    public function hilo(string $hiloId)
    {
        try {
            return response()->json(['mensajes' => $this->gmail()->hilo($hiloId)]);
        } catch (\Throwable $e) {
            return $this->falla($e, 'abrir la conversación');
        }
    }

    public function adjunto(Request $request, string $mensajeId, string $adjuntoId)
    {
        try {
            $datos = $this->gmail()->adjunto($mensajeId, $adjuntoId);
            $nombre = Str::limit(preg_replace('/[^\pL\pN ._()-]+/u', '_', (string) $request->query('nombre', 'adjunto')), 120, '');

            return response($datos, 200, [
                'Content-Type' => 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="'.($nombre ?: 'adjunto').'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        } catch (\Throwable $e) {
            return $this->falla($e, 'descargar el adjunto');
        }
    }

    public function organizar(Request $request)
    {
        $d = $request->validate([
            'ids' => ['required', 'array', 'max:500'], 'ids.*' => ['string', 'max:100'],
            'etiquetas' => ['array', 'max:6'], 'etiquetas.*' => ['string', 'max:40'],
            'quitarEtiquetas' => ['array', 'max:6'], 'quitarEtiquetas.*' => ['string', 'max:40'],
            'archivar' => ['boolean'], 'restaurar' => ['boolean'],
        ]);
        $limpiar = fn ($l) => array_values(array_filter(array_map(fn ($n) => trim(preg_replace('/[^\pL\pN _.\-]/u', '', $n)), $l ?? [])));
        try {
            $n = $this->gmail()->organizar($d['ids'], $limpiar($d['etiquetas'] ?? []), $limpiar($d['quitarEtiquetas'] ?? []), $d['archivar'] ?? true, $d['restaurar'] ?? false);

            return response()->json(['ok' => true, 'tocados' => $n]);
        } catch (\Throwable $e) {
            return $this->falla($e, 'organizar tu Gmail');
        }
    }

    public function leido(Request $request)
    {
        $d = $request->validate(['ids' => ['required', 'array', 'max:500'], 'ids.*' => ['string', 'max:100'], 'leido' => ['boolean']]);
        try {
            $this->gmail()->marcarLeido($d['ids'], $d['leido'] ?? true);

            return response()->json(['ok' => true]);
        } catch (\Throwable $e) {
            return $this->falla($e, 'marcar el correo');
        }
    }

    public function enviar(Request $request)
    {
        $d = $request->validate([
            'para' => ['required', 'array', 'min:1', 'max:30'], 'para.*' => ['string', 'max:200'],
            'cc' => ['array', 'max:30'], 'cc.*' => ['string', 'max:200'],
            'asunto' => ['required', 'string', 'max:300'],
            'cuerpo' => ['required', 'string', 'max:50000'],
            'hiloId' => ['nullable', 'string', 'max:100'],
            'responderA' => ['nullable', 'string', 'max:100'],
        ]);
        try {
            $r = $this->gmail()->responder($d['para'], $d['cc'] ?? [], $d['asunto'], $d['cuerpo'], $d['hiloId'] ?? null, $d['responderA'] ?? null);
            Log::info('Mi asistente de correo · enviado', ['usuario' => auth()->id(), 'para' => $d['para'], 'asunto' => $d['asunto'], 'id' => $r['id']]);

            return response()->json(['ok' => true] + $r);
        } catch (\Throwable $e) {
            return $this->falla($e, 'enviar el correo');
        }
    }

    public function reenviar(Request $request)
    {
        $d = $request->validate([
            'mensajeId' => ['required', 'string', 'max:100'],
            'para' => ['required', 'array', 'min:1', 'max:30'], 'para.*' => ['string', 'max:200'],
            'cc' => ['array', 'max:30'], 'cc.*' => ['string', 'max:200'],
            'nota' => ['nullable', 'string', 'max:20000'],
        ]);
        try {
            $r = $this->gmail()->reenviar($d['mensajeId'], $d['para'], $d['cc'] ?? [], (string) ($d['nota'] ?? ''));
            Log::info('Mi asistente de correo · reenviado', ['usuario' => auth()->id(), 'para' => $d['para'], 'id' => $r['id']]);

            return response()->json(['ok' => true] + $r);
        } catch (\Throwable $e) {
            return $this->falla($e, 'reenviar el correo');
        }
    }

    /** Guarda lo que la persona le enseña a su asistente (solo las partes que llegan). */
    public function perfil(Request $request)
    {
        $d = $request->validate([
            'config' => ['sometimes', 'array'], 'entrenamiento' => ['sometimes', 'array'], 'memoria' => ['sometimes', 'array', 'max:100'],
            'estados' => ['sometimes', 'array'], 'progreso' => ['sometimes', 'array'],
            'tareas' => ['sometimes', 'array', 'max:500'], 'recordatorios' => ['sometimes', 'array', 'max:300'], 'resumen' => ['sometimes', 'array'],
        ]);
        $a = $this->asistente();
        $mapa = ['config' => 'CRAS_CONFIG', 'entrenamiento' => 'CRAS_ENTRENAMIENTO', 'memoria' => 'CRAS_MEMORIA', 'estados' => 'CRAS_ESTADOS', 'progreso' => 'CRAS_PROGRESO',
            'tareas' => 'CRAS_TAREAS', 'recordatorios' => 'CRAS_RECORDATORIOS', 'resumen' => 'CRAS_RESUMEN'];
        foreach ($mapa as $k => $col) {
            if (array_key_exists($k, $d)) {
                abort_if(strlen(json_encode($d[$k])) > 200000, 422, 'Demasiada información.');
                $a->{$col} = $d[$k];
            }
        }
        $a->save();
        if (array_intersect(array_keys($d), ['tareas', 'recordatorios', 'resumen', 'config', 'entrenamiento'])) {
            AvisosServicio::olvidar((int) auth()->id());
        }

        return response()->json(['ok' => true]);
    }

    // ───────────────────────── Google Calendar ─────────────────────────

    public function calendario(Request $request)
    {
        $d = $request->validate(['desde' => ['required', 'date'], 'hasta' => ['required', 'date', 'after:desde']]);
        $a = $this->asistente();
        if (! $a->conCalendario()) {
            return response()->json(['conectado' => false, 'eventos' => []]);
        }
        try {
            $desde = Carbon::parse($d['desde']);
            $hasta = Carbon::parse($d['hasta']);
            abort_if($desde->diffInDays($hasta) > 100, 422, 'Rango demasiado grande.');

            return response()->json(['conectado' => true, 'eventos' => (new GoogleCalendar($a))->eventos($desde, $hasta)]);
        } catch (\Throwable $e) {
            return $this->falla($e, 'leer tu Google Calendar');
        }
    }

    public function calendarioCrear(Request $request)
    {
        $d = $request->validate([
            'titulo' => ['required', 'string', 'max:250'], 'descripcion' => ['nullable', 'string', 'max:6000'],
            'fecha' => ['required', 'date_format:Y-m-d'], 'hora' => ['nullable', 'date_format:H:i'], 'minutos' => ['nullable', 'integer', 'min:5', 'max:600'],
        ]);
        $a = $this->asistente();
        abort_unless($a->conCalendario(), 409, 'Conecta tu Google Calendar primero.');
        try {
            $r = (new GoogleCalendar($a))->crear($d['titulo'], (string) ($d['descripcion'] ?? ''), $d['fecha'], $d['hora'] ?? null, (int) ($d['minutos'] ?? 30));
            AvisosServicio::olvidar((int) auth()->id());

            return response()->json(['ok' => true] + $r);
        } catch (\Throwable $e) {
            return $this->falla($e, 'crear el evento en tu Google Calendar');
        }
    }

    // ───────────────────────── Avisos (campana de EcoGestion) ─────────────────────────

    /**
     * La campana: primero las solicitudes que le toca atender a la persona (mesa de TI, compras, trámites…,
     * según su rol), luego lo de su Gmail. Las solicitudes salen aunque no haya conectado Gmail.
     */
    public function avisos()
    {
        $solicitudes = AvisosSolicitudesServicio::para(auth()->user());
        try {
            $correo = AvisosServicio::de($this->asistente());
        } catch (\Throwable $e) {
            Log::warning('Mi asistente de correo · avisos', ['usuario' => auth()->id(), 'error' => $e->getMessage()]);
            $correo = ['conectado' => true, 'avisos' => [], 'error' => 'No se pudieron revisar tus avisos.'];
        }
        $correo['avisos'] = array_merge($solicitudes, $correo['avisos'] ?? []);

        return response()->json($correo);
    }

    public function chat(Request $request)
    {
        $d = $request->validate(['mensajes' => ['required', 'array', 'max:40'], 'contexto' => ['array']]);
        if (! GeminiServicio::configurado()) {
            return response()->json(['error' => 'La IA no está configurada (falta GEMINI_API_KEY).'], 503);
        }
        $a = $this->asistente();
        try {
            return response()->json(GeminiServicio::chat(
                ['nombre' => $a->CRAS_NOMBRE ?: auth()->user()->name, 'email' => $a->CRAS_EMAIL ?: auth()->user()->email],
                $d['mensajes'], $d['contexto'] ?? [], $a->CRAS_ENTRENAMIENTO ?: [], $a->CRAS_MEMORIA ?: []
            ));
        } catch (\Throwable $e) {
            Log::warning('Mi asistente de correo · chat', ['usuario' => auth()->id(), 'error' => $e->getMessage()]);

            return response()->json(['error' => GeminiServicio::explicar($e)], 502);
        }
    }

    public function redactar(Request $request)
    {
        $d = $request->validate(['hiloId' => ['required', 'string', 'max:100'], 'instruccion' => ['nullable', 'string', 'max:2000']]);
        if (! GeminiServicio::configurado()) {
            return response()->json(['error' => 'La IA no está configurada (falta GEMINI_API_KEY).'], 503);
        }
        $a = $this->asistente();
        try {
            $hilo = $this->gmail()->hilo($d['hiloId']);

            return response()->json(GeminiServicio::redactar(
                ['nombre' => $a->CRAS_NOMBRE ?: auth()->user()->name, 'email' => $a->CRAS_EMAIL],
                $hilo, (string) ($d['instruccion'] ?? ''), $a->CRAS_ENTRENAMIENTO ?: []
            ));
        } catch (GoogleException $e) {
            return $this->falla($e, 'leer la conversación');
        } catch (\Throwable $e) {
            Log::warning('Mi asistente de correo · redactar', ['usuario' => auth()->id(), 'error' => $e->getMessage()]);

            return response()->json(['error' => GeminiServicio::explicar($e)], 502);
        }
    }
}

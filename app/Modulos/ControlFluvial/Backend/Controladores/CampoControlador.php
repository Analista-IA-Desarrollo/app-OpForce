<?php

namespace App\Modulos\ControlFluvial\Backend\Controladores;

use App\Modulos\ControlFluvial\Backend\Modelos\Dispositivo;
use App\Modulos\ControlFluvial\Backend\Servicios\CampoDispositivosServicio;
use App\Modulos\ControlFluvial\Backend\Servicios\CampoPwaServicio;
use Illuminate\Routing\Controller;

/**
 * App de campo (PWA): cascarón, service worker, manifiesto, íconos y archivos; la entrada con la
 * sesión web y la lista de celulares autorizados (oficina). Nada se sirve desde public/: todo sale
 * de resources/ por rutas de Laravel (el Docker del usuario no monta public/).
 */
class CampoControlador extends Controller
{
    /** Cascarón: sin datos del usuario, igual para todos → el service worker lo guarda y abre sin red. */
    public function app()
    {
        return response()->view('control-fluvial::campo.app', CampoPwaServicio::datosVista())
            ->header('Cache-Control', 'no-cache');
    }

    public function sw()
    {
        return response(CampoPwaServicio::serviceWorker(), 200, [
            'Content-Type' => 'text/javascript; charset=utf-8',
            'Service-Worker-Allowed' => '/campo-fluvial/',
            'Cache-Control' => 'no-cache, no-store, must-revalidate',
        ]);
    }

    public function manifest()
    {
        return response()->json(CampoPwaServicio::manifiesto(), 200, [
            'Content-Type' => 'application/manifest+json; charset=utf-8',
            'Cache-Control' => 'public, max-age=3600',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public function icono(string $tam)
    {
        return response(CampoPwaServicio::icono($tam), 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => request()->has('v') ? 'public, max-age=31536000, immutable' : 'public, max-age=86400',
        ]);
    }

    public function recurso(string $archivo)
    {
        $def = CampoPwaServicio::RECURSOS[$archivo] ?? null;
        abort_unless($def && is_file(base_path($def[0])), 404);

        return response()->file(base_path($def[0]), [
            'Content-Type' => $def[1],
            'Cache-Control' => request()->has('v') ? 'public, max-age=31536000, immutable' : 'no-cache',
        ]);
    }

    /** Llega aquí ya con la sesión web (middleware auth → login → vuelve). La app sigue con el consentimiento. */
    public function entrar()
    {
        $puede = auth()->user()->can('cf-campo');

        return redirect()->to(route('cf.campo.inicio').'?entrar='.($puede ? 'si' : 'sin-permiso'));
    }

    /** Oficina: celulares autorizados (con quién, consentimiento, vence, última sincronización) y revocar. */
    public function dispositivos()
    {
        $lista = Dispositivo::query()->with('usuario:id,name,username')
            ->orderByRaw('"DISP_REVOCADO" is not null')->orderByDesc('DISP_ULTIMOSYNC')->orderByDesc('DISP_ID')
            ->limit(500)->get();

        return view('control-fluvial::campo.dispositivos', [
            'lista' => $lista,
            'horas' => CampoDispositivosServicio::horas(),
        ]);
    }

    public function revocar(int $id)
    {
        $disp = Dispositivo::query()->findOrFail($id);
        CampoDispositivosServicio::revocar($disp);
        flash_alert('Se retiró el acceso del celular. La próxima vez que tenga señal pedirá entrar de nuevo; lo que tenga pendiente no se pierde.', 'success');

        return redirect()->route('cf.campo.dispositivos');
    }
}

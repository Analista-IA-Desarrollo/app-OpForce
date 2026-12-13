<?php

namespace App\Modulos\Indega\Backend\Controladores\Piso;

use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Operacion\PersonalPisoServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Entrada del personal de piso con su cédula (como en la app original, sin contraseña).
 * Se inicia la sesión de OpForce con el usuario de la persona (rol indega-piso). A quien tenga
 * más permisos en OpForce no se le deja entrar solo con la cédula: debe usar su contraseña.
 */
class AccesoControlador extends Controller
{
    public function formulario()
    {
        if (Contexto::personal()) {
            return redirect()->route('indega.piso.inicio');
        }

        return view('indega::nativo.piso.entrar');
    }

    public function entrar(Request $request, PersonalPisoServicio $servicio)
    {
        $cedula = trim((string) $request->validate(['cedula' => ['required', 'string', 'min:3', 'max:20']])['cedula']);
        $clave = 'indega-cedula:'.$request->ip();
        // Auditoría 2026-12: además del límite por IP, uno por cédula y uno global por hora, para que
        // no se puedan barrer cédulas cambiando de IP (la entrada de piso no tiene contraseña).
        $porCedula = 'indega-cedula-c:'.sha1($cedula);
        $global = 'indega-cedula-global';
        if (RateLimiter::tooManyAttempts($clave, 8) || RateLimiter::tooManyAttempts($porCedula, 5) || RateLimiter::tooManyAttempts($global, 300)) {
            return back()->withErrors(['cedula' => 'Demasiados intentos. Espera un minuto e inténtalo de nuevo.'])->withInput();
        }
        RateLimiter::hit($clave, 60);
        RateLimiter::hit($porCedula, 900);
        RateLimiter::hit($global, 3600);

        $t = Tercero::where('TERC_IDENTIFICACION', $cedula)->first();
        $p = $t ? Personal::with('usuario')->where('TERC_ID', $t->TERC_ID)->where('PERS_ACTIVO', true)->first() : null;
        if (! $p) {
            return back()->withErrors(['cedula' => 'No se encontró a nadie del equipo con esa cédula. Verifica con tu administrador.'])->withInput();
        }
        $u = $p->usuario ?? $servicio->usuarioDePiso($t);
        if ($u && ! $p->USER_ID) {
            $p->update(['USER_ID' => $u->id]);
        }
        if (! $u) {
            return back()->withErrors(['cedula' => 'Tu usuario aún no está creado. Pide a tu administrador que te vuelva a registrar.'])->withInput();
        }
        if (! PersonalPisoServicio::soloPiso($u)) {
            return back()->withErrors(['cedula' => 'Tu usuario tiene más permisos en OpForce: entra con tu usuario y contraseña y luego abre la app de piso.'])->withInput();
        }
        RateLimiter::clear($clave);
        RateLimiter::clear($porCedula);
        Auth::login($u, true);
        $request->session()->regenerate();

        return redirect()->route('indega.piso.inicio');
    }

    /** Lleva a cada uno a la pantalla de su rol. */
    public function inicio()
    {
        $p = Contexto::personal();
        if (! $p) {
            return redirect()->route('indega.piso.entrar');
        }

        return match ($p->PERS_ROL ?: 'armador') {
            'supervisor' => redirect()->route('indega.piso.supervisor'),
            'patinador' => redirect()->route('indega.piso.patinador'),
            'contador', 'auditor', 'retornos', 'montacarga' => redirect()->route('indega.piso.puesto'),
            default => redirect()->route('indega.piso.armador'),
        };
    }

    public function salir(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('indega.piso.entrar');
    }
}

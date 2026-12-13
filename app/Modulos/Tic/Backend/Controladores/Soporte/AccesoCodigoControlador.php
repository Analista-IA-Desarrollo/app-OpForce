<?php

namespace App\Modulos\Tic\Backend\Controladores\Soporte;

use App\Modulos\Tic\Backend\Servicios\Soporte\AccesoCodigoServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * Plataforma TI · Entrada con código al correo (D4, §3.14) para solicitantes externos o livianos: pide el correo,
 * envía un código de 6 dígitos y, al verificarlo, inicia la sesión de OpForce y lleva a Mis solicitudes.
 */
class AccesoCodigoControlador extends Controller
{
    public function formulario(Request $request)
    {
        if (auth()->check()) {
            return redirect()->route('tic.pti.solicitudes');
        }

        return view('tic::soporte.acceso', ['habilitado' => (new AccesoCodigoServicio)->habilitado(), 'correo' => session('pti_correo', old('correo'))]);
    }

    public function pedir(Request $request)
    {
        $correo = mb_strtolower(trim((string) $request->input('correo')));
        try {
            $msg = (new AccesoCodigoServicio)->pedir($correo);
        } catch (ValidationException $e) {
            return redirect()->route('tic.pti.acceso')->withErrors($e->errors())->withInput($request->only('correo'));
        }

        return redirect()->route('tic.pti.acceso')->with(['pti_correo' => $correo, 'pti_enviado' => $msg]);
    }

    public function verificar(Request $request)
    {
        $correo = $request->input('correo');
        try {
            $u = (new AccesoCodigoServicio)->verificar($correo, $request->input('codigo'));
        } catch (ValidationException $e) {
            return redirect()->route('tic.pti.acceso')->withErrors($e->errors())->with(['pti_correo' => mb_strtolower(trim((string) $correo)), 'pti_enviado' => true]);
        }
        Auth::login($u);
        $request->session()->regenerate();
        $request->session()->put('pti_acceso_codigo', true);

        return redirect()->route('tic.pti.solicitudes');
    }
}

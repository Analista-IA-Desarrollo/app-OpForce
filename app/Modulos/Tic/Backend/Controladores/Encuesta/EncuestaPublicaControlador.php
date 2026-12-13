<?php

namespace App\Modulos\Tic\Backend\Controladores\Encuesta;

use App\Modulos\Tic\Backend\Servicios\Encuesta\EncuestaAdminServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Página pública de la encuesta (§4.10): sin sesión. El enlace personal (TIER_TOKEN aleatorio de 40 caracteres)
 * identifica a la persona; no vence: sirve mientras la ronda esté abierta y no se haya respondido.
 */
class EncuestaPublicaControlador extends Controller
{
    public function __construct(protected EncuestaAdminServicio $enc) {}

    public function show(string $token)
    {
        [$x, $r, $estado] = $this->enc->porToken($token);

        return response()->view('tic::encuesta.publica', [
            'estado' => $estado, 'token' => $token, 'nombre' => $x ? Str::ucfirst(mb_strtolower(Str::before(trim((string) $x->TIER_NOMBRE).' ', ' '))) : '',
            'sistemas' => $r ? EncuestaAdminServicio::sistemas($r) : [], 'cierra' => $r?->TIEN_CIERRA?->format('d/m/Y'), 'enviado' => false,
        ], $estado === 'invalida' ? 404 : 200)->header('X-Robots-Tag', 'noindex');
    }

    public function responder(Request $request, string $token)
    {
        try {
            $this->enc->responder($token, (array) $request->input('cal', []), (array) $request->input('com', []));
        } catch (ValidationException $e) {
            return back()->withInput()->withErrors($e->errors());
        }

        return response()->view('tic::encuesta.publica', ['estado' => 'gracias', 'token' => $token, 'nombre' => '', 'sistemas' => [], 'cierra' => null, 'enviado' => true]);
    }
}

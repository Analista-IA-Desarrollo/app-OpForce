<?php

namespace App\Modulos\Indega\Backend\Controladores\Porteria;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Servicios\Muelle\PorteriaServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Entrada de la cámara de portería (lectura de placas). La cámara —o el equipo de lectura en sitio— envía cada
 * lectura por internet a esta ruta con la clave de la bodega en el encabezado X-Indega-Clave (Configuración ›
 * Despacho y retornos › Cámara de portería). No usa sesión ni CSRF; sin la clave correcta responde 401.
 *
 * POST indega/porteria/{bodega}/evento  JSON: {placa, sentido: entrada|salida, fecha?, camara?, confianza?, foto? (URL)}
 */
class CamaraControlador extends Controller
{
    public function evento(Request $request, PorteriaServicio $porteria, int $bodega)
    {
        $b = Bodega::find($bodega);
        if (! $b || ! PorteriaServicio::claveValida($b, $request->header('X-Indega-Clave'))) {
            return response()->json(['ok' => false, 'message' => 'Clave de portería no válida.'], 401);
        }
        $d = $request->validate([
            'placa' => ['required', 'string', 'max:20'], 'sentido' => ['required', 'in:entrada,salida'], 'fecha' => ['nullable'],
            'camara' => ['nullable', 'string', 'max:60'], 'confianza' => ['nullable', 'numeric', 'min:0', 'max:100'], 'foto' => ['nullable', 'string', 'max:300'],
        ]);
        $ev = $porteria->recibir($b, $d);

        return response()->json(['ok' => true, 'id' => $ev->PORT_ID, 'estado' => $ev->PORT_ESTADO, 'motivo' => $ev->PORT_MOTIVO, 'cita' => $ev->CITA_ID]);
    }
}

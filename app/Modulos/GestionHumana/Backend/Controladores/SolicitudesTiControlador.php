<?php

namespace App\Modulos\GestionHumana\Backend\Controladores;

use App\Http\Controllers\Controller;
use App\Modulos\GestionHumana\Backend\Servicios\SolicitudesTi\SolicitudesTiServicio;
use Illuminate\Http\Request;

/**
 * Solicitudes de usuario a TI: lista de Gestión Humana y formularios de ingreso y retiro. Cada solicitud es un caso de la
 * mesa de ayuda de TI; el detalle, el seguimiento y la atención de TI son los del caso (tic.pti.casos.show).
 */
class SolicitudesTiControlador extends Controller
{
    protected function servicio(): SolicitudesTiServicio
    {
        return new SolicitudesTiServicio(auth()->user());
    }

    public function lista(Request $r)
    {
        $sv = $this->servicio();
        $f = $r->only(['estado', 'tipo', 'q']);

        return view('gestion-humana::solicitudes-ti.index', [
            'solicitudes' => $sv->listar($f),
            'conteos' => $sv->conteos(),
            'f' => $f + ['estado' => 'abiertos'],
        ]);
    }

    public function ingreso()
    {
        return view('gestion-humana::solicitudes-ti.ingreso', ['cargos' => $this->servicio()->cargosSugeridos()]);
    }

    public function guardarIngreso(Request $r)
    {
        $s = $this->servicio()->crearIngreso($r->all());

        flash_alert('Solicitud '.$s->codigo.' enviada a TI. Aquí puedes seguirla.', 'success');

        return redirect()->route('tic.pti.casos.show', $s->TISO_ID);
    }

    public function retiro()
    {
        return view('gestion-humana::solicitudes-ti.retiro', ['cargos' => $this->servicio()->cargosSugeridos()]);
    }

    public function guardarRetiro(Request $r)
    {
        $s = $this->servicio()->crearRetiro($r->all());

        flash_alert('Solicitud '.$s->codigo.' enviada a TI. Aquí puedes seguirla.', 'success');

        return redirect()->route('tic.pti.casos.show', $s->TISO_ID);
    }

    /** JSON: ?cedula= (exacta) o ?q= (nombre o cédula, mínimo 3 letras). */
    public function personas(Request $r)
    {
        $sv = $this->servicio();
        if ($r->filled('cedula')) {
            return response()->json(['persona' => $sv->personaPorCedula((string) $r->query('cedula'))]);
        }

        return response()->json(['personas' => $sv->buscarPersonas((string) $r->query('q', ''))]);
    }
}

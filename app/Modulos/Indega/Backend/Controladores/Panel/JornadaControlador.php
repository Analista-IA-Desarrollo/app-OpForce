<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Operacion\JornadasServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Iniciar / pausar / reanudar / finalizar la jornada de la bodega. */
class JornadaControlador extends Controller
{
    public function __construct(protected JornadasServicio $jornadas) {}

    public function iniciar(Request $request)
    {
        $d = $request->validate(['inicio' => ['nullable', 'date_format:H:i'], 'fin' => ['nullable', 'date_format:H:i']]);
        try {
            $this->jornadas->iniciar(Contexto::bodega(), $d['inicio'] ?? null ? ['inicio' => $d['inicio'], 'fin' => $d['fin'] ?? null] : null);
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json(['ok' => true, 'mensaje' => 'Jornada iniciada. Los armadores ya pueden tomar marbetes.']);
    }

    public function pausar()
    {
        $this->jornadas->pausar(Contexto::bodega());

        return response()->json(['ok' => true, 'mensaje' => 'Jornada pausada.']);
    }

    public function reanudar()
    {
        $this->jornadas->reanudar(Contexto::bodega());

        return response()->json(['ok' => true, 'mensaje' => 'Jornada reanudada.']);
    }

    /** Lo que quedaría pendiente si se cierra ahora (para confirmar). */
    public function resumen()
    {
        return response()->json($this->jornadas->resumenCierre(Contexto::bodega()));
    }

    public function finalizar()
    {
        $r = $this->jornadas->finalizar(Contexto::bodega());

        return response()->json(['ok' => true, 'resumen' => $r, 'mensaje' => "Jornada finalizada: {$r['completed']} marbetes terminados. Los del turno quedaron archivados para análisis."]);
    }
}

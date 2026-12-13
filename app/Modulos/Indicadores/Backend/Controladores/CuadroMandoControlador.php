<?php

namespace App\Modulos\Indicadores\Backend\Controladores;

use App\Modulos\Indicadores\Backend\Modelos\DecisionKpi;
use App\Modulos\Indicadores\Backend\Servicios\Metas\CatalogoKpi;
use App\Modulos\Indicadores\Backend\Servicios\Metas\ReglasMetas;
use App\Modulos\Indicadores\Backend\Servicios\Metas\ReporteProgramado;
use App\Modulos\Indicadores\Backend\Servicios\Metas\TableroMetasServicio;
use App\Modulos\Indicadores\Backend\Servicios\PeriodoServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Cuadro de mando de la empresa (indicadores/cuadro*). Mismo periodo que el Centro de Indicadores (?periodo=7d|30d|mes|90d|12m).
 *
 *   GET  indicadores/cuadro                      pantalla
 *   GET  indicadores/cuadro/datos                el tablero en JSON
 *   GET  indicadores/cuadro/excel                el Excel del periodo
 *   GET  indicadores/cuadro/reportes/{archivo}   un reporte programado ya generado
 *   POST indicadores/cuadro/decisiones           registra una decisión               (indicadores-metas)
 *   POST indicadores/cuadro/decisiones/{id}      la cierra: cumplida o descartada    (indicadores-metas)
 *   POST indicadores/cuadro/metas                guarda las metas de la empresa      (indicadores-metas)
 *
 * Ver pide app-dashboard o indicadores-ver (admin y owner siempre).
 */
class CuadroMandoControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function puedeVer(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasAnyRole(['admin', 'owner']) || $u->can('app-dashboard') || $u->can('indicadores-ver'));
    }

    protected function puedeEditar(): bool
    {
        $u = auth()->user();

        return $u && ($u->hasAnyRole(['admin', 'owner']) || $u->can('indicadores-metas'));
    }

    protected function servicio(): TableroMetasServicio
    {
        abort_unless($this->puedeVer(), 403, 'No tienes permiso para ver el Cuadro de mando.');

        return new TableroMetasServicio(auth()->user());
    }

    public function index(Request $r)
    {
        $svc = $this->servicio();
        $p = PeriodoServicio::make($r->query('periodo', '7d'));

        return view('indicadores::cuadro', [
            't' => $svc->tablero($p),
            'catalogo' => $svc->catalogo(),
            'periodo' => $p,
            'svc' => $svc,
            'puedeEditar' => $this->puedeEditar(),
            'reportes' => ReporteProgramado::lista(8),
            'perspectivas' => CatalogoKpi::PERSPECTIVAS,
            'niveles' => ReglasMetas::NIVELES,
            'page_heading' => false,
        ]);
    }

    public function datos(Request $r)
    {
        return response()->json($this->servicio()->tablero(PeriodoServicio::make($r->query('periodo', '7d'))));
    }

    public function excel(Request $r)
    {
        $p = PeriodoServicio::make($r->query('periodo', '7d'));
        $bytes = $this->servicio()->excel($p);

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="cuadro-de-mando-'.$p->id.'-'.now()->format('Y-m-d').'.xlsx"',
        ]);
    }

    public function reporte(string $archivo)
    {
        $this->servicio();
        $ruta = ReporteProgramado::ruta($archivo);
        abort_unless($ruta, 404);

        return response()->download($ruta, $archivo, ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function registrar(Request $r)
    {
        $svc = $this->servicio();
        abort_unless($this->puedeEditar(), 403);
        $d = $r->validate([
            'kpi' => 'required|string|max:40', 'nivel' => 'nullable|string|max:8', 'accion' => 'required|string|max:500',
            'responsable' => 'required|string|max:120', 'plazo' => 'nullable|date_format:Y-m-d', 'indicador' => 'nullable|string|max:150',
            'perspectiva' => 'nullable|string|max:15',
        ]);

        return $this->intentar(fn () => $svc->registrar($d, PeriodoServicio::make($r->input('periodo', '7d')), auth()->user()->name), 'Decisión registrada.', $r);
    }

    public function cerrar(Request $r, int $id)
    {
        $svc = $this->servicio();
        abort_unless($this->puedeEditar(), 403);
        $d = $r->validate(['estado' => 'required|in:cumplida,descartada', 'resultado' => 'nullable|string|max:500']);
        $dec = DecisionKpi::findOrFail($id);
        $vis = $svc->areasVisibles();
        abort_if($vis !== null && $dec->DEKP_AREA && ! in_array($dec->DEKP_AREA, $vis, true), 403);

        return $this->intentar(fn () => $svc->cerrar($dec, $d['estado'], $d['resultado'] ?? null, PeriodoServicio::make($r->input('periodo', '7d')), auth()->user()->name),
            $d['estado'] === 'cumplida' ? 'Decisión cumplida.' : 'Decisión descartada.', $r);
    }

    public function metas(Request $r)
    {
        $svc = $this->servicio();
        abort_unless($this->puedeEditar(), 403);
        $metas = $r->input('metas', []);

        return $this->intentar(fn () => $svc->guardarMetas(is_array($metas) ? $metas : []), 'Metas guardadas.', $r);
    }

    protected function intentar(callable $fn, string $ok, Request $r)
    {
        try {
            $fn();
        } catch (\DomainException $e) {
            if ($r->expectsJson()) {
                return response()->json(['ok' => false, 'mensaje' => $e->getMessage()], 422);
            }

            return back()->withInput()->with('cuadro_error', $e->getMessage());
        }

        return $r->expectsJson() ? response()->json(['ok' => true, 'mensaje' => $ok]) : back()->with('cuadro_ok', $ok);
    }
}

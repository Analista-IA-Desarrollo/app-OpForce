<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Controladores\Concerns\RespuestasOperacion;
use App\Modulos\Indega\Backend\Modelos\Decision;
use App\Modulos\Indega\Backend\Servicios\Analisis\AnalisisServicio;
use App\Modulos\Indega\Backend\Servicios\Analisis\DecisionesServicio;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Str;

/**
 * Tablero de decisiones (clientes/indega/n/analisis/decisiones*). Mismo periodo que Indicadores y Reportes:
 * periodo = turno|hoy|ayer|7d|30d|90d|rango (defecto 7d), desde / hasta = YYYY-MM-DD con rango.
 *
 * GET  analisis/decisiones                → {periodo, comparadoCon, generado, ejesNombres, indice, ejes[], kpis[], decisiones[], bitacora[], abiertas, analisis}
 * GET  analisis/decisiones/excel          → libro .xlsx (Resumen, Indicadores, Decisiones sugeridas, Bitácora, Armadores, Familias, serie, Novedades, Metodología)
 * POST analisis/decisiones                → registra {kpi, nivel, accion, responsable, plazo?}   (indega-operar)
 * POST analisis/decisiones/{id}/cerrar    → {estado: cumplida|descartada, resultado?}            (indega-operar)
 * POST analisis/decisiones/metas          → {metas: {kpi: {verde, amarillo}}} (vacías = de mercado) (indega-operar)
 */
class DecisionesControlador extends Controller
{
    use RespuestasOperacion;

    public function __construct(protected AnalisisServicio $analisis, protected DecisionesServicio $decisiones) {}

    private function periodo(Request $r): array
    {
        return $this->analisis->periodo((string) $r->input('periodo', '7d'), $r->input('desde'), $r->input('hasta'), Contexto::bodega());
    }

    public function tablero(Request $r)
    {
        return response()->json($this->decisiones->tablero(Contexto::bodega(), $this->periodo($r)));
    }

    public function excel(Request $r)
    {
        $b = Contexto::bodega();
        $bytes = $this->decisiones->excel($b, $this->periodo($r));
        $nombre = 'decisiones-'.Str::slug($b->BODE_NOMBRE).'-'.now()->format('Y-m-d').'.xlsx';

        return response($bytes, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$nombre.'"',
            'Cache-Control' => 'no-store',
        ]);
    }

    public function registrar(Request $r)
    {
        $d = $r->validate([
            'kpi' => ['required', 'string', 'max:30'], 'nivel' => ['nullable', 'in:turno,dia,semana'], 'eje' => ['nullable', 'string', 'max:15'],
            'indicador' => ['nullable', 'string', 'max:120'], 'accion' => ['required', 'string', 'max:500'], 'responsable' => ['required', 'string', 'max:120'],
            'plazo' => ['nullable', 'date_format:Y-m-d'],
        ]);

        return $this->intentar(fn () => ['id' => $this->decisiones->registrar(Contexto::bodega(), $d, $this->periodo($r))->DECI_ID], 'Decisión registrada.');
    }

    /** Metas de la bodega: {metas: {kpi: {verde, amarillo}}}; las que lleguen vacías vuelven a la de mercado. */
    public function metas(Request $r)
    {
        $d = $r->validate(['metas' => ['present', 'array']]);

        return $this->intentar(function () use ($d) {
            $cat = $this->decisiones->guardarMetas(Contexto::bodega(), $d['metas']);

            return ['ajustadas' => count(array_filter($cat, fn ($k) => $k['ajustada']))];
        }, fn ($x) => $x['ajustadas'] ? "Metas guardadas: {$x['ajustadas']} propias de la bodega." : 'Metas guardadas: todas las de mercado.');
    }

    public function cerrar(Request $r, int $id)
    {
        $d = $r->validate(['estado' => ['required', 'in:cumplida,descartada'], 'resultado' => ['nullable', 'string', 'max:500']]);
        $dec = Decision::findOrFail($id);
        $this->deEstaBodega($dec);

        return $this->intentar(fn () => ['id' => $this->decisiones->cerrar(Contexto::bodega(), $dec, $d['estado'], $d['resultado'] ?? null, $this->periodo($r))->DECI_ID],
            $d['estado'] === 'cumplida' ? 'Decisión cumplida.' : 'Decisión descartada.');
    }
}

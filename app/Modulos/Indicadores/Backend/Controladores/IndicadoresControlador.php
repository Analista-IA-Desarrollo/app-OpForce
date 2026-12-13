<?php

namespace App\Modulos\Indicadores\Backend\Controladores;

use App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio;
use App\Modulos\Indicadores\Backend\Servicios\Metas\TableroMetasServicio;
use App\Nucleo\Backend\Servicios\Navegacion\AreaMenuServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Centro de Indicadores: cómo le va a toda la empresa, en una pantalla y
 * en modo presentación (diapositivas para comités y reuniones).
 */
class IndicadoresControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function data(Request $request): array
    {
        // Auditoría 2026-12: el filtro por permisos lo hace AreaMenuServicio::build(): solo trae las áreas en las que
        // el usuario tiene alguna opción del menú permitida (admin/owner todas). Aquí solo se recorren esas áreas.
        $ui = AreaMenuServicio::build();
        $metrics = new AreaMetricsServicio($request->query('periodo'));
        $order = ['crit' => 0, 'warn' => 1, 'info' => 2, 'ok' => 3];

        $areas = [];
        foreach ($ui['domains'] as $d) {
            foreach ($d['areas'] as $a) {
                if ($a['soon'] || ! AreaMetricsServicio::supports($a['key'])) {
                    continue;
                }
                $m = $metrics->for($a['key']);
                // Sin movimiento en el periodo: no se presenta (evita semáforos en cero)
                if (empty($m['kpis']) || collect($m['kpis'])->sum(fn ($k) => abs($k['value'])) == 0) {
                    continue;
                }
                if ($m['trend'] && collect($m['trend']['series'])->flatMap(fn ($s) => $s['data'])->sum() == 0) {
                    $m['trend'] = null;
                }
                // Un indicador con meta pero sin datos (valor 0 y sin periodo anterior) no se califica
                foreach ($m['kpis'] as &$k) {
                    if ($k['status'] && $k['value'] == 0 && ! $k['prev']) {
                        $k['status'] = null;
                    }
                }
                unset($k);
                $conMeta = collect($m['kpis'])->whereNotNull('status');
                $score = $conMeta->isEmpty() ? null : round($conMeta->sum(fn ($k) => ['ok' => 100, 'warn' => 60, 'crit' => 20][$k['status']]) / $conMeta->count());
                $worst = collect($m['alerts'])->sortBy(fn ($x) => $order[$x['level']] ?? 9)->first();
                $areas[] = $a + ['domainName' => $d['name'], 'm' => $m, 'score' => $score, 'level' => $worst['level'] ?? 'ok'];
            }
        }

        $hallazgos = collect($areas)->flatMap(fn ($a) => collect($a['m']['alerts'])->map(fn ($x) => $x + ['area' => $a['name'], 'color' => $a['color'], 'icon' => $a['icon']]))
            ->sortBy(fn ($x) => $order[$x['level']] ?? 9)->values();

        $scored = collect($areas)->whereNotNull('score');
        $indice = $scored->isEmpty() ? null : round($scored->avg('score'));

        // Cuadro de mando: indicadores transversales contra su meta (con su propio permiso; si falla, el Centro sigue).
        $cuadro = null;
        $u = auth()->user();
        if ($u && ($u->hasAnyRole(['admin', 'owner']) || $u->can('app-dashboard') || $u->can('indicadores-ver'))) {
            try {
                $cuadro = (new TableroMetasServicio($u))->tablero($metrics->periodo(), false);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return [
            'ui' => $ui,
            'areas' => $areas,
            'hallazgos' => $hallazgos,
            'indice' => $indice,
            'periodo' => $metrics->periodo(),
            'resumen' => $this->resumen($areas, $hallazgos, $indice),
            'cuadro' => $cuadro,
        ];
    }

    /** Resumen ejecutivo en frases cortas. */
    protected function resumen(array $areas, $hallazgos, $indice): array
    {
        $out = [];
        if ($indice !== null) {
            $out[] = "El índice de cumplimiento de metas es $indice/100".($indice >= 80 ? ', la operación va bien encaminada.' : ($indice >= 60 ? ', con puntos por mejorar.' : ', hay metas importantes por recuperar.'));
        }
        $crit = $hallazgos->where('level', 'crit');
        if ($crit->isNotEmpty()) {
            $out[] = $crit->count().' '.($crit->count() === 1 ? 'hallazgo crítico requiere' : 'hallazgos críticos requieren').' acción: '.$crit->take(2)->map(fn ($h) => mb_strtolower($h['title']).' ('.$h['area'].')')->implode('; ').'.';
        }
        $mejor = collect($areas)->flatMap(fn ($a) => collect($a['m']['kpis'])->filter(fn ($k) => $k['delta'] !== null && $k['good'] && abs($k['delta']) >= 5)->map(fn ($k) => $k + ['area' => $a['name']]))
            ->sortByDesc(fn ($k) => ($k['good'] === 'up' ? 1 : -1) * $k['delta'])->first();
        if ($mejor) {
            $out[] = 'Lo que más mejoró: '.mb_strtolower($mejor['label']).' en '.$mejor['area'].' ('.($mejor['delta'] > 0 ? '+' : '').number_format($mejor['delta'], 1, ',', '.').'%).';
        }
        $ok = $hallazgos->where('level', 'ok');
        if ($ok->isNotEmpty()) {
            $out[] = 'A favor: '.$ok->take(2)->map(fn ($h) => mb_strtolower($h['title']).' en '.$h['area'])->implode(' y ').'.';
        }

        return $out;
    }

    public function index(Request $request)
    {
        return view('indicadores::index', $this->data($request) + ['page_heading' => false]);
    }

    public function presentar(Request $request)
    {
        return view('indicadores::presentar', $this->data($request));
    }
}

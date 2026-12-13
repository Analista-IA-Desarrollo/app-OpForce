<?php

namespace App\Integraciones\Indega;

use App\Modulos\Indega\Backend\Servicios\ResumenServicio;
use App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Cliente de la plataforma Indega (armado de pedidos y marbetes de INDEGA · FEMSA).
 *
 * Consulta servidor a servidor GET {INDEGA_URL}/api/indicadores/resumen con un
 * token compartido (INDEGA_API_TOKEN = INDICADORES_API_TOKEN en Indega) y
 * guarda la respuesta 2 minutos en caché. Si no está configurado o falla,
 * devuelve null y el portal muestra cómo conectarlo.
 */
class IndegaClient
{
    public function __construct(protected array $cfg) {}

    public static function make(string $cliente = 'indega'): ?self
    {
        $cfg = config("clientes.$cliente.app");

        return $cfg ? new self($cfg) : null;
    }

    public function configurado(): bool
    {
        return $this->local() || (! empty($this->cfg['url']) && ! empty($this->cfg['api_token']) && ! empty($this->cfg['company_id']));
    }

    /** Indega ya corre dentro de EcoGestion: el resumen se calcula aquí, leyendo PostgreSQL (IDG_*). */
    public function local(): bool
    {
        try {
            return ! empty($this->cfg['company_id']) && ResumenServicio::disponible($this->cfg['company_id']);
        } catch (\Throwable) {
            return false;
        }
    }

    public function url(string $path = ''): ?string
    {
        return empty($this->cfg['url']) ? null : rtrim($this->cfg['url'], '/').$path;
    }

    public function embebible(): bool
    {
        return ! empty($this->cfg['embed']) && ! empty($this->cfg['url']);
    }

    /** Mapea el periodo de EcoGestion al de Indega. */
    protected function periodo(string $p): string
    {
        return ['7d' => '7d', '30d' => '30d', 'mes' => '30d', '90d' => '90d', '12m' => '90d', 'hoy' => 'hoy'][$p] ?? '7d';
    }

    public function resumen(string $periodo = '7d'): ?array
    {
        if (! $this->configurado()) {
            return null;
        }
        $p = $this->periodo($periodo);

        return Cache::remember("eco.indega.resumen.$p", 120, function () use ($p) {
            if ($this->local()) {
                try {
                    return ResumenServicio::calcular($this->cfg['company_id'], $p);
                } catch (\Throwable $e) {
                    Log::warning('EcoGestion: no se pudo calcular el resumen de Indega: '.$e->getMessage());

                    return ['error' => true];
                }
            }
            try {
                $r = Http::timeout(8)->acceptJson()
                    ->withToken($this->cfg['api_token'])
                    ->get($this->url('/api/indicadores/resumen'), ['companyId' => $this->cfg['company_id'], 'periodo' => $p]);
                if ($r->successful()) {
                    return $r->json();
                }
                Log::warning('EcoGestion: Indega respondió '.$r->status().' al pedir indicadores: '.$r->json('error'));
            } catch (\Throwable $e) {
                Log::warning('EcoGestion: no se pudo consultar Indega: '.$e->getMessage());
            }

            return ['error' => true];
        });
    }

    /** Convierte la respuesta de Indega en tarjetas de indicador de EcoGestion. */
    public static function kpis(array $r): array
    {
        $k = $r['kpis'] ?? [];
        $a = $r['anterior'] ?? [];
        $metas = $r['metas'] ?? [];
        $mk = function ($key, $label, $format, $good, $icon, $meta = null, $hint = null, $unit = null) use ($k, $a) {
            $v = (float) ($k[$key] ?? 0);
            $p = array_key_exists($key, $a) && $a[$key] !== null ? (float) $a[$key] : null;
            $delta = ($p !== null && $p != 0) ? ($v - $p) / abs($p) * 100 : null;
            $status = null;
            if ($meta !== null && $good) {
                $status = $good === 'up' ? ($v >= $meta ? 'ok' : ($v >= $meta * .8 ? 'warn' : 'crit')) : ($v <= $meta ? 'ok' : ($v <= $meta * 1.25 ? 'warn' : 'crit'));
            }

            return ['key' => $key, 'label' => $label, 'value' => $v, 'prev' => $p, 'delta' => $delta, 'format' => $format, 'good' => $good, 'spark' => [],
                'icon' => $icon, 'hint' => $hint, 'meta' => $meta, 'status' => $status, 'unit' => $unit, 'live' => false,
                'display' => AreaMetricsServicio::format($v, $format, $unit)];
        };

        $spark = fn ($campo) => array_map(fn ($s) => (float) ($s[$campo] ?? 0), $r['serie'] ?? []);
        $out = [
            $mk('terminados', 'Marbetes armados', 'int', 'up', 'fas fa-boxes-packing'),
            $mk('cumplimiento', 'Cumplimiento', 'pct', 'up', 'fas fa-bullseye', 95, 'Armados ÷ cargados en el periodo'),
            $mk('undHora', 'Unidades por hora', 'dec', 'up', 'fas fa-gauge-high', $metas['undHora'] ?? null, 'Ritmo del equipo', 'und/h'),
            $mk('minProm', 'Minutos por marbete', 'dec', 'down', 'fas fa-stopwatch', $metas['minPorMarbete'] ?? null, null, 'min'),
            $mk('tasaIncidencia', 'Incidencias', 'pct', 'down', 'fas fa-triangle-exclamation', 2, '% de productos con novedad'),
            $mk('armadoresActivos', 'Armadores activos', 'int', null, 'fas fa-people-carry-box'),
        ];
        $out[0]['spark'] = $spark('terminados');
        $out[2]['spark'] = $spark('undHora');

        return $out;
    }
}

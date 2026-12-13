<?php

namespace App\Modulos\Portal\Backend\Controladores;

use App\Integraciones\Indega\IndegaClient;
use App\Modulos\Indicadores\Backend\Servicios\AreaMetricsServicio;
use App\Modulos\Portal\Backend\Servicios\PortalesServicio;
use App\Nucleo\Backend\Servicios\Navegacion\AreaMenuServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Portales de clientes: todo lo de un cliente (su operación en EcoGestion,
 * sus aplicaciones y sus indicadores) en un solo lugar. Ver config/clientes.php
 */
class ClientesControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    protected function cliente(string $cliente): array
    {
        $cfg = PortalesServicio::get($cliente);
        abort_unless($cfg, 404);
        $ui = AreaMenuServicio::build();
        $area = collect($ui['areas'])->firstWhere('key', $cliente);
        abort_unless($area, 403, 'No tienes acceso a este portal.');

        return [$cfg, $ui, $area];
    }

    public function show(Request $request, string $cliente)
    {
        [$cfg, $ui, $area] = $this->cliente($cliente);
        $metrics = new AreaMetricsServicio($request->query('periodo'));

        // Áreas de la operación del cliente que este usuario puede ver
        $areas = collect($cfg['areas'] ?? [])
            ->map(fn ($k) => collect($ui['areas'])->firstWhere('key', $k))
            ->filter()
            ->map(fn ($a) => $a + ['m' => $metrics->for($a['key'])])
            ->values();

        $indega = null;
        $app = null;
        if (! empty($cfg['app'])) {
            $app = IndegaClient::make($cliente);
            $r = $app?->resumen($metrics->periodo()->id);
            if ($r && empty($r['error'])) {
                $indega = $r + ['kpis_eco' => IndegaClient::kpis($r)];
            } elseif ($r) {
                $indega = ['error' => true];
            }
        }

        return view('portal::show', [
            'page_heading' => false,
            'key' => $cliente,
            'cfg' => $cfg,
            'ui' => $ui,
            'area' => $area,
            'areas' => $areas,
            'indega' => $indega,
            'app' => $app,
            'periodo' => $metrics->periodo(),
        ]);
    }

    /** Aplicación del cliente dentro de EcoGestion (iframe), cuando está permitido. */
    public function app(string $cliente, string $app)
    {
        [$cfg, $ui, $area] = $this->cliente($cliente);
        $client = IndegaClient::make($cliente);
        $def = collect($cfg['apps'] ?? [])->firstWhere('key', $app);
        abort_unless($def && $client && $client->url(), 404);
        if (! $client->embebible()) {
            return redirect()->away($client->url($def['path']));
        }

        return view('portal::app', [
            'page_heading' => false, 'key' => $cliente, 'cfg' => $cfg, 'area' => $area, 'def' => $def, 'src' => $client->url($def['path']),
        ]);
    }
}

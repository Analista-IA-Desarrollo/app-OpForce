<?php

namespace App\Modulos\Portal\Backend\Controladores;

use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;
use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use App\Modulos\Facturacion\Backend\Modelos\Tarifa;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaExcelServicio;
use App\Modulos\Facturacion\Backend\Servicios\PrefacturaPdfServicio;
use App\Modulos\Portal\Backend\Servicios\PortalesServicio;
use App\Modulos\Portal\Backend\Servicios\PortalModulosServicio;
use App\Nucleo\Backend\Modelos\Cliente;
use App\Nucleo\Backend\Modelos\ClientePortal;
use App\Nucleo\Backend\Servicios\Navegacion\AreaMenuServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Módulos que el administrador agrega al portal de un cliente (prefacturas, facturas,
 * contratos, tarifas…). Todo se filtra por los CLIE_ID configurados para ese portal.
 */
class PortalModulosControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    /** El portal existe y el usuario puede verlo. */
    protected function portal(string $cliente): array
    {
        $cfg = PortalesServicio::get($cliente);
        abort_unless($cfg, 404);
        $area = collect(AreaMenuServicio::build()['areas'])->firstWhere('key', $cliente);
        abort_unless($area, 403, 'No tienes acceso a este portal.');

        return [$cfg, $area, PortalModulosServicio::ajustes($cliente)];
    }

    protected static function esAdmin(): bool
    {
        $u = auth()->user();

        return $u && method_exists($u, 'hasAnyRole') && $u->hasAnyRole(['admin', 'owner']);
    }

    /** Personal interno (Facturación): ve también las prefacturas que aún no se envían al cliente. */
    protected static function esInterno(): bool
    {
        if (static::esAdmin()) {
            return true;
        }
        try {
            return (bool) auth()->user()?->can('prefactura-index');
        } catch (\Throwable $e) {
            return false;
        }
    }

    public function show(Request $request, string $cliente, string $modulo)
    {
        [$cfg, $area, $ajustes] = $this->portal($cliente);
        $activos = PortalModulosServicio::activos($cliente);

        if (! isset($activos[$modulo])) {
            if (static::esAdmin() && isset(PortalModulosServicio::catalogo()[$modulo])) {
                flash_alert('El módulo «'.PortalModulosServicio::catalogo()[$modulo]['label'].'» no está activo en este portal. Actívalo aquí.', 'warning');

                return redirect()->route('eco.clientes.configurar', $cliente);
            }
            abort(404);
        }

        $ids = $ajustes['clientes'];
        $datos = $ids ? $this->datos($modulo, $ids, $request) : [];

        return view('portal::modulo', [
            'page_heading' => false,
            'key' => $cliente,
            'cfg' => $cfg,
            'area' => $area,
            'modulo' => $activos[$modulo],
            'activos' => $activos,
            'sinCliente' => ! $ids,
            'esAdmin' => static::esAdmin(),
            'esInterno' => static::esInterno(),
            'clientes' => $ids ? Cliente::whereIn('CLIE_ID', $ids)->pluck('CLIE_RAZONSOCIAL')->all() : [],
        ] + $datos);
    }

    /** Datos de cada módulo, siempre filtrados por los clientes del portal. */
    protected function datos(string $modulo, array $ids, Request $request): array
    {
        switch ($modulo) {
            case 'prefacturas':
            case 'facturas':
                $base = Prefactura::with(['lote', 'contrato', 'cliente'])
                    ->whereIn('CLIE_ID', $ids)
                    ->when(! static::esInterno(), fn ($q) => $q->whereNotNull('PRFA_FECHAPREFACTURADO'))
                    ->when($modulo === 'facturas', fn ($q) => $q->whereNotNull('PRFA_CODIGO_DIAN')->where('PRFA_CODIGO_DIAN', '<>', ''));
                $todas = (clone $base)->orderByDesc('PRFA_ID')->get();

                $estado = $request->query('estado');
                $lista = $estado ? $todas->filter(fn ($p) => mb_strtolower($p->status[1]) === $estado)->values() : $todas;

                $sum = fn ($c) => (float) $c->sum('PRFA_SUMVALORVENTA');
                $fin = $todas->filter(fn ($p) => $p->status[1] === 'Finalizado');
                $pend = $todas->filter(fn ($p) => $p->status[1] === 'Pendiente');
                $ultima = $todas->sortByDesc(fn ($p) => optional($p->lote)->PFLO_FECHAHASTA)->first();

                return [
                    'lista' => $lista,
                    'estado' => $estado,
                    'conteo' => $todas->countBy(fn ($p) => mb_strtolower($p->status[1])),
                    'kpis' => [
                        static::kpi($modulo === 'facturas' ? 'Valor facturado' : 'Valor prefacturado', 'fas fa-sack-dollar', $sum($todas), 'money', numero($todas->count(), 0).' documento(s)'),
                        static::kpi('Aprobado por el cliente', 'fas fa-circle-check', $sum($fin), 'money', numero($fin->count(), 0).' aprobada(s)'),
                        static::kpi('Pendiente de aprobación', 'fas fa-hourglass-half', $sum($pend), 'money', numero($pend->count(), 0).' por revisar'),
                        static::kpi('Último periodo', 'fas fa-calendar-check', $ultima ? (float) $ultima->PRFA_SUMVALORVENTA : 0, 'money',
                            $ultima && $ultima->lote ? $ultima->lote->PFLO_FECHADESDE->format('d/m').' – '.$ultima->lote->PFLO_FECHAHASTA->format('d/m/Y') : 'Sin periodos'),
                    ],
                ];

            case 'contratos':
                $lista = ClienteContrato::with('cliente')->whereIn('CLIE_ID', $ids)
                    ->orderByDesc('CLCO_FECHAINICIO')->get();
                $hoy = now()->startOfDay();
                $vigentes = $lista->filter(fn ($c) => (! $c->CLCO_FECHAINICIO || $hoy->gte($c->CLCO_FECHAINICIO)) && (! $c->CLCO_FECHAFIN || $hoy->lte($c->CLCO_FECHAFIN)));

                return [
                    'lista' => $lista,
                    'hoy' => $hoy,
                    'kpis' => [
                        static::kpi('Contratos', 'fas fa-file-contract', $lista->count(), 'int', 'registrados'),
                        static::kpi('Vigentes hoy', 'fas fa-circle-check', $vigentes->count(), 'int', 'dentro de su periodo'),
                        static::kpi('Por vencer', 'fas fa-triangle-exclamation', $vigentes->filter(fn ($c) => $c->CLCO_FECHAFIN && $hoy->diffInDays($c->CLCO_FECHAFIN, false) <= 60)->count(), 'int', 'en los próximos 60 días'),
                    ],
                ];

            case 'tarifas':
                $lista = Tarifa::with(['servicio', 'zona', 'unidadmedida', 'clientecontrato', 'recurso', 'cargo'])
                    ->whereIn('CLIE_ID', $ids)->get()
                    ->sortBy(fn ($t) => [optional($t->servicio)->SERV_DESCRIPCION, optional($t->zona)->ZONA_DESCRIPCION])->values();

                return [
                    'lista' => $lista,
                    'kpis' => [
                        static::kpi('Tarifas', 'fas fa-tags', $lista->count(), 'int', 'pactadas'),
                        static::kpi('Servicios', 'fas fa-briefcase', $lista->pluck('SERV_ID')->filter()->unique()->count(), 'int', 'con tarifa'),
                        static::kpi('Zonas', 'fas fa-map-location-dot', $lista->pluck('ZONA_ID')->filter()->unique()->count(), 'int', 'con tarifa'),
                    ],
                ];
        }

        return [];
    }

    protected static function kpi(string $label, string $icon, $value, string $format, ?string $hint = null): array
    {
        return [
            'label' => $label, 'icon' => $icon, 'value' => $value, 'format' => $format, 'unit' => null,
            'display' => $format === 'money' ? '$ '.numero($value, 0) : numero($value, 0),
            'hint' => $hint, 'status' => null, 'delta' => null, 'good' => null, 'meta' => null, 'spark' => [],
        ];
    }

    /** PDF o Excel de una prefactura del cliente. */
    public function documento(string $cliente, int $id, string $tipo)
    {
        [, , $ajustes] = $this->portal($cliente);
        $activos = PortalModulosServicio::activos($cliente);
        abort_unless(isset($activos['prefacturas']) || isset($activos['facturas']), 404);

        $prefact = Prefactura::with(['lote', 'cliente', 'contrato'])->findOrFail($id);
        abort_unless(in_array((int) $prefact->CLIE_ID, $ajustes['clientes'], true), 404);
        abort_unless(static::esInterno() || $prefact->PRFA_FECHAPREFACTURADO, 404);

        if ($tipo === 'excel') {
            return response()->download((new PrefacturaExcelServicio)->buildDetailExcel($prefact))->deleteFileAfterSend();
        }

        abort_unless($prefact->PRFA_CODIGO, 404, 'La prefactura aún no tiene código.');
        $ruta = (new PrefacturaPdfServicio)->buildSummaryPdf($prefact);

        return response()->file($ruta, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="'.basename($ruta).'"',
        ])->deleteFileAfterSend();
    }

    /** La configuración vive en Sistema → Seguridad y configuración → Portales de clientes. */
    public function configurar(string $cliente)
    {
        abort_unless(static::esAdmin(), 403, 'Solo el administrador configura los portales.');
        $p = ClientePortal::where('CLPO_CLAVE', $cliente)->first();

        return $p ? redirect()->route('app.portales.edit', $p->CLPO_ID) : redirect()->route('app.portales.index');
    }
}

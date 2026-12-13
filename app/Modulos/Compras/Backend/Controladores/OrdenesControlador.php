<?php

namespace App\Modulos\Compras\Backend\Controladores;

use App\Modulos\Compras\Backend\Modelos\Item;
use App\Modulos\Compras\Backend\Modelos\Orden;
use App\Modulos\Compras\Backend\Modelos\Precio;
use App\Modulos\Compras\Backend\Servicios\ComprasServicio;
use App\Nucleo\Backend\Modelos\Proveedor;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Compras · Órdenes de compra por proveedor y seguimiento ítem por ítem.
 */
class OrdenesControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        ComprasServicio::autorizar('gestionar');
        $empl = ComprasServicio::empresa();
        $items = ComprasServicio::sinOrden($empl);

        // Agrupa por el proveedor más barato del catálogo ("Sin proveedor" al final)
        $grupos = $items->groupBy(fn ($i) => $i->mejor_proveedor ?: '~')
            ->map(fn ($is, $prov) => ['proveedor' => $prov === '~' ? null : $prov, 'items' => $is, 'valor' => $is->sum(fn ($i) => $i->SITE_CANTIDAD * ($i->mejor_precio ?: $i->precioEstimado())), 'ahorro' => $is->sum('ahorro')])
            ->sortBy(fn ($g) => [$g['proveedor'] ? 0 : 1, -$g['items']->count()])->values();

        $ordenes = Orden::query()->where('EMPL_ID', $empl)->withCount(['items', 'items as cerrados_count' => fn ($q) => $q->where('SITE_ESTADOPEDIDO', 'completado')])
            ->orderByRaw("CASE WHEN \"OCOM_ESTADO\" = 'en_proceso' THEN 0 ELSE 1 END")->orderByDesc('OCOM_NUMERO')->limit(300)->get();

        $catalogo = Precio::query()->select('CPRE_PROVEEDOR')->distinct()->orderBy('CPRE_PROVEEDOR')->pluck('CPRE_PROVEEDOR');

        return view('compras::ordenes.index', [
            'empresas' => ComprasServicio::empresas(), 'empl' => $empl,
            'grupos' => $grupos, 'ordenes' => $ordenes, 'tab' => $request->query('tab', $grupos->isNotEmpty() ? 'pedir' : 'ordenes'),
            'proveedores' => Proveedor::query()->orderBy('PROV_RAZONSOCIAL')->limit(800)->get(['PROV_ID', 'PROV_RAZONSOCIAL', 'PROV_NOMBRECOMERCIAL', 'PROV_NIT']),
            'catalogo' => $catalogo, 'ahorroPotencial' => $items->sum('ahorro'),
            'precios' => $items->mapWithKeys(fn ($i) => [$i->SITE_ID => $i->catalogo]),
        ]);
    }

    /** Crea órdenes desde la lista de ítems o desde el cuadro comparativo. */
    public function store(Request $request)
    {
        ComprasServicio::autorizar('gestionar');
        $data = $request->validate([
            'grupos' => ['required', 'array', 'min:1'],
            'grupos.*.proveedor' => ['required', 'string', 'max:200'],
            'grupos.*.nit' => ['nullable', 'string', 'max:30'],
            'grupos.*.prov_id' => ['nullable', 'integer'],
            'grupos.*.lineas' => ['required', 'array', 'min:1'],
            'grupos.*.lineas.*.item' => ['required', 'integer'],
            'grupos.*.lineas.*.cantidad' => ['required', 'numeric', 'min:0'],
            'grupos.*.lineas.*.precio' => ['nullable', 'numeric', 'min:0'],
            'grupos.*.lineas.*.cuenta' => ['nullable', 'string', 'max:30', 'regex:/^[0-9]+$/'],
            'grupos.*.lineas.*.cuenta_nombre' => ['nullable', 'string', 'max:150'],
            'observaciones' => ['nullable', 'string', 'max:2000'],
        ]);
        $ordenes = ComprasServicio::crearOrdenes($data['grupos'], $data['observaciones'] ?? null, ComprasServicio::empresa());
        $msg = $ordenes->count() === 1 ? 'Orden '.$ordenes->first()->codigo.' creada.' : $ordenes->count().' órdenes creadas: '.$ordenes->pluck('codigo')->implode(', ').'.';
        if ($request->wantsJson()) {
            return response()->json(['ok' => true, 'mensaje' => $msg, 'url' => $ordenes->count() === 1 ? route('compras.ordenes.show', $ordenes->first()->OCOM_ID) : route('compras.ordenes.index', ['tab' => 'ordenes'])]);
        }
        flash_alert($msg, 'success');

        return $ordenes->count() === 1 ? redirect()->route('compras.ordenes.show', $ordenes->first()->OCOM_ID) : redirect()->route('compras.ordenes.index', ['tab' => 'ordenes']);
    }

    public function show(Orden $orden)
    {
        ComprasServicio::autorizar('gestionar');
        $orden->load(['items.solicitud', 'items.producto', 'envioSap']);

        return view('compras::ordenes.show', ['o' => $orden, 'notas' => ComprasServicio::NOTAS_RAPIDAS]);
    }

    public function solicitado(Request $request, Item $item)
    {
        ComprasServicio::autorizar('gestionar');
        ComprasServicio::toggleSolicitado($item);

        return $request->wantsJson() ? response()->json(['ok' => true, 'estado' => $item->SITE_ESTADOPEDIDO, 'fecha' => $item->SITE_FECHASOLICITADO?->format('d/m H:i')]) : back();
    }

    public function completar(Request $request, Item $item)
    {
        ComprasServicio::autorizar('gestionar');
        $req = $request->validate([
            'factura' => ['nullable', 'file', 'max:8192', 'mimes:pdf,png,jpg,jpeg,webp'],
            'nota' => ['nullable', 'string', 'max:490'],
            'numero' => ['nullable', 'string', 'max:60'],
            'valor' => ['nullable', 'numeric', 'min:0'],
        ]);
        $factura = null;
        if ($request->hasFile('factura')) {
            $f = $request->file('factura');
            $factura = ['ruta' => $f->store('compras/facturas/'.$item->OCOM_ID, config('filesystems.archivos')), 'nombre' => $f->getClientOriginalName()];
        } elseif (mb_strlen(trim((string) ($req['nota'] ?? ''))) < 5) {
            return back()->withErrors(['nota' => 'Adjunta la factura o escribe una nota de al menos 5 caracteres.']);
        }
        ComprasServicio::completarItem($item, $factura, $req['nota'] ?? null, $req['numero'] ?? null, isset($req['valor']) ? (float) $req['valor'] : null);
        $item->load('orden');
        ComprasServicio::nota($item->SOLI_ID, 'Cerró «'.$item->SITE_DESCRIPCION.'» '.($factura ? 'con factura' : 'con nota').' en '.$item->orden?->codigo.'.', 'seguimiento');
        flash_alert('Ítem cerrado.', 'success');

        return back();
    }

    public function factura(Item $item)
    {
        ComprasServicio::autorizar('gestionar');
        abort_unless($item->SITE_FACTURA && disco_archivos()->exists($item->SITE_FACTURA), 404);

        return disco_archivos()->response($item->SITE_FACTURA, $item->SITE_FACTURANOMBRE ?: 'factura');
    }
}

<?php

namespace App\Modulos\Tic\Backend\Controladores\Facturas;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\Factura;
use App\Modulos\Tic\Backend\Modelos\ProveedorTi;
use App\Modulos\Tic\Backend\Servicios\Facturas\FacturasServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/** Plataforma TI · Facturas (§3.11). Ver: Admin y Gerencia. Operar: Admin. */
class FacturasControlador extends Controller
{
    public function __construct(protected FacturasServicio $facturas) {}

    protected function exigirVer(): PlataformaTiPermisos
    {
        $p = new PlataformaTiPermisos;
        abort_unless($p->verCostos(), 403, 'Las facturas son para administradores y gerencia de TI.');

        return $p;
    }

    protected function exigirAdmin(): void
    {
        abort_unless((new PlataformaTiPermisos)->esAdmin(), 403, 'Solo un administrador de TI opera las facturas.');
    }

    public function index()
    {
        $p = $this->exigirVer();

        return view('tic::facturas.index', $this->facturas->pantalla() + [
            'puedeEditar' => $p->esAdmin(), 'empresas' => PlataformaTiCatalogo::EMPRESAS, 'noTi' => FacturasServicio::NO_TI,
            'lecturaActiva' => ConfiguracionTiServicio::get('facturas_activo') === 'SI',
        ]);
    }

    public function store(Request $request)
    {
        $this->exigirAdmin();
        $f = $this->facturas->crear($request->all(), $request->file('archivo'));
        flash_alert('Factura registrada: '.$f->TIFA_ESTADO.'.', 'success');

        return redirect()->route('tic.pti.facturas.index');
    }

    public function update(Request $request, Factura $factura)
    {
        $this->exigirAdmin();
        $datos = $request->all();
        if ($request->boolean('no_ti')) {
            $datos['categoria'] = FacturasServicio::NO_TI;
        }
        $r = $this->facturas->revisar($factura, $datos, $request->input('version'));
        $msg = $r['estado'] === 'Ignorada' ? 'Listo: las facturas de este proveedor no se cuentan' : ($r['estado'] === 'Procesada' ? 'Factura lista' : 'Guardada, aún falta compañía, categoría o datos');
        flash_alert($msg.($r['tambien'] ? ' · '.$r['tambien'].' más del mismo proveedor' : '').'.', 'success');

        return redirect()->route('tic.pti.facturas.index');
    }

    public function destroy(Factura $factura)
    {
        $this->exigirAdmin();
        $factura->delete();
        flash_alert('Factura eliminada.', 'warning');

        return redirect()->route('tic.pti.facturas.index');
    }

    public function limpiar()
    {
        $this->exigirAdmin();
        flash_alert($this->facturas->limpiar().' descartados.', 'success');

        return redirect()->route('tic.pti.facturas.index');
    }

    public function archivo(Factura $factura)
    {
        $this->exigirVer();
        abort_unless($factura->TIFA_ARCHIVO && disco_archivos()->exists($factura->TIFA_ARCHIVO), 404, 'Esta factura no tiene archivo.');

        return disco_archivos()->response($factura->TIFA_ARCHIVO, $factura->TIFA_ARCHIVONOMBRE ?: basename($factura->TIFA_ARCHIVO));
    }

    public function guardarProveedor(Request $request, ?ProveedorTi $proveedor = null)
    {
        $this->exigirAdmin();
        $r = $this->facturas->guardarProveedor($request->all(), $proveedor);
        flash_alert('Proveedor guardado'.($r['tambien'] ? ' · '.$r['tambien'].' facturas tomaron la categoría' : '').'.', 'success');

        return redirect()->to(route('tic.pti.facturas.index').'#proveedores');
    }

    public function borrarProveedor(ProveedorTi $proveedor)
    {
        $this->exigirAdmin();
        $proveedor->forceDelete();
        flash_alert('Se olvidó la categoría de ese NIT; sus próximas facturas quedarán por clasificar.', 'warning');

        return redirect()->route('tic.pti.facturas.index');
    }
}

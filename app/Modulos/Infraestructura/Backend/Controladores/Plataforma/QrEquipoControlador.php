<?php

namespace App\Modulos\Infraestructura\Backend\Controladores\Plataforma;

use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\InventarioTiServicio as Inv;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

/**
 * Página a la que lleva el QR pegado en cada equipo (api_equipoQR gs:5940). Acepta EQ-0001 (QR ya impresos),
 * TI-0001 y el id. Exige sesión y permiso tic-solicitar (corrige el QR sin control de rol del original, D17):
 * todos ven los datos básicos; Admin, Equipo y Gerencia ven además el usuario y los casos abiertos.
 */
class QrEquipoControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public function __invoke(Request $request, ?string $codigo = null)
    {
        $p = new PlataformaTiPermisos;
        $inv = Inv::permisos();
        abort_unless($p->tiene('tic-solicitar') || $inv['ver'], 403, 'No tienes permiso para reportar problemas de equipos de TI.');
        $codigo = $codigo ?? (string) $request->query('eq', '');
        $id = Inv::idPorCodigo($codigo);
        $e = $id ? Inv::fila($id) : null;
        $completo = $inv['ver'] || $p->esEquipo() || $p->tiene('tic-gerencia');
        $casos = collect();
        $total = 0;
        if ($e && $completo) {
            $q = DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')->where('ACFI_ID', $id);
            $total = (clone $q)->count();
            $casos = $q->whereNotIn('TISO_ESTADO', ['resuelta', 'cerrada', 'cancelada'])->orderByDesc('TISO_ID')->limit(5)->get(['TISO_ID', 'TISO_CODIGOPTI', 'TISO_TITULO', 'TISO_ESTADO']);
        }
        $reportar = null;
        // Mesa de ayuda de la Plataforma TI: «Nuevo caso» ya ligado al equipo (?equipo=EQ-0001)
        foreach (['tic.pti.casos.create', 'tic.solicitudes.create'] as $r) {
            if (Route::has($r)) {
                $reportar = route($r, $e ? ['equipo' => $e['ID']] : []);
                break;
            }
        }

        return response()->view('infraestructura::plataforma.inventario.qr', [
            'e' => $e, 'codigo' => $codigo, 'completo' => $completo, 'casos' => $casos, 'casosTotal' => $total, 'reportar' => $reportar,
            'ficha' => $e && $inv['ver'] ? route('infra.pti.inventario.show', $e['id']) : null,
        ], $e ? 200 : 404);
    }
}

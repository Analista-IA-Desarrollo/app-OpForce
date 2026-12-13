<?php

namespace App\Modulos\Activos\Backend\Controladores;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

/**
 * Activos · Órdenes de trabajo de todos los activos en un tablero por estado.
 * Cada orden se gestiona dentro de la hoja de vida del activo (ficha).
 */
class OrdenesTrabajoControlador extends Controller
{
    public const ESTADOS = [
        'EN PROCESO' => ['label' => 'En proceso', 'icon' => 'fas fa-person-digging', 'color' => '#0071b4', 'guia' => 'Se está diagnosticando o reparando.'],
        'CONFIRMADA' => ['label' => 'Confirmada', 'icon' => 'fas fa-clipboard-check', 'color' => '#5662b9', 'guia' => 'Lista para cargar insumos y pedir autorización.'],
        'POR AUTORIZAR' => ['label' => 'Por autorizar', 'icon' => 'fas fa-hourglass-half', 'color' => '#996b00', 'guia' => 'Espera aprobación del responsable.'],
        'APROBADA' => ['label' => 'Aprobada', 'icon' => 'fas fa-circle-check', 'color' => '#008358', 'guia' => 'Autorizada y cerrada.'],
        'RECHAZADA' => ['label' => 'Rechazada', 'icon' => 'fas fa-circle-xmark', 'color' => '#be222a', 'guia' => 'No fue autorizada.'],
    ];

    public function __construct()
    {
        $this->middleware('auth');
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $ordenes = DB::table('ORDENES_TRABAJOS as o')
            ->join('ACTIVOS_FICHAS as a', 'a.ACFI_ID', '=', 'o.ACFI_ID')
            ->leftJoin('PROVEEDORES as p', 'p.PROV_ID', '=', 'o.PROV_ID')
            ->whereNull('o.ORTR_FECHAELIMINADO')
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('o.ORTR_DESCRIPCION', 'ilike', "%$q%")
                ->orWhere('a.ACFI_DESCRIPCION', 'ilike', "%$q%")->orWhere('a.ACFI_CODIGO', 'ilike', "%$q%")
                ->orWhere(DB::raw('CAST("o"."ORTR_ID" AS TEXT)'), 'like', "%$q%")))
            ->orderByDesc('o.ORTR_FECHAESTIMADA')->limit(600)
            ->get(['o.ORTR_ID', 'o.ORTR_DESCRIPCION', 'o.ORTR_ESTADO', 'o.ORTR_FECHAESTIMADA', 'o.ORTR_FECHAEJECUCION', 'o.ORTR_EXTERNOCHECK', 'o.ACFI_ID',
                'a.ACFI_CODIGO', 'a.ACFI_DESCRIPCION', 'p.PROV_RAZONSOCIAL']);

        $hoy = now()->startOfDay();
        $ordenes->each(function ($o) use ($hoy) {
            $o->vencida = in_array($o->ORTR_ESTADO, ['EN PROCESO', 'CONFIRMADA', 'POR AUTORIZAR']) && $o->ORTR_FECHAESTIMADA && $hoy->gt($o->ORTR_FECHAESTIMADA);
        });

        return view('activos::tablero.ordenes-trabajo', [
            'estados' => self::ESTADOS,
            'grupos' => $ordenes->groupBy('ORTR_ESTADO'),
            'total' => $ordenes->count(),
            'vencidas' => $ordenes->where('vencida', true)->count(),
            'abiertas' => $ordenes->whereIn('ORTR_ESTADO', ['EN PROCESO', 'CONFIRMADA', 'POR AUTORIZAR'])->count(),
            'q' => $q,
        ]);
    }
}

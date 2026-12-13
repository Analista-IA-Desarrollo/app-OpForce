<?php

namespace App\Modulos\Activos\Backend\Servicios;

use App\Models\User;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Campana de la barra superior · órdenes de trabajo «POR AUTORIZAR» (mismo criterio de OrdenTrabajoControlador::authorizeOrden):
 * compras-admin las autoriza todas; compras, solo las que no pasan el tope ORDENESCOMPRAS_TOPE.
 */
class AvisosOrdenesFuente implements FuenteAvisos
{
    public function avisos(User $u): array
    {
        $todas = $u->hasAnyRole(['compras-admin', 'admin', 'owner']);
        if (! $todas && ! $u->hasRole('compras')) {
            return [];
        }
        $valor = DB::raw('(select coalesce(sum(mi."MAIN_VALORTOTAL"), 0) from "MANTENIMIENTOS_INSUMOS" mi where mi."ORTR_ID" = o."ORTR_ID") as valor');
        $q = DB::table('ORDENES_TRABAJOS as o')->where('o.ORTR_ESTADO', 'POR AUTORIZAR')->whereNull('o.ORTR_FECHAELIMINADO')
            ->orderByDesc('o.ORTR_FECHACREADO')->limit(15)
            ->select(['o.ORTR_ID', 'o.ACFI_ID', 'o.ORTR_DESCRIPCION', 'o.ORTR_FECHACREADO', $valor]);
        $tope = (int) getGlobalParameter('ORDENESCOMPRAS_TOPE', 0);

        return $q->get()
            ->filter(fn ($o) => $todas || (float) $o->valor <= $tope)
            ->map(fn ($o) => [
                'id' => 'activos:ot:'.$o->ORTR_ID,
                'tipo' => 'solicitud',
                'icono' => 'fa-screwdriver-wrench',
                'titulo' => 'Orden de trabajo por autorizar · OT '.$o->ORTR_ID,
                'texto' => Str::limit(trim((string) $o->ORTR_DESCRIPCION).' · $'.number_format((float) $o->valor, 0, ',', '.'), 160),
                'fecha' => $o->ORTR_FECHACREADO ? Carbon::parse($o->ORTR_FECHACREADO)->toIso8601String() : null,
                'url' => route('cnfg-activosfijos.activosfichas.show', $o->ACFI_ID),
            ])->values()->all();
    }
}

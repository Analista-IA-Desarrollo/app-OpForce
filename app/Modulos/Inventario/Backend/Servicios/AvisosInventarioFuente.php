<?php

namespace App\Modulos\Inventario\Backend\Servicios;

use App\Models\User;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Campana de la barra superior · Inventario: al responsable de cada bodega (su cédula está en BODEGAS.BODE_OBSERVACIONES,
 * lista separada por comas, el mismo criterio de InventarioControlador) le avisa de las entradas «por confirmar»
 * de los últimos 30 días. Las más viejas siguen en la pantalla de inventarios.
 */
class AvisosInventarioFuente implements FuenteAvisos
{
    public const DIAS = 30;

    public function avisos(User $u): array
    {
        $cedula = trim((string) $u->cedula);
        if ($cedula === '' || ! $u->can('inventario-edit')) {
            return [];
        }

        return DB::table('INVENTARIOS as i')
            ->join('BODEGAS as b', 'b.BODE_ID', '=', 'i.BODE_ID')
            ->leftJoin('PRODUCTOS as p', 'p.PROD_ID', '=', 'i.PROD_ID')
            ->whereIn('i.INVE_ESTADO', ['POR CONFIRMAR', 'POR COMFIRMAR']) // la segunda es un error de digitación que quedó en datos viejos
            ->whereNull('i.INVE_FECHAELIMINADO')
            ->where('i.INVE_FECHACREADO', '>=', now()->subDays(self::DIAS))
            ->whereRaw("? = ANY (string_to_array(replace(coalesce(b.\"BODE_OBSERVACIONES\", ''), ' ', ''), ','))", [$cedula])
            ->orderByDesc('i.INVE_FECHACREADO')->limit(15)
            ->get(['i.INVE_ID', 'i.INVE_CANTIDAD', 'i.INVE_FECHACREADO', 'b.BODE_NOMBRE', 'p.PROD_DESCRIPCION'])
            ->map(fn ($r) => [
                'id' => 'inventario:entrada:'.$r->INVE_ID,
                'tipo' => 'solicitud',
                'icono' => 'fa-boxes-stacked',
                'titulo' => 'Entrada por confirmar · '.$r->BODE_NOMBRE,
                'texto' => Str::limit(trim(($r->PROD_DESCRIPCION ?: 'Producto').' · cantidad '.(float) $r->INVE_CANTIDAD), 160),
                'fecha' => $r->INVE_FECHACREADO ? Carbon::parse($r->INVE_FECHACREADO)->toIso8601String() : null,
                'url' => route('cnfg-dotacion.inventarios.edit', $r->INVE_ID),
            ])->all();
    }
}

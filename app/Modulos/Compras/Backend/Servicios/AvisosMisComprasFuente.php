<?php

namespace App\Modulos\Compras\Backend\Servicios;

use App\Models\User;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Campana de la barra superior · Compras, para quien pidió la compra:
 *  · «Compras te respondió»: la última respuesta de compras, si es más nueva que su propio último mensaje (15 días);
 *  · «Va con el proveedor»: un clic en «Ya lo recibí» la completa;
 *  · «Tu solicitud quedó completada / fue cancelada» en los últimos 3 días (si no fue él quien la cerró).
 */
class AvisosMisComprasFuente implements FuenteAvisos
{
    public function avisos(User $u): array
    {
        $filas = DB::select(<<<'SQL'
            select s."SOLI_ID", s."SOLI_NUMERO", s."SOLI_CENTROTRABAJO", s."SOLI_ESTADO", s."SOLI_MOTIVO", s."SOLI_FECHAARCHIVADO", s."SOLI_FECHAMODIFICADO",
                   n."NOTA_TIPO" as ultimo, n."NOTA_TEXTO" as texto, n."NOTA_FECHACREADO" as cuando, n."NOTA_ID" as nota,
                   exists (select 1 from "CMP_NOTAS" y where y."SOLI_ID" = s."SOLI_ID" and y."NOTA_TIPO" = 'seguimiento'
                           and y."NOTA_TEXTO" like 'El solicitante%' and y."NOTA_FECHAELIMINADO" is null) as cerro_el
            from "CMP_SOLICITUDES" s
            left join lateral (
                select x."NOTA_TIPO", x."NOTA_TEXTO", x."NOTA_FECHACREADO", x."NOTA_ID" from "CMP_NOTAS" x
                where x."SOLI_ID" = s."SOLI_ID" and x."NOTA_TIPO" in ('respuesta', 'solicitante') and x."NOTA_FECHAELIMINADO" is null
                order by x."NOTA_FECHACREADO" desc, x."NOTA_ID" desc limit 1
            ) n on true
            where s."USER_ID" = ? and s."SOLI_FECHAELIMINADO" is null
              and (s."SOLI_ESTADO" in ('pendiente', 'en_pedido') or s."SOLI_FECHAARCHIVADO" >= now() - interval '3 days')
            order by coalesce(n."NOTA_FECHACREADO", s."SOLI_FECHAMODIFICADO") desc
            limit 20
        SQL, [$u->id]);

        $out = [];
        foreach ($filas as $s) {
            $codigo = 'SOL-'.str_pad((string) $s->SOLI_NUMERO, 4, '0', STR_PAD_LEFT);
            $url = route('compras.solicitudes.show', $s->SOLI_ID);
            $abierta = in_array($s->SOLI_ESTADO, ['pendiente', 'en_pedido'], true);
            if ($abierta && $s->ultimo === 'respuesta' && Carbon::parse($s->cuando)->gte(now()->subDays(15))) {
                $out[] = ['id' => 'compras:respuesta:'.$s->nota, 'tipo' => 'solicitud', 'icono' => 'fa-comment-dots',
                    'titulo' => 'Compras te respondió · '.$codigo, 'texto' => Str::limit(Str::squish((string) $s->texto), 160),
                    'fecha' => Carbon::parse($s->cuando)->toIso8601String(), 'url' => $url.'#seguimiento'];
            }
            if ($s->SOLI_ESTADO === 'en_pedido') {
                $out[] = ['id' => 'compras:recibir:'.$s->SOLI_ID, 'tipo' => 'solicitud', 'icono' => 'fa-truck-fast',
                    'titulo' => 'Tu pedido '.$codigo.' va con el proveedor', 'texto' => 'Cuando te llegue, toca «Ya lo recibí» para cerrarla. · '.$s->SOLI_CENTROTRABAJO,
                    'fecha' => $s->SOLI_FECHAMODIFICADO ? Carbon::parse($s->SOLI_FECHAMODIFICADO)->toIso8601String() : null, 'url' => $url];
            }
            if (! $abierta && $s->SOLI_FECHAARCHIVADO && ! $s->cerro_el) {
                $completada = $s->SOLI_ESTADO === 'completada';
                $out[] = ['id' => 'compras:fin:'.$s->SOLI_ID.':'.$s->SOLI_ESTADO, 'tipo' => 'solicitud', 'icono' => $completada ? 'fa-circle-check' : 'fa-ban',
                    'titulo' => 'Tu solicitud '.$codigo.($completada ? ' quedó completada' : ' fue cancelada'),
                    'texto' => $completada ? (string) $s->SOLI_CENTROTRABAJO : Str::limit((string) ($s->SOLI_MOTIVO ?: $s->SOLI_CENTROTRABAJO), 160),
                    'fecha' => Carbon::parse($s->SOLI_FECHAARCHIVADO)->toIso8601String(), 'url' => $url];
            }
        }

        return array_slice($out, 0, 15);
    }
}

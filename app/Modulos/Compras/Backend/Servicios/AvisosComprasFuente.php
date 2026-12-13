<?php

namespace App\Modulos\Compras\Backend\Servicios;

use App\Models\User;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Campana de la barra superior · Compras, para quien gestiona compras (compras-gestionar / compras-admin, admin, owner):
 *  · solicitudes «Por atender» que nadie de compras ha respondido todavía (al responder dejan de avisar: ya se está atendiendo);
 *  · solicitudes abiertas donde el solicitante escribió después de la última respuesta de compras.
 */
class AvisosComprasFuente implements FuenteAvisos
{
    public function avisos(User $u): array
    {
        if (! $u->hasAnyRole(['admin', 'owner']) && ! $u->can('compras-gestionar') && ! $u->can('compras-admin')) {
            return [];
        }
        // Última conversación de cada solicitud abierta: tipo (respuesta / solicitante), texto y fecha
        $filas = DB::select(<<<'SQL'
            select s."SOLI_ID", s."SOLI_NUMERO", s."SOLI_NOMBRE", s."SOLI_CENTROTRABAJO", s."SOLI_PRIORIDAD", s."SOLI_ESTADO", s."SOLI_FECHACREADO",
                   n."NOTA_TIPO" as ultimo, n."NOTA_TEXTO" as texto, n."NOTA_FECHACREADO" as cuando, n."NOTA_ID" as nota
            from "CMP_SOLICITUDES" s
            left join lateral (
                select x."NOTA_TIPO", x."NOTA_TEXTO", x."NOTA_FECHACREADO", x."NOTA_ID" from "CMP_NOTAS" x
                where x."SOLI_ID" = s."SOLI_ID" and x."NOTA_TIPO" in ('respuesta', 'solicitante') and x."NOTA_FECHAELIMINADO" is null
                order by x."NOTA_FECHACREADO" desc, x."NOTA_ID" desc limit 1
            ) n on true
            where s."SOLI_FECHAELIMINADO" is null and s."SOLI_ESTADO" in ('pendiente', 'en_pedido') and coalesce(s."SOLI_ARCHIVADO", false) = false
              and ((s."SOLI_ESTADO" = 'pendiente' and n."NOTA_TIPO" is null) or n."NOTA_TIPO" = 'solicitante')
            order by coalesce(n."NOTA_FECHACREADO", s."SOLI_FECHACREADO") desc
            limit 15
        SQL);

        return array_map(function ($s) {
            $codigo = 'SOL-'.str_pad((string) $s->SOLI_NUMERO, 4, '0', STR_PAD_LEFT);
            $escribio = $s->ultimo === 'solicitante';

            return [
                'id' => $escribio ? 'compras:mensaje:'.$s->nota : 'compras:solicitud:'.$s->SOLI_ID,
                'tipo' => 'solicitud',
                'icono' => $escribio ? 'fa-comment-dots' : 'fa-cart-shopping',
                'titulo' => $escribio ? Str::title(Str::lower(Str::before((string) $s->SOLI_NOMBRE, ' '))).' escribió en '.$codigo : 'Solicitud de compra '.$codigo,
                'texto' => Str::limit(Str::squish($escribio ? (string) $s->texto : implode(' · ', array_filter([$s->SOLI_NOMBRE, $s->SOLI_CENTROTRABAJO]))), 160),
                'nivel' => in_array($s->SOLI_PRIORIDAD, ['alta', 'urgente'], true) ? 'alto' : 'normal',
                'fecha' => Carbon::parse($escribio ? $s->cuando : $s->SOLI_FECHACREADO)->toIso8601String(),
                'url' => route('compras.solicitudes.show', $s->SOLI_ID).($escribio ? '#seguimiento' : ''),
            ];
        }, $filas);
    }
}

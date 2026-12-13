<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios;

use App\Models\User;
use App\Nucleo\Backend\Contratos\FuenteAvisos;

/**
 * Campana de la barra superior · Mantenimiento por pedir a compras.
 *  · Responsable de equipos: un aviso por rutina «Próxima» o «Vencida» de sus equipos que aún no se ha pedido
 *    a compras («Pedir a compras» la abre llena). Si compras respondió la solicitud, también avisa.
 *  · Compras y mantenimiento (gestionar/admin): un solo aviso con cuántos mantenimientos están por pedir.
 */
class AvisosMantenimientoFuente implements FuenteAvisos
{
    public function avisos(User $u): array
    {
        if (! RequerimientosServicio::listo()) {
            return [];
        }
        $mios = RequerimientosServicio::equiposACargo($u);
        $gestor = RequerimientosServicio::esGestor($u);
        if (! $mios && ! $gestor) {
            return [];
        }
        $url = route('mtto.requerimientos.index');
        $out = [];

        if ($mios) {
            foreach (RequerimientosServicio::pendientes($mios) as $r) {
                $sol = $r->solicitud;
                if (! $sol || ! $sol->abierta) {
                    $out[] = [
                        'id' => 'mtto:req:'.$r->id.':'.$r->estado.($sol ? ':'.$sol->id : ''),
                        'tipo' => 'mantenimiento',
                        'icono' => $r->estado === 'VENCIDO' ? 'fa-triangle-exclamation' : 'fa-screwdriver-wrench',
                        'titulo' => ($r->estado === 'VENCIDO' ? 'Mantenimiento vencido · ' : 'Se acerca un mantenimiento · ').$r->codigo,
                        'texto' => $r->plan.' · '.$r->equipo.' · '.$r->falta.'. Pide a compras lo que necesitas.',
                        'nivel' => $r->estado === 'VENCIDO' ? 'alto' : 'normal',
                        'fecha' => optional($r->prog->MTPR_CALCULADO)->toIso8601String(),
                        'url' => $url.'#req-'.$r->id,
                    ];
                } elseif ($sol->respuesta_fecha && $sol->respuesta_fecha->gte(now()->subDays(7))) {
                    $out[] = [
                        'id' => 'mtto:req:resp:'.$sol->id.':'.$sol->respuesta_fecha->timestamp,
                        'tipo' => 'mantenimiento', 'icono' => 'fa-comment-dots',
                        'titulo' => 'Compras respondió '.$sol->codigo.' · '.$r->codigo,
                        'texto' => (string) $sol->respuesta,
                        'fecha' => $sol->respuesta_fecha->toIso8601String(),
                        'url' => $url.'#req-'.$r->id,
                    ];
                }
                if (count($out) >= 10) {
                    break;
                }
            }
        }

        if ($gestor) {
            $todos = RequerimientosServicio::pendientes(null);
            $sin = $todos->filter(fn ($r) => ! $r->solicitud || ! $r->solicitud->abierta);
            if ($sin->isNotEmpty()) {
                $venc = $sin->where('estado', 'VENCIDO')->count();
                $out[] = [
                    'id' => 'mtto:req:resumen:'.now()->toDateString().':'.$sin->count(),
                    'tipo' => 'mantenimiento',
                    'icono' => 'fa-cart-flatbed',
                    'titulo' => $sin->count().($sin->count() === 1 ? ' mantenimiento sin pedir a compras' : ' mantenimientos sin pedir a compras'),
                    'texto' => ($venc ? $venc.' vencidos · ' : '').$sin->take(3)->map(fn ($r) => $r->codigo.' '.$r->plan)->implode(' · '),
                    'nivel' => $venc ? 'alto' : 'normal',
                    'url' => $url,
                ];
            }
        }

        return $out;
    }
}

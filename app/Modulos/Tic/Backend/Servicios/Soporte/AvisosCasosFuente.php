<?php

namespace App\Modulos\Tic\Backend\Servicios\Soporte;

use App\Models\User;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Modelos\Solicitud;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\Str;

/**
 * Campana de la barra superior · mesa de ayuda de TI (incluye las solicitudes de usuario que manda Gestión Humana):
 *  · a cada técnico, los casos que le asignaron y aún no empieza (nueva / asignada);
 *  · al equipo de TI (tic-admin / tic-gestionar), los casos nuevos que todavía no tienen responsable.
 */
class AvisosCasosFuente implements FuenteAvisos
{
    public function avisos(User $u): array
    {
        $equipo = (new PlataformaTiPermisos($u))->esEquipo();
        $casos = Solicitud::query()->whereIn('TISO_ESTADO', ['nueva', 'asignada'])
            ->where(function ($w) use ($u, $equipo) {
                $w->where('TISO_ASIGNADO', $u->id);
                if ($equipo) {
                    $w->orWhere(fn ($x) => $x->whereNull('TISO_ASIGNADO')->where('TISO_ESTADO', 'nueva'));
                }
            })
            ->orderByDesc('TISO_FECHACREADO')->limit(15)
            ->get(['TISO_ID', 'TISO_CODIGOPTI', 'TISO_TITULO', 'TISO_ESTADO', 'TISO_PRIORIDAD', 'TISO_LINEA', 'TISO_ASIGNADO', 'TISO_SOLICITANTENOMBRE', 'TISO_FECHACREADO']);

        return $casos->map(function (Solicitud $s) use ($u) {
            $mio = (int) $s->TISO_ASIGNADO === (int) $u->id;
            $usuarios = $s->TISO_LINEA === PlataformaTiCatalogo::LINEA_USUARIOS;

            return [
                'id' => 'tic:caso:'.$s->TISO_ID.($mio ? ':mio' : ''),
                'tipo' => 'solicitud',
                'icono' => $usuarios ? 'fa-user-plus' : 'fa-headset',
                'titulo' => ($mio ? 'Te asignaron ' : ($usuarios ? 'Solicitud de usuario ' : 'Caso nuevo ')).$s->codigo,
                'texto' => Str::limit(trim($s->TISO_TITULO.($s->TISO_SOLICITANTENOMBRE ? ' · '.$s->TISO_SOLICITANTENOMBRE : '')), 160),
                'nivel' => in_array(Str::lower(Str::ascii((string) $s->TISO_PRIORIDAD)), ['critica', 'alta'], true) ? 'alto' : 'normal',
                'fecha' => $s->TISO_FECHACREADO?->toIso8601String(),
                'url' => route('tic.pti.casos.show', $s->TISO_ID),
            ];
        })->all();
    }
}

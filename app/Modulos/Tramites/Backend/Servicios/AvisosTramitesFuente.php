<?php

namespace App\Modulos\Tramites\Backend\Servicios;

use App\Models\User;
use App\Nucleo\Backend\Contratos\FuenteAvisos;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Campana de la barra superior · Trámites (workflows): avisa cuando la fase actual de un trámite abierto le toca a la persona,
 * con el mismo criterio de TramiteRadicadoControlador::edit:
 *  · la fase pide un rol (TRAMITESFASES.ROLE_ID) y la persona lo tiene, y/o
 *  · la fase requiere autorización y la persona está en TRAMITESAUTORIZADORES (por su cédula).
 * Las fases sin rol ni autorización (p. ej. el checklist que diligencia quien radica) no avisan a nadie.
 */
class AvisosTramitesFuente implements FuenteAvisos
{
    public function avisos(User $u): array
    {
        if (! $u->can('tramiteradicado-edit')) {
            return [];
        }
        $roles = $u->roles->pluck('id')->map(fn ($i) => (int) $i)->all() ?: [0];
        $cedula = trim((string) $u->cedula);
        $lista = implode(',', $roles);

        $filas = DB::select(<<<SQL
            select r."TRRA_ID", r."TRRA_FECHACREADO", t."TRAM_NOMBRE", f."TRFA_NOMBRE", te."TERC_NOMBRE"
            from "TRAMITESRADICADOS" r
            join "TRAMITES" t on t."TRAM_ID" = r."TRAM_ID"
            left join "TERCEROS" te on te."TERC_ID" = r."TERC_ID"
            join lateral (
                select f.* from "TRAMITESFASES" f
                where f."TRAM_ID" = r."TRAM_ID" and f."TRFA_FECHAELIMINADO" is null
                  and not exists (select 1 from "TRAMITESDATOS" d where d."TRRA_ID" = r."TRRA_ID" and d."TRFA_ID" = f."TRFA_ID" and d."TRDA_FECHAELIMINADO" is null)
                order by f."TRFA_ORDEN" limit 1
            ) f on true
            where not coalesce(r."TRRA_FINALIZADO", false) and r."TRRA_FECHAELIMINADO" is null
              and (f."ROLE_ID" is not null or f."TRFA_REQAUTORIZACION" = 'SI')
              and (f."ROLE_ID" is null or f."ROLE_ID" in ($lista))
              and (coalesce(f."TRFA_REQAUTORIZACION", 'NO') <> 'SI' or exists (
                    select 1 from "TRAMITESAUTORIZADORES" a join "TERCEROS" ta on ta."TERC_ID" = a."TERC_ID"
                    where a."TRFA_ID" = f."TRFA_ID" and a."TRAU_FECHAELIMINADO" is null and ta."TERC_IDENTIFICACION" = ?))
            order by r."TRRA_FECHACREADO" desc
            limit 15
        SQL, [$cedula !== '' ? $cedula : '-']);

        return array_map(fn ($r) => [
            'id' => 'tramites:'.$r->TRRA_ID.':'.md5((string) $r->TRFA_NOMBRE),
            'tipo' => 'solicitud',
            'icono' => 'fa-diagram-project',
            'titulo' => 'Trámite por atender · '.$r->TRAM_NOMBRE,
            'texto' => implode(' · ', array_filter(['Fase: '.$r->TRFA_NOMBRE, $r->TERC_NOMBRE])),
            'fecha' => $r->TRRA_FECHACREADO ? Carbon::parse($r->TRRA_FECHACREADO)->toIso8601String() : null,
            'url' => route('workflows.tramitesradicados.edit', $r->TRRA_ID),
        ], $filas);
    }
}

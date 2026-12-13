<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Personal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Lo que hizo hoy cada persona de los cargos de apoyo (contador, auditor de cargue, auxiliar de retornos,
 * montacarguista y el patinador en sus tareas de mover), para ubicarla en Operación en vivo.
 * No hay GPS: la posición sale de su última acción (ubicación contada, marbete auditado, sitio a donde llevó algo).
 *
 * Las acciones guardan quién las hizo por nombre (el del Actor): se compara con el nombre de la persona y el de su usuario.
 */
class ActividadPisoServicio
{
    /** Cargos que se siguen aquí (armador y supervisor tienen su propio seguimiento en el modelo de la ciudad). */
    const CARGOS = ['contador', 'auditor', 'retornos', 'montacarga', 'patinador'];

    /** @return array<int, array{total:int, acciones:list<array{tipo:string,texto:string,at:int,lugar:?string,marbete:?int}>}> por PERS_ID */
    public function deHoy(Bodega $b, Collection $personal): array
    {
        $gente = $personal->filter(fn (Personal $p) => in_array($p->rol(), self::CARGOS, true))->values();
        if ($gente->isEmpty()) {
            return [];
        }
        $desde = now()->startOfDay();
        $ms = fn ($t) => $t ? (int) round(strtotime((string) $t) * 1000) : null;
        $q = fn (string $tabla) => DB::table($tabla)->where('BODE_ID', $b->BODE_ID);
        $acc = fn ($quien, string $tipo, string $texto, $at, ?string $lugar = null, ?int $marbete = null) => compact('quien', 'tipo', 'texto', 'lugar', 'marbete') + ['at' => $ms($at)];

        $acciones = collect()
            ->merge($q('IDG_CONTEOS')->where('COCI_CONTADOAT', '>=', $desde)->get(['COCI_CONTADOPOR', 'COCI_CONTADOAT', 'COCI_UBICACION', 'COCI_SKU'])
                ->map(fn ($r) => $acc($r->COCI_CONTADOPOR, 'conteo', 'Contó '.$r->COCI_SKU.' en '.$r->COCI_UBICACION, $r->COCI_CONTADOAT, $r->COCI_UBICACION)))
            ->merge($q('IDG_CONTEOS')->where('COCI_RECONTADOAT', '>=', $desde)->get(['COCI_RECONTADOPOR', 'COCI_RECONTADOAT', 'COCI_UBICACION', 'COCI_SKU'])
                ->map(fn ($r) => $acc($r->COCI_RECONTADOPOR, 'conteo', 'Recontó '.$r->COCI_SKU.' en '.$r->COCI_UBICACION, $r->COCI_RECONTADOAT, $r->COCI_UBICACION)))
            // Lo que el contador reporta fuera de su lugar y las tareas que cumple quien mueve.
            ->merge($q('IDG_TAREAS_PISO')->where('TAPI_ORIGEN', 'conteo')->where('TAPI_FECHACREADO', '>=', $desde)->get(['TAPI_PEDIDOPOR', 'TAPI_FECHACREADO', 'TAPI_DESDE', 'TAPI_SKU'])
                ->map(fn ($r) => $acc($r->TAPI_PEDIDOPOR, 'reporte', 'Reportó '.$r->TAPI_SKU.' fuera de su lugar en '.$r->TAPI_DESDE, $r->TAPI_FECHACREADO, $r->TAPI_DESDE)))
            ->merge($q('IDG_TAREAS_PISO')->where('TAPI_ESTADO', 'hecha')->where('TAPI_CERRADOAT', '>=', $desde)->get(['TAPI_CERRADOPOR', 'TAPI_CERRADOAT', 'TAPI_DESDE', 'TAPI_HACIA', 'TAPI_SKU'])
                ->map(fn ($r) => $acc($r->TAPI_CERRADOPOR, 'mover', 'Llevó '.$r->TAPI_SKU.' de '.$r->TAPI_DESDE.' a '.$r->TAPI_HACIA, $r->TAPI_CERRADOAT, $r->TAPI_HACIA)))
            ->merge($q('IDG_REABASTO_TAREAS')->where('RETA_ESTADO', 'hecha')->where('RETA_CERRADAAT', '>=', $desde)->get(['RETA_ACTOR', 'RETA_CERRADAAT', 'RETA_DESDE', 'RETA_HACIA', 'RETA_SKU'])
                ->map(fn ($r) => $acc($r->RETA_ACTOR, 'mover', 'Reabasteció '.$r->RETA_SKU.' de '.$r->RETA_DESDE.' a '.$r->RETA_HACIA, $r->RETA_CERRADAAT, $r->RETA_HACIA)))
            ->merge($q('IDG_AUDITORIAS')->where('AUDI_FECHA', '>=', $desde)->get(['AUDI_AUDITORNOMBRE', 'AUDI_FECHA', 'AUDI_RESULTADO', 'MARB_ID'])
                ->map(fn ($r) => $acc($r->AUDI_AUDITORNOMBRE, 'auditoria', $r->AUDI_RESULTADO === 'ok' ? 'Auditó un pallet: bien' : 'Auditó un pallet: con errores', $r->AUDI_FECHA, null, (int) $r->MARB_ID)))
            ->merge($q('IDG_DEVOLUCIONES')->where('DEVO_CLASIFICADOAT', '>=', $desde)->get(['DEVO_CLASIFICADOPOR', 'DEVO_CLASIFICADOAT', 'DEVO_SKU', 'DEVO_CLASIFICACION', 'DEVO_CLIENTE'])
                ->map(fn ($r) => $acc($r->DEVO_CLASIFICADOPOR, 'retorno', 'Clasificó '.$r->DEVO_SKU.' como '.$r->DEVO_CLASIFICACION.($r->DEVO_CLIENTE ? ' ('.$r->DEVO_CLIENTE.')' : ''), $r->DEVO_CLASIFICADOAT, 'DEVOLUCION')));

        $porNombre = $acciones->filter(fn ($a) => $a['quien'] && $a['at'])->groupBy(fn ($a) => mb_strtolower(trim($a['quien'])));
        $gente->loadMissing('usuario');
        $out = [];
        foreach ($gente as $p) {
            $nombres = array_unique(array_filter([mb_strtolower(trim($p->nombre)), mb_strtolower(trim((string) $p->usuario?->name))]));
            $mias = collect($nombres)->flatMap(fn ($n) => $porNombre->get($n, collect()))->sortByDesc('at')->values();
            if ($mias->isNotEmpty()) {
                $out[$p->PERS_ID] = ['total' => $mias->count(), 'acciones' => $mias->take(15)->map(fn ($a) => collect($a)->except('quien')->all())->all()];
            }
        }

        return $out;
    }
}

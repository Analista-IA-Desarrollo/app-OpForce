<?php

namespace App\Modulos\Cartera\Backend\Servicios;

use App\Modulos\Cartera\Backend\Modelos\Corte;
use App\Modulos\Cartera\Backend\Modelos\Documento;
use App\Modulos\Cartera\Backend\Modelos\Estado;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;

/**
 * Todo el cálculo del dashboard de cartera (traducción fiel de DataService.gs).
 *
 *  detail   [codigo, nombre, referencia, tipoDoc, fContab, fVenc, total, sinVencer, d030, d3160, d6190, d91120, mas120, comentario]
 *  summary  [codigo, nombre, total, sinVencer, vencido, d030, d3160, d6190, d91120, mas120, pctVencido, numDocs, ncVal, ncCount]
 *  ncDetail [codigo, nombre, referencia, tipoDoc, fContab, fVenc, total, comentario]
 *  kpis     indicadores agregados (mismos nombres que el original).
 */
class DatosServicio
{
    public const ACCIONES = [
        'CRITICO' => 'Cobro jurídico. Escalar a gerencia. Bloquear.',
        'URGENTE' => 'Llamada hoy + carta formal. Acuerdo esta semana.',
        'ALTO' => 'Estado de cuenta + recordatorio.',
        'GESTION' => 'Email preventivo. Confirmar fecha.',
        'ALDIA' => 'Mantener seguimiento.',
        'NORMAL' => 'Estado de cuenta mensual.',
    ];

    public static function construir(Corte $corte): array
    {
        return Cache::remember('cartera.datos.'.$corte->FICC_ID.'.'.optional($corte->FICC_FECHAMODIFICADO)->timestamp, 3600, function () use ($corte) {
            $detail = Documento::where('FICC_ID', $corte->FICC_ID)
                ->orderBy('FICD_CODIGO')->orderBy('FICD_FCONTAB')->orderBy('FICD_ID')
                ->get()->map(fn ($d) => [
                    $d->FICD_CODIGO, $d->FICD_NOMBRE, (string) $d->FICD_REFERENCIA, (string) $d->FICD_TIPODOC,
                    $d->FICD_FCONTAB?->format('Y-m-d') ?? '', $d->FICD_FVENC?->format('Y-m-d') ?? '',
                    (int) $d->FICD_TOTAL, (int) $d->FICD_SINVENCER, (int) $d->FICD_D030, (int) $d->FICD_D3160,
                    (int) $d->FICD_D6190, (int) $d->FICD_D91120, (int) $d->FICD_MAS120, (string) $d->FICD_COMENTARIO,
                ])->all();

            // El orden del original compara textos (codigo, luego fContab ISO).
            usort($detail, fn ($a, $b) => [$a[0], $a[4]] <=> [$b[0], $b[4]]);

            $summary = static::resumen($detail);
            $ncDetail = array_values(array_map(fn ($d) => [$d[0], $d[1], $d[2], $d[3], $d[4], $d[5], $d[6], $d[13]], array_filter($detail, fn ($d) => $d[6] < 0)));

            return [
                'detail' => $detail,
                'summary' => $summary,
                'ncDetail' => $ncDetail,
                'kpis' => static::kpis($detail, $summary, $corte->FICC_FECHACORTE ? Carbon::parse($corte->FICC_FECHACORTE) : now()),
                'empresa' => static::empresa($corte->FICC_EMPRESA),
            ];
        });
    }

    /** Lista de empresas [clave => datos]. */
    public static function empresas(): array
    {
        return config('cartera.empresas', []);
    }

    /** Datos de una empresa (o la de defecto si la clave no existe), con su clave. */
    public static function empresa(?string $clave): array
    {
        $todas = static::empresas();
        $clave = isset($todas[$clave]) ? $clave : config('cartera.empresa_defecto', array_key_first($todas));

        return ['clave' => $clave] + ($todas[$clave] ?? []);
    }

    public static function olvidar(Corte $corte): void
    {
        Cache::forget('cartera.datos.'.$corte->FICC_ID.'.'.optional($corte->FICC_FECHAMODIFICADO)->timestamp);
    }

    /** SUMMARY: totales por cliente, de mayor a menor saldo (buildSummary_). */
    public static function resumen(array $detail): array
    {
        $por = [];
        foreach ($detail as $d) {
            $c = &$por[$d[0]];
            $c ??= ['codigo' => $d[0], 'nombre' => $d[1], 'total' => 0, 'sinVencer' => 0, 'd030' => 0, 'd3160' => 0, 'd6190' => 0, 'd91120' => 0, 'mas120' => 0, 'numDocs' => 0, 'ncVal' => 0, 'ncCount' => 0];
            $c['total'] += $d[6];
            $c['sinVencer'] += $d[7];
            $c['d030'] += $d[8];
            $c['d3160'] += $d[9];
            $c['d6190'] += $d[10];
            $c['d91120'] += $d[11];
            $c['mas120'] += $d[12];
            $c['numDocs']++;
            if ($d[6] < 0) {
                $c['ncVal'] += abs($d[6]);
                $c['ncCount']++;
            }
            unset($c);
        }
        $lista = [];
        foreach ($por as $c) {
            $vencido = $c['total'] - $c['sinVencer'];
            $pct = $c['total'] != 0 ? round($vencido / $c['total'] * 1000) / 10 : 0;
            $lista[] = [$c['codigo'], $c['nombre'], $c['total'], $c['sinVencer'], $vencido, $c['d030'], $c['d3160'], $c['d6190'], $c['d91120'], $c['mas120'], $pct, $c['numDocs'], (int) round($c['ncVal']), $c['ncCount']];
        }
        usort($lista, fn ($a, $b) => $b[2] <=> $a[2]);

        return $lista;
    }

    /** Nivel de riesgo de un cliente (gEst / clasificarRiesgo_). */
    public static function riesgo(array $r): string
    {
        if (($r[8] + $r[9]) > 0 || $r[7] > 0) {
            return 'CRITICO';
        }
        if ($r[10] >= 80 || $r[6] > 0) {
            return 'URGENTE';
        }
        if ($r[10] >= 50) {
            return 'ALTO';
        }
        if ($r[10] >= 10) {
            return 'GESTION';
        }
        if ($r[10] == 0) {
            return 'ALDIA';
        }

        return 'NORMAL';
    }

    /** KPIs (computeKpis_). La fecha de corte es la del corte cargado. */
    public static function kpis(array $detail, array $summary, Carbon $fechaCorte): array
    {
        $M = fn ($v) => (int) round($v / 1e6);
        $total = $sinVencer = $d030 = $d3160 = $d6190 = $d91120 = $mas120 = 0;
        $ncVal = 0;
        $ncCount = 0;
        $ncClientes = [];
        $maxFecha = null;
        foreach ($detail as $d) {
            $total += $d[6];
            $sinVencer += $d[7];
            $d030 += $d[8];
            $d3160 += $d[9];
            $d6190 += $d[10];
            $d91120 += $d[11];
            $mas120 += $d[12];
            if ($d[6] < 0) {
                $ncVal += abs($d[6]);
                $ncCount++;
                $ncClientes[$d[0]] = true;
            }
            if ($d[4] !== '' && ($maxFecha === null || $d[4] > $maxFecha)) {
                $maxFecha = $d[4];
            }
        }
        $vencido = $total - $sinVencer;

        // DSO estimado con una ventana móvil de N días desde el documento más reciente.
        $ventana = (int) config('cartera.dso_ventana_dias', 45);
        $ventas = 0;
        if ($maxFecha) {
            $corte = Carbon::parse($maxFecha)->subDays($ventana)->format('Y-m-d');
            foreach ($detail as $d) {
                if ($d[3] === 'FacVta' && $d[4] !== '' && $d[4] >= $corte) {
                    $ventas += $d[6];
                }
            }
        }
        $dso = $ventas > 0 ? (int) round($total / $ventas * $ventana) : 0;

        $criticos = array_values(array_filter($summary, fn ($r) => static::riesgo($r) === 'CRITICO'));
        usort($criticos, fn ($a, $b) => $b[4] <=> $a[4]);
        $urgentes = array_filter($summary, fn ($r) => static::riesgo($r) === 'URGENTE');
        $top = implode('. ', array_map(fn ($r) => $r[1].' ($'.$M($r[4]).'M, '.round($r[10]).'%)', array_slice($criticos, 0, 4)));

        $pct = fn ($v) => $total != 0 ? $v / $total * 100 : 0;
        $fc = $fechaCorte->copy()->locale('es');

        return [
            'total' => $total, 'sinVencer' => $sinVencer, 'vencido' => $vencido,
            'd030' => $d030, 'd3160' => $d3160, 'd6190' => $d6190, 'd91120' => $d91120, 'mas120' => $mas120,
            'ncVal' => (int) round($ncVal), 'ncCount' => $ncCount, 'ncClientes' => count($ncClientes),
            'BRUT_M' => $M($total), 'NETA_M' => $M($total) - $M($ncVal), 'NC_M' => $M($ncVal),
            'SV_M' => $M($sinVencer), 'VENC_M' => $M($vencido),
            'D030_M' => $M($d030), 'D3160_M' => $M($d3160), 'D6190_M' => $M($d6190),
            'D91120_M' => $M($d91120), 'MAS120_M' => $M($mas120), 'NC90_M' => $M($d91120 + $mas120),
            'AGE_VAL' => [$M($sinVencer), $M($d030), $M($d3160), $M($d6190), $M($d91120), $M($mas120)],
            'pctSinVencer' => $pct($sinVencer), 'pctVencido' => $pct($vencido),
            'pct030' => $pct($d030), 'pct3160' => $pct($d3160), 'pct6190' => $pct($d6190),
            'pct91120' => $pct($d91120), 'pctMas120' => $pct($mas120),
            'pctRiesgo60' => $pct($d6190 + $d91120 + $mas120),
            'pctNc' => $total != 0 ? $ncVal / $total * 100 : 0,
            'dso' => $dso, 'dsoMeta' => (int) config('cartera.dso_meta_dias', 30),
            'clientes100PctVencido' => count(array_filter($summary, fn ($r) => $r[10] == 100)),
            'numCriticosUrgentes' => count($criticos) + count($urgentes),
            'topCriticosTexto' => $top !== '' ? $top.'.' : 'Sin clientes en estado crítico.',
            'numClientes' => count($summary), 'numDocs' => count($detail),
            'fechaCorte' => $fc->format('Y-m-d'),
            'fechaCorteLabel' => $fc->translatedFormat('j \d\e F \d\e Y'),
            'fechaCorteCorta' => $fc->translatedFormat('j M Y'),
            'fechaGeneracion' => now()->locale('es')->translatedFormat('j \d\e F \d\e Y, H:i'),
        ];
    }

    /** Estados guardados: ['F' => [ref => [estado, observacion]], 'NC' => […]]. */
    public static function estados(?string $empresa = null): array
    {
        $out = ['F' => [], 'NC' => []];
        foreach (Estado::where('FICE_EMPRESA', static::empresa($empresa)['clave'])->get(['FICE_TIPO', 'FICE_REFERENCIA', 'FICE_ESTADO', 'FICE_OBSERVACION', 'FICE_MODIFICADOPOR', 'FICE_CREADOPOR', 'FICE_FECHAMODIFICADO', 'FICE_FECHACREADO']) as $e) {
            $out[$e->FICE_TIPO][$e->FICE_REFERENCIA] = [
                'estado' => $e->FICE_ESTADO ?: 'PENDIENTE', 'observacion' => (string) $e->FICE_OBSERVACION,
                'por' => $e->FICE_MODIFICADOPOR ?: $e->FICE_CREADOPOR,
                'fecha' => optional($e->FICE_FECHAMODIFICADO ?? $e->FICE_FECHACREADO)->format('Y-m-d H:i'),
            ];
        }

        return $out;
    }

    /** Llave de un documento: su referencia, o código_fecha si no tiene (oK / nK). */
    public static function llave(array $d): string
    {
        return $d[2] !== '' ? $d[2] : $d[0].'_'.$d[4];
    }
}

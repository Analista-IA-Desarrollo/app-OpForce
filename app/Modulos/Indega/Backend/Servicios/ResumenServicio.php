<?php

namespace App\Modulos\Indega\Backend\Servicios;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Servicios\Analisis\AnalisisServicio;
use App\Modulos\Indega\Backend\Servicios\Analisis\Motor;
use App\Modulos\Indega\Backend\Servicios\Analisis\Periodo;
use App\Modulos\Indega\Backend\Servicios\Operacion\RelojServicio;

/**
 * Resumen de indicadores de Indega para el portal de clientes (port de
 * backend/controllers/indicadores-resumen.controller.ts). Lee SOLO de PostgreSQL y calcula con el
 * mismo motor de Analítica/Indicadores (Analisis\Motor, port de analitica-core.ts), así el portal
 * muestra los mismos números que el panel. Mismo formato de respuesta que el endpoint original.
 *
 * $companyId: BODE_ID, o el id de Firestore guardado en BODE_FIREBASEID (INDEGA_COMPANY_ID). Si no
 * coincide ninguno y hay una sola bodega, se usa esa.
 */
class ResumenServicio
{
    const PERIODOS = ['turno', 'hoy', 'ayer', '7d', '30d', '90d'];

    public static function calcular(string $companyId, string $periodo = '7d'): array
    {
        $b = static::bodega($companyId);
        if (! $b) {
            throw new \RuntimeException('Empresa no encontrada en Indega.');
        }
        $s = app(AnalisisServicio::class);
        $now = RelojServicio::ahoraMs();
        $p = $s->periodo(in_array($periodo, self::PERIODOS, true) ? $periodo : '7d', null, null, $b, $now);
        $e = $s->entrada($b, $p, true);
        $cmp = Motor::analizarConComparacion($e);
        $k = $cmp['actual']['kpis'];
        $a = $cmp['anterior']['kpis'];
        $r1 = fn ($n) => $n === null || ! is_finite((float) $n) ? null : Motor::r1((float) $n);

        // Pausas de los marbetes terminados en el periodo.
        $pausaMs = $pausas = 0;
        foreach ($e['marbetes'] as $m) {
            if (! empty($m['finishedAt']) && $m['finishedAt'] >= $p['desde'] && $m['finishedAt'] <= $p['hasta']) {
                $pausaMs += $m['pauseMs'];
                $pausas += $m['pauseCount'];
            }
        }

        return [
            'empresa' => ['id' => $companyId, 'nombre' => $b->BODE_NOMBRE, 'jornadaActiva' => (bool) $b->BODE_JORNADAACTIVA],
            'periodo' => ['id' => $p['id'], 'desde' => $p['desde'], 'hasta' => $p['hasta']],
            'generado' => $now,
            'kpis' => [
                'creados' => $k['creados'], 'terminados' => $k['terminados'], 'pendientes' => $k['pendientes'], 'cumplimiento' => $r1($k['cumplimiento']),
                'unidades' => $k['unidades'], 'undHora' => $r1($k['undHora']), 'minProm' => $r1($k['minProm']), 'rendimiento' => $r1($k['rendimiento']),
                'enMeta' => $r1($k['enMeta']), 'tasaIncidencia' => $r1($k['tasaIncidencia']), 'incidenciasAbiertas' => $k['incidenciasAbiertas'],
                'horasEfectivas' => $r1($k['horasEfectivas']), 'costo' => Motor::redondear($k['costo']), 'armadoresActivos' => $k['armadoresActivos'],
                'camiones' => $k['camiones'], 'camionesListos' => $k['camionesListos'], 'indice' => $r1($k['indice']),
                'pausaMin' => Motor::redondear($pausaMs / 60000), 'pausas' => $pausas,
            ],
            'anterior' => [
                'creados' => $a['creados'], 'terminados' => $a['terminados'], 'cumplimiento' => $r1($a['cumplimiento']), 'unidades' => $a['unidades'],
                'undHora' => $r1($a['undHora']), 'minProm' => $r1($a['minProm']), 'rendimiento' => $r1($a['rendimiento']), 'enMeta' => $r1($a['enMeta']),
                'tasaIncidencia' => $r1($a['tasaIncidencia']), 'indice' => $r1($a['indice']),
            ],
            'metas' => ['minPorMarbete' => $e['config']['metaMin'], 'undHora' => $e['config']['metaUndHora']],
            'serie' => array_map(fn ($x) => ['label' => $x['label'], 'terminados' => $x['terminados'], 'unidades' => $x['unidades'],
                'undHora' => $r1($x['undHora']), 'minProm' => $r1($x['minProm'])], $cmp['actual']['serie']),
            'porArmador' => array_map(fn ($f) => ['nombre' => $f['armador']['name'], 'marbetes' => $f['marbetes'], 'unidades' => $f['unidades'],
                'undHora' => $r1($f['undHora']), 'minProm' => $r1($f['minProm']), 'score' => $f['score']], array_slice($cmp['actual']['porArmador'], 0, 10)),
            'porFamilia' => array_map(fn ($f) => ['codigo' => $f['code'], 'nombre' => $f['name'], 'terminados' => $f['terminados'], 'pendientes' => $f['pendientes'],
                'undHora' => $r1($f['undHora']), 'presion' => $f['presion']], array_slice($cmp['actual']['porFamilia'], 0, 12)),
            'hallazgos' => array_map(fn ($h) => ['tono' => $h['tono'], 'titulo' => $h['titulo'], 'detalle' => $h['detalle']], array_slice($cmp['hallazgos'], 0, 6)),
        ];
    }

    /** Bodega del portal: por BODE_ID, por BODE_FIREBASEID, o la única que haya. */
    public static function bodega(string $companyId): ?Bodega
    {
        $companyId = trim($companyId);
        if ($companyId !== '' && ctype_digit($companyId) && ($b = Bodega::find((int) $companyId))) {
            return $b;
        }
        if ($companyId !== '' && ($b = Bodega::where('BODE_FIREBASEID', $companyId)->first())) {
            return $b;
        }

        return Bodega::count() === 1 ? Bodega::first() : null;
    }

    /** ¿Hay datos de Indega en PostgreSQL para el portal? */
    public static function disponible(?string $companyId): bool
    {
        return static::bodega((string) $companyId) !== null;
    }
}

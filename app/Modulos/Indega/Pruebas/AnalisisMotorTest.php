<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Analisis\Hallazgos;
use App\Modulos\Indega\Backend\Servicios\Analisis\Historial;
use App\Modulos\Indega\Backend\Servicios\Analisis\Motor;
use App\Modulos\Indega\Backend\Servicios\Analisis\Periodo;
use App\Modulos\Indega\Backend\Servicios\Analisis\Reportes;
use PHPUnit\Framework\TestCase;

/**
 * Motor de análisis (port de analitica-core.ts) con datos armados en memoria: periodos, KPIs,
 * filas por armador y familia, score, índice, hallazgos, jornadas y reportes. Sin base de datos.
 * Los valores esperados están calculados a mano con las fórmulas de la spec (sección 0).
 */
class AnalisisMotorTest extends TestCase
{
    private const MIN = 60000;

    /** ms de una hora local de Bogotá («2026-11-24 08:10»). */
    private static function t(string $local): int
    {
        return (new \DateTimeImmutable($local, new \DateTimeZone('America/Bogota')))->getTimestamp() * 1000;
    }

    private static function prod(string $codigo, string $status, int $cantidad, ?string $at = null, array $mas = []): array
    {
        return array_merge(['codigo' => $codigo, 'descripcion' => "Producto {$codigo}", 'cantidad' => $cantidad, 'cantidadReal' => null, 'status' => $status,
            'completedAt' => $at ? self::t($at) : null], $mas);
    }

    private static function marbete(int $id, array $d): array
    {
        $ms = fn ($k) => isset($d[$k]) ? self::t($d[$k]) : null;

        return [
            'id' => $id, 'code' => "M-{$id}", 'zonaCode' => $d['zona'], 'armadorId' => $d['arm'] ?? null, 'armadorName' => $d['nombre'] ?? null,
            'status' => $d['status'], 'camion' => $d['camion'] ?? null, 'ruta' => $d['ruta'] ?? null, 'totalUnits' => $d['und'] ?? 0,
            'createdAt' => $ms('creado'), 'startedAt' => $ms('inicio'), 'claimedAt' => $ms('tomado'), 'finishedAt' => $ms('fin'),
            'durationMs' => isset($d['dur']) ? $d['dur'] * self::MIN : null, 'pauseMs' => ($d['pausa'] ?? 0) * self::MIN, 'pauseCount' => 0,
            'recogidoAt' => $ms('recogido'), 'revisadoAt' => null, 'archived' => $d['archivado'] ?? false, 'archivedAt' => null, 'products' => $d['prods'] ?? [],
        ];
    }

    /** Escenario: 2 armadores, 2 familias (F1 con 120 und/h propias, F2 con la meta general de 60). */
    private function entrada(?array $periodo = null): array
    {
        $m = [
            self::marbete(1, ['zona' => 'F1', 'arm' => 1, 'nombre' => 'Ana', 'status' => 'completed', 'und' => 60, 'camion' => 'C1', 'ruta' => 'R1',
                'creado' => '2026-11-24 08:00', 'inicio' => '2026-11-24 08:10', 'tomado' => '2026-11-24 08:10', 'fin' => '2026-11-24 08:40', 'dur' => 30, 'recogido' => '2026-11-24 08:50',
                'prods' => [self::prod('A1', 'completed', 40, '2026-11-24 08:20'), self::prod('A2', 'completed', 20, '2026-11-24 08:35', ['cantidadReal' => 18])]]),
            self::marbete(2, ['zona' => 'F2', 'arm' => 2, 'nombre' => 'Beto', 'status' => 'completed', 'und' => 30, 'camion' => 'C1',
                'creado' => '2026-11-24 09:00', 'inicio' => '2026-11-24 09:30', 'fin' => '2026-11-24 10:40', 'dur' => 70, 'pausa' => 10,
                'prods' => [self::prod('B1', 'completed', 20, '2026-11-24 10:00'),
                    self::prod('B2', 'incident', 10, '2026-11-24 10:10', ['incidentNote' => 'No hay stock', 'incidentResolvedAt' => self::t('2026-11-24 10:40')])]]),
            self::marbete(3, ['zona' => 'F1', 'arm' => 1, 'nombre' => 'Ana', 'status' => 'completed', 'und' => 40,
                'creado' => '2026-11-25 07:00', 'inicio' => '2026-11-25 07:05', 'fin' => '2026-11-25 07:25', 'dur' => 20,
                'prods' => [self::prod('A1', 'completed', 40, '2026-11-25 07:20')]]),
            self::marbete(4, ['zona' => 'F1', 'arm' => 1, 'nombre' => 'Ana', 'status' => 'active', 'und' => 15, 'camion' => 'C2',
                'creado' => '2026-11-25 07:20', 'inicio' => '2026-11-25 07:30',
                'prods' => [self::prod('A1', 'completed', 10, '2026-11-25 07:40'), self::prod('A3', 'pending', 5)]]),
            self::marbete(5, ['zona' => 'F2', 'status' => 'pending', 'und' => 8, 'camion' => 'C2', 'creado' => '2026-11-25 11:00', 'prods' => [self::prod('B1', 'pending', 8)]]),
            self::marbete(6, ['zona' => 'F2', 'status' => 'cancelled', 'und' => 5, 'creado' => '2026-11-25 12:00', 'prods' => [self::prod('B1', 'pending', 5)]]),
            // Del periodo anterior (22–23 nov), ya archivado.
            self::marbete(7, ['zona' => 'F1', 'arm' => 2, 'nombre' => 'Beto', 'status' => 'completed', 'und' => 30, 'archivado' => true,
                'creado' => '2026-11-23 10:00', 'inicio' => '2026-11-23 10:05', 'fin' => '2026-11-23 10:35', 'dur' => 30,
                'prods' => [self::prod('A1', 'completed', 30, '2026-11-23 10:30')]]),
        ];
        $ahora = self::t('2026-11-26 15:00');

        return [
            'marbetes' => $m,
            'armadores' => [['id' => 1, 'name' => 'Ana', 'color' => '#2563EB', 'costPerHour' => 12000], ['id' => 2, 'name' => 'Beto', 'color' => '#D97706', 'costPerHour' => null]],
            'familias' => [['code' => 'F1', 'name' => 'Familia 1', 'sector' => 'A', 'metaUndHora' => 120], ['code' => 'F2', 'name' => 'Familia 2', 'sector' => 'B', 'metaUndHora' => null]],
            'periodo' => $periodo ?? Periodo::resolver('rango', $ahora, null, [self::t('2026-11-24 13:00'), self::t('2026-11-25 02:00')]),
            'config' => ['metaMin' => 20, 'metaUndHora' => 60, 'costoHoraDefault' => 10000],
            'zona' => 'America/Bogota',
        ];
    }

    // ─── Periodos ───────────────────────────────────────────────────────────

    public function test_periodos_en_hora_de_bogota(): void
    {
        $ahora = self::t('2026-11-26 15:00');
        $hoy = self::t('2026-11-26 00:00');
        $dia = Periodo::DIA;

        $p = Periodo::resolver('hoy', $ahora);
        $this->assertSame([$hoy, $ahora, 'Hoy · 26 nov', true, false], [$p['desde'], $p['hasta'], $p['etiqueta'], $p['porHora'], $p['soloTurno']]);

        $p = Periodo::resolver('ayer', $ahora);
        $this->assertSame([$hoy - $dia, $hoy - 1, 'Ayer · 25 nov'], [$p['desde'], $p['hasta'], $p['etiqueta']]);

        $p = Periodo::resolver('7d', $ahora);
        $this->assertSame([$hoy - 6 * $dia, '20 nov – 26 nov', false], [$p['desde'], $p['etiqueta'], $p['porHora']]);
        $this->assertSame($hoy - 29 * $dia, Periodo::resolver('30d', $ahora)['desde']);
        $this->assertSame($hoy - 89 * $dia, Periodo::resolver('90d', $ahora)['desde']);

        $jornada = self::t('2026-11-25 21:30');
        $p = Periodo::resolver('turno', $ahora, $jornada);
        $this->assertSame([$jornada, $ahora, true, 'Turno actual'], [$p['desde'], $p['hasta'], $p['soloTurno'], $p['etiqueta']]);
        $this->assertSame($hoy, Periodo::resolver('turno', $ahora)['desde']);

        // Rango: de la medianoche de «desde» al final del día de «hasta», sin pasar de ahora.
        $p = Periodo::resolver('rango', $ahora, null, [self::t('2026-11-24 13:00'), self::t('2026-11-25 02:00')]);
        $this->assertSame([self::t('2026-11-24 00:00'), self::t('2026-11-26 00:00') - 1, '24 nov – 25 nov'], [$p['desde'], $p['hasta'], $p['etiqueta']]);
        $p = Periodo::resolver('rango', $ahora, null, [self::t('2026-11-25 00:00'), self::t('2026-11-30 00:00')]);
        $this->assertSame($ahora, $p['hasta']);
        $this->assertSame($hoy - 6 * $dia, Periodo::resolver('rango', $ahora)['desde']);
    }

    public function test_periodo_anterior(): void
    {
        $ahora = self::t('2026-11-26 15:00');
        $dia = Periodo::DIA;
        foreach (['hoy' => 'Ayer a esta misma hora', 'turno' => 'Mismo horario, ayer'] as $id => $etq) {
            $p = Periodo::resolver($id, $ahora, self::t('2026-11-26 06:00'));
            $a = Periodo::anterior($p);
            $this->assertSame([$p['desde'] - $dia, $p['hasta'] - $dia, $etq, 'rango', false], [$a['desde'], $a['hasta'], $a['etiqueta'], $a['id'], $a['soloTurno']]);
        }
        $p = Periodo::resolver('7d', $ahora);
        $a = Periodo::anterior($p);
        $len = $p['hasta'] - $p['desde'] + 1;
        $this->assertSame([$p['desde'] - $len, $p['desde'] - 1], [$a['desde'], $a['hasta']]);

        $p = Periodo::resolver('ayer', $ahora);
        $a = Periodo::anterior($p);
        $this->assertSame([self::t('2026-11-24 00:00'), self::t('2026-11-25 00:00') - 1, '24 nov – 24 nov'], [$a['desde'], $a['hasta'], $a['etiqueta']]);
    }

    // ─── KPIs, índice y filas ───────────────────────────────────────────────

    public function test_kpis_del_periodo(): void
    {
        $k = Motor::analizar($this->entrada())['kpis'];

        $this->assertSame(5, $k['creados']);          // sin el cancelado ni el del 23
        $this->assertSame(3, $k['terminados']);
        $this->assertSame(2, $k['pendientes']);
        $this->assertSame(60, $k['cumplimiento']);
        // Incidencias (7 dic 2026): una incidencia vieja (con hora de completado) cuenta como producto listo.
        $this->assertSame(6, $k['productos']);
        $this->assertSame(138, $k['unidades']);       // por fecha de marcado: 40+18+20+40+10, más los 10 de la incidencia ya completada
        $this->assertSame(1, $k['incidencias']);
        $this->assertSame(0, $k['incidenciasAbiertas']);
        $this->assertSame(16.7, $k['tasaIncidencia']); // 1 de 6 marcados
        $this->assertSame(36.7, $k['minProm']);        // (30+60+20)/3
        $this->assertSame(30.0, $k['minMediana']);
        $this->assertSame(1.8, $k['horasEfectivas']);
        $this->assertSame(70, $k['undHora']);          // 128 und de terminados / 1,83 h
        $this->assertSame(67, $k['enMeta']);           // M1 (30≤30) y M3 (20≤20) sí; M2 (60>30) no
        $this->assertSame(73, $k['rendimiento']);      // 80 esperados / 110 reales
        $this->assertSame(26.7, $k['esperadoProm']);
        $this->assertSame(20000, $k['costo']);         // 0,5 h×12000 + 1 h×10000 + 1/3 h×12000
        $this->assertSame(156.25, $k['costoPorUnidad']);  // 20000 / 128
        $this->assertSame(13.8, $k['esperaProm']);     // 10, 30, 5 y 10 (el activo)
        $this->assertSame(5.0, $k['transicionProm']);  // M3 → M4 de Ana
        $this->assertSame(10.0, $k['recogidaProm']);
        $this->assertSame(30.0, $k['resolucionProm']);
        $this->assertSame([1, 0], [$k['recogidos'], $k['revisados']]);
        $this->assertSame([2, 1], [$k['camiones'], $k['camionesListos']]);
        $this->assertSame([2, 2], [$k['armadoresActivos'], $k['familiasActivas']]);
        $this->assertSame(47, $k['puntos']);
    }

    public function test_indice_y_factores(): void
    {
        $k = Motor::analizar($this->entrada())['kpis'];
        $this->assertSame(67, $k['fTiempo']);
        $this->assertSame(33, $k['fCalidad']);  // 100 − 16,7×4
        $this->assertSame(100, $k['fRitmo']);   // 64/60 topado en 100
        $this->assertSame(61, $k['indice']);    // 60×.35 + 67×.25 + 33×.25 + 100×.15
    }

    public function test_filas_por_armador_y_score(): void
    {
        $a = Motor::analizar($this->entrada());
        [$ana, $beto] = $a['porArmador'];

        $this->assertSame('Ana', $ana['armador']['name']);
        $this->assertSame([2, 98, 4, 118, 25.0, 100, 100, 0, 0, 5.0], [$ana['marbetes'], $ana['unidades'], $ana['productos'], $ana['undHora'], $ana['minProm'],
            $ana['enMeta'], $ana['rendimiento'], $ana['incidencias'], $ana['tasaIncidencia'], $ana['transicionProm']]);
        $this->assertSame(34, $ana['puntos']);                   // 17 + 16 + 1 del activo
        $this->assertSame([0, 1, 0, 0, 0, 1, 0, 0], $ana['serie']);
        $this->assertSame(['productividad' => 100, 'calidad' => 100, 'tiempo' => 100, 'volumen' => 100, 'constancia' => 25], $ana['ejes']);
        $this->assertSame(100, $ana['score']);
        $this->assertSame(1, $ana['tomados']);

        $this->assertSame('Beto', $beto['armador']['name']);
        $this->assertSame([1, 30, 1, 50, 0, 50, 13], [$beto['marbetes'], $beto['unidades'], $beto['incidencias'], $beto['tasaIncidencia'], $beto['enMeta'], $beto['rendimiento'], $beto['puntos']]);
        $this->assertSame(28, $beto['score']);                   // 50×.4 + 0 + 0 + 50×.15 = 27,5 → 28
    }

    public function test_familias_presion_camiones_serie_y_calor(): void
    {
        $a = Motor::analizar($this->entrada());
        [$f2, $f1] = $a['porFamilia'];
        $this->assertSame(['F2', 100, 1, 30.0, 60.0, 50], [$f2['code'], $f2['presion'], $f2['pendientes'], $f2['esperaProm'], $f2['metaUndHora'], $f2['rendimiento']]);
        $this->assertSame(['F1', 42, 8.3, 120.0, ['Ana']], [$f1['code'], $f1['presion'], $f1['esperaProm'], $f1['metaUndHora'], $f1['armadores']]);
        $this->assertSame(['codigo' => 'A1', 'descripcion' => 'Producto A1', 'unidades' => 80], $f1['topSkus'][0]);

        $this->assertSame(['C2', false, 0.0], [$a['camiones'][0]['camion'], $a['camiones'][0]['listo'], (float) $a['camiones'][0]['pct']]);
        $this->assertSame(['C1', true, ['R1']], [$a['camiones'][1]['camion'], $a['camiones'][1]['listo'], $a['camiones'][1]['rutas']]);

        $this->assertFalse($a['porHora']);
        $this->assertCount(2, $a['serie']);
        $this->assertSame(['24 nov', 2, 88, 1, 45.0, 59], [$a['serie'][0]['label'], $a['serie'][0]['terminados'], $a['serie'][0]['unidades'],
            $a['serie'][0]['incidencias'], $a['serie'][0]['minProm'], $a['serie'][0]['undHora']]);
        // 24 nov 2026 es martes (1) y 25, miércoles (2).
        $this->assertSame([1, 1, 1], [$a['calor'][1][8], $a['calor'][1][10], $a['calor'][2][7]]);
        $this->assertSame(['enCola' => 1, 'enCurso' => 1, 'terminados' => 3], $a['estados']);
        $this->assertSame(['A1', 80, 2], [$a['skus'][0]['codigo'], $a['skus'][0]['unidades'], $a['skus'][0]['marbetes']]);
    }

    public function test_turno_filtra_por_no_archivados(): void
    {
        $ahora = self::t('2026-11-26 15:00');
        $k = Motor::analizar($this->entrada(Periodo::resolver('turno', $ahora, self::t('2026-11-26 06:00'))))['kpis'];
        // Todo lo no archivado cuenta aunque sea de otros días; el del 23 (archivado) no.
        $this->assertSame([5, 3, 2], [$k['creados'], $k['terminados'], $k['pendientes']]);
    }

    // ─── Comparación y hallazgos ────────────────────────────────────────────

    public function test_deltas_con_redondeo_de_javascript(): void
    {
        $this->assertSame(['valor' => 10, 'anterior' => 10.25, 'dif' => -0.2, 'pct' => -2.4, 'bueno' => true],
            Hallazgos::delta('minProm', ['minProm' => 10], ['minProm' => 10.25]));
        $this->assertNull(Hallazgos::delta('costo', ['costo' => 5], ['costo' => 3])['bueno']);
        $this->assertNull(Hallazgos::delta('undHora', ['undHora' => 5], ['undHora' => 0])['pct']);
        $this->assertNull(Hallazgos::delta('enMeta', ['enMeta' => null], ['enMeta' => 50])['dif']);

        $c = Motor::analizarConComparacion($this->entrada());
        $this->assertSame(1, $c['anterior']['kpis']['terminados']);
        $this->assertSame(['dif' => 2, 'pct' => 200, 'bueno' => true], array_intersect_key($c['deltas']['terminados'], array_flip(['dif', 'pct', 'bueno'])));
        $this->assertSame([6.7, 22.3, false], [$c['deltas']['minProm']['dif'], $c['deltas']['minProm']['pct'], $c['deltas']['minProm']['bueno']]);
    }

    public function test_hallazgos_en_orden(): void
    {
        $h = Motor::analizarConComparacion($this->entrada())['hallazgos'];
        $this->assertSame([
            ['riesgo', 'Cumplimiento bajo: 60%'],
            ['riesgo', 'Incidencias en 16.7% de los productos'],
            ['atencion', 'Solo 67% dentro de su tiempo esperado'],
            ['atencion', 'Cuello de botella: Familia 2'],
            ['bien', 'Destacado: Ana'],
            ['info', 'Hora pico: martes 8:00'],
        ], array_map(fn ($x) => [$x['tono'], $x['titulo']], $h));
        $this->assertSame('El promedio es 36.7 min por marbete y el esperado según su cantidad es 26.7 min. Rendimiento 73% (100% = al ritmo esperado).', $h[2]['detalle']);
        $this->assertSame('1 pendientes, 30 min de espera en cola, 60 min por marbete.', $h[3]['detalle']);
        $this->assertSame('2 marbetes, 98 unidades, 118 und/h y 0% de incidencias.', $h[4]['detalle']);
    }

    public function test_sin_actividad_y_comparacion_de_volumen(): void
    {
        $e = $this->entrada();
        $e['marbetes'] = [];
        $h = Motor::analizar($e)['hallazgos'];
        $this->assertSame([['tono' => 'info', 'titulo' => 'Sin actividad en el período', 'detalle' => 'No hay marbetes creados ni terminados en estas fechas. Prueba otro período.']], $h);

        // 10 terminados el periodo anterior y 12 ahora: «Volumen +20%».
        $marb = [];
        for ($i = 0; $i < 22; $i++) {
            $dia = $i < 10 ? '2026-11-23' : '2026-11-24';
            $marb[] = self::marbete(100 + $i, ['zona' => 'F1', 'arm' => 1, 'nombre' => 'Ana', 'status' => 'completed', 'und' => 10,
                'creado' => "{$dia} 08:00", 'inicio' => "{$dia} 08:00", 'fin' => "{$dia} 08:05", 'dur' => 5, 'prods' => [self::prod('A1', 'completed', 10, "{$dia} 08:04")]]);
        }
        $e['marbetes'] = $marb;
        $titulos = array_column(Motor::analizarConComparacion($e)['hallazgos'], 'titulo');
        $this->assertContains('Volumen +20%', $titulos);
    }

    // ─── Apoyo: histograma, jornadas, reportes ──────────────────────────────

    public function test_histograma(): void
    {
        $h = Motor::histograma([1, 5, 12, 61, 59.9]);
        $this->assertSame(['0–5', 1], [$h[0]['label'], $h[0]['count']]);
        $this->assertSame([1, 1], [$h[1]['count'], $h[2]['count']]);
        $this->assertSame(['+60', 1], [$h[7]['label'], $h[7]['count']]);
        $this->assertSame(1, $h[6]['count']);
    }

    public function test_jornadas_agrupadas_por_archivado(): void
    {
        $fila = fn ($id, $clave, $ini, $fin, $u, $arm) => ['id' => $id, 'clave' => $clave, 'archived' => $clave !== 'actual', 'startedAt' => self::t($ini),
            'finishedAt' => self::t($fin), 'durationMs' => 30 * self::MIN, 'pauseMs' => 0, 'unidades' => $u, 'incidencias' => 0, 'armadorName' => $arm, 'zonaCode' => 'F1'];
        $j = Historial::agrupar([
            $fila(1, 'x1', '2026-11-24 08:00', '2026-11-24 08:30', 60, 'Ana'),
            $fila(2, 'x1', '2026-11-24 09:00', '2026-11-24 09:30', 30, 'Beto'),
            $fila(3, 'actual', '2026-11-26 08:00', '2026-11-26 08:30', 10, 'Ana'),
        ]);
        $this->assertSame(['actual', 'x1'], array_column($j, 'clave'));
        $this->assertSame('Jornada en curso', $j[0]['etiqueta']);
        $this->assertSame(['mar, 24 nov', 2, 90, 90, 30.0], [$j[1]['etiqueta'], $j[1]['marbetes'], $j[1]['unidades'], $j[1]['undHora'], $j[1]['minProm']]);
        $this->assertSame(['nombre' => 'Ana', 'marbetes' => 1, 'unidades' => 60], $j[1]['equipo'][0]);
        $this->assertSame([0, 0, 0, 0, 1, 0, 0, 0, 0, 0, 0, 1], $j[1]['serie']); // 08:30 y 09:30 en una jornada de 08:00 a 09:30
    }

    public function test_reporte_ejecutivo_y_tablas(): void
    {
        $r = Reportes::construir('ejecutivo', null, $this->entrada(), ['empresa' => 'INDEGA', 'ahora' => self::t('2026-11-26 15:00')]);
        $this->assertSame('riesgo', $r['veredicto']['tono']);
        $this->assertSame('Crítico', Reportes::estadoIndice(54));
        $this->assertSame('61', $r['estrella']['valor']);
        $this->assertCount(3, $r['claves']);
        $this->assertCount(13, $r['comparativo']);
        $this->assertSame(['#', 'Armador', 'Score', 'Marbetes', 'Unidades', 'Und/h', 'Min/marbete', '% en meta', '% incid.'], $r['tablas'][0]['columnas']);
        $this->assertSame([1, 'Ana', 100, 2, 98, 118, 25.0, 100, 0], $r['tablas'][0]['filas'][0]);
        $this->assertSame(['Alta', 'Inmediato', 'Supervisor de turno'], [$r['plan'][0]['prioridad'], $r['plan'][0]['plazo'], $r['plan'][0]['responsable']]);
        $this->assertSame('Inventario / supervisor', $r['plan'][1]['responsable']);
        $this->assertSame('Faltante', Reportes::causa('No hay stock'));
        $this->assertSame('Sin detalle', Reportes::causa(''));

        $ind = Reportes::construir('armador', '2', $this->entrada(), ['empresa' => 'INDEGA']);
        $this->assertSame([2, 2, 28], [$ind['extras']['posicion'], $ind['extras']['totalEquipo'], $ind['extras']['score']]);
        $this->assertSame(['Fecha', 'Familia', 'SKU', 'Nota', 'Estado'], $ind['tablas'][0]['columnas']);
        $this->assertSame(1, $ind['analisis']['actual']['kpis']['terminados']);

        $inc = Reportes::construir('incidencias', null, $this->entrada(), ['empresa' => 'INDEGA']);
        $this->assertSame(['Reportada', 'Familia', 'Marbete', 'Armador', 'SKU', 'Nota', 'Estado', 'Min. resolución'], $inc['tablas'][0]['columnas']);
        $this->assertSame(['Familia 2', 'M-2', 'Beto', 'B2 Producto B2', 'No hay stock', 'Resuelta', 30], array_slice($inc['tablas'][0]['filas'][0], 1));
        $this->assertSame(['Camión', 'Rutas', 'Avance %', 'Pallets', 'Recogidos', 'Último terminado'], $inc['tablas'][1]['columnas']);
        $this->assertSame([['causa' => 'Faltante', 'n' => 1]], $inc['extras']['causas']);
    }
}

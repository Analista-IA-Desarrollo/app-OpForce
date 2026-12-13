<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;
use App\Modulos\Tic\Backend\Catalogos\KpiCatalogo;
use DateTimeImmutable;

/**
 * Motor de los 14 indicadores (§3.3, gs:3869-4300). Puro: recibe los datos con los nombres de campo del original.
 *
 * $datos = [
 *   'casos', 'proyectos', 'tareas', 'mant' (Mantenimientos), 'inv' (Inventario),
 *   'rondas' (EncRondas), 'respuestas' (EncRespuestas),
 *   'usuarios'    => correo => ['Nombre', 'Rol', 'CostoHora']  (solo activos),
 *   'reabiertos'  => ID del caso => número de comentarios «Reabierto:»,
 *   'presupuesto' => ['anio', 'empresas' => [...PresupuestoServicio::leerPestana], 'facturas' => [...]] o null,
 *   'fotos'       => "id|alcance|yyyy-MM" => ['Resultado','Numerador','Denominador'] (TIC_KPI_HISTORIAL),
 *   'hoy' => 'Y-m-d', 'ahora' => DateTimeImmutable,
 * ]
 * Cada cálculo devuelve ['valor', 'num', 'den', 'texto', 'filas' (con 'ok'), 'notas', 'extra'].
 *
 * Corrección sobre el original (§0 hallazgo 14): el KPI «sistemas» toma las rondas cuyo Ym cae dentro del
 * trimestre, no solo las del primer mes (gs:4001).
 */
class KpiMotorServicio
{
    public const MANT_TIPOS = ['Portátil', 'Equipo de mesa', 'Servidor', 'Router'];

    protected array $cfg;

    protected array $d;

    protected string $hoy;

    protected DateTimeImmutable $ahora;

    protected ?array $hrs = null;

    protected array $alcances = [];

    protected RoiServicio $roi;

    public function __construct(protected CalendarioLaboralServicio $cal, array $cfg, array $datos)
    {
        $this->cfg = $cfg + ConfiguracionPorDefecto::VALORES;
        $this->d = $datos + ['casos' => [], 'proyectos' => [], 'tareas' => [], 'mant' => [], 'inv' => [], 'rondas' => [], 'respuestas' => [], 'usuarios' => [], 'reabiertos' => [], 'presupuesto' => null, 'fotos' => []];
        $this->ahora = $datos['ahora'] ?? Fecha::ahora();
        $this->hoy = $datos['hoy'] ?? $this->ahora->format('Y-m-d');
        $tarifas = [];
        foreach ($this->d['usuarios'] as $correo => $u) {
            $tarifas[mb_strtolower($correo)] = (float) ($u['CostoHora'] ?? 0);
        }
        $this->roi = new RoiServicio($this->cfg, $tarifas);
    }

    public function roi(): RoiServicio
    {
        return $this->roi;
    }

    /* ------------------------------------------------------------ periodos */

    /** kpiPeriodo_ (gs:3869). */
    public static function periodo(string $ym, int $step): array
    {
        $a = (int) substr($ym, 0, 4);
        $m = (int) substr($ym, 5, 2);
        $ini = intdiv($m - 1, $step) * $step + 1;
        $fin = $ini + $step - 1;
        $ult = (int) (new DateTimeImmutable(sprintf('%04d-%02d-01', $a, $fin)))->format('t');
        $et = $step === 1 ? Fecha::MESES[$m - 1].' '.$a : ($step === 3 ? 'T'.(intdiv($m - 1, 3) + 1).' '.$a : 'S'.($m <= 6 ? 1 : 2).' '.$a);

        return ['desde' => sprintf('%04d-%02d-01', $a, $ini), 'hasta' => sprintf('%04d-%02d-%02d', $a, $fin, $ult), 'etiqueta' => $et, 'ym' => sprintf('%04d-%02d', $a, $ini), 'mFin' => $fin, 'step' => $step];
    }

    public static function periodoAntes(array $per, int $k): array
    {
        return self::periodo(Fecha::sumarMesesYm($per['ym'], -$per['step'] * $k), $per['step']);
    }

    /** dentro_: compara los primeros 10 caracteres. */
    public static function dentro(array $per, mixed $fecha): bool
    {
        $s = Fecha::dia($fecha);

        return $s !== '' && $s >= $per['desde'] && $s <= $per['hasta'];
    }

    /* ----------------------------------------------------------- utilidades */

    protected static function r2(float $n): float
    {
        return round($n * 100) / 100;
    }

    protected static function pct(float $num, float $den): ?float
    {
        return $den > 0 ? self::r2($num / $den * 100) : null;
    }

    protected static function r(?float $v, $num, $den, string $texto = '', array $filas = [], array $notas = [], array $extra = []): array
    {
        return ['valor' => $v, 'num' => $num, 'den' => $den, 'texto' => $texto, 'filas' => $filas, 'notas' => $notas, 'extra' => $extra];
    }

    protected function alcance(string $emp): array
    {
        if (isset($this->alcances[$emp])) {
            return $this->alcances[$emp];
        }
        $f = fn ($r) => $emp === 'consolidado' || ($r['Empresa'] ?? '') === $emp;

        return $this->alcances[$emp] = [
            'casos' => array_values(array_filter($this->d['casos'], $f)), 'proyectos' => array_values(array_filter($this->d['proyectos'], $f)),
            'tareas' => array_values(array_filter($this->d['tareas'], $f)), 'mant' => array_values(array_filter($this->d['mant'], $f)), 'inv' => array_values(array_filter($this->d['inv'], $f)),
        ];
    }

    /** Horas automáticas (se calculan una sola vez). */
    public function horas(): array
    {
        if ($this->hrs === null) {
            $costo = [];
            foreach ($this->d['usuarios'] as $correo => $u) {
                $costo[mb_strtolower($correo)] = (float) ($u['CostoHora'] ?? 0);
            }
            $this->hrs = (new HorasAutomaticasServicio($this->cfg))->calcular($this->d['casos'], $this->d['tareas'], $costo, $this->hoy);
        }

        return $this->hrs;
    }

    /* ------------------------------------------------------------ cálculos */

    /** KPI 1 · respuesta (kpi1_): casos creados en el periodo con primera respuesta; sin límite = a tiempo. */
    protected function kpiRespuesta(array $S, array $per): array
    {
        $num = 0;
        $filas = [];
        foreach ($S['casos'] as $c) {
            if (! self::dentro($per, $c['Creado'] ?? '') || empty($c['PrimeraRespuesta'])) {
                continue;
            }
            $ok = LimitesSlaServicio::dentroSinLimiteCuenta($c['PrimeraRespuesta'], $c['LimiteRespuesta'] ?? null);
            $num += $ok ? 1 : 0;
            $filas[] = ['ID' => $c['ID'], 'ok' => $ok];
        }
        $sin = count(array_filter($S['casos'], fn ($c) => self::dentro($per, $c['Creado'] ?? '') && empty($c['PrimeraRespuesta'])));
        $n = count($filas);
        $v = self::pct($num, $n);

        return self::r($v, $num, $n, $n ? "$num ÷ $n × 100" : 'No hubo casos con primera respuesta en el periodo.', $filas, $sin ? [$sin.' caso(s) del periodo siguen sin primera respuesta y no entran todavía.'] : []);
    }

    /** KPI 2 · solución (kpi2_): promedio de objetivo/real × 100 (sin tope) de los resueltos del periodo. */
    protected function kpiSolucion(array $S, array $per): array
    {
        $obj = (float) $this->cfg['kpi_horas_solucion'] > 0 ? (float) $this->cfg['kpi_horas_solucion'] : 2.0;
        $piso = ((float) $this->cfg['kpi_min_solucion'] > 0 ? (float) $this->cfg['kpi_min_solucion'] : 15.0) / 60;
        $suma = 0.0;
        $dentroObj = 0;
        $filas = [];
        $porTec = [];
        foreach ($S['casos'] as $c) {
            if (empty($c['Resuelto']) || ! self::dentro($per, $c['Resuelto'])) {
                continue;
            }
            $ini = Fecha::leer($c['Inicio'] ?? null) ?? Fecha::leer($c['Asignado'] ?? null) ?? Fecha::leer($c['Creado'] ?? null);
            $fin = Fecha::leer($c['Resuelto']);
            $real = max($piso, $ini && $fin ? $this->cal->horasLaborales($ini, $fin) : 0);
            $pct = $obj / $real * 100;
            $ok = $pct >= 100;
            $suma += $pct;
            $dentroObj += $ok ? 1 : 0;
            $em = mb_strtolower((string) ($c['Responsable'] ?? ''));
            $tec = $em !== '' ? ($this->d['usuarios'][$em]['Nombre'] ?? $c['Responsable']) : 'Sin técnico asignado';
            $porTec[$tec] ??= ['tecnico' => $tec, 'n' => 0, 'suma' => 0.0, 'horas' => 0.0, 'dentro' => 0];
            $porTec[$tec]['n']++;
            $porTec[$tec]['suma'] += $pct;
            $porTec[$tec]['horas'] += $real;
            $porTec[$tec]['dentro'] += $ok ? 1 : 0;
            $filas[] = ['ID' => $c['ID'], 'horas' => $real, 'pct' => $pct, 'ok' => $ok, 'tecnico' => $tec];
        }
        $n = count($filas);
        $v = $n ? self::r2($suma / $n) : null;
        $tecnicos = array_values(array_map(fn ($t) => ['tecnico' => $t['tecnico'], 'n' => $t['n'], 'promedio' => self::r2($t['suma'] / $t['n']), 'horasProm' => self::r2($t['horas'] / $t['n']), 'horasTotal' => self::r2($t['horas']), 'dentro' => $t['dentro']], $porTec));
        usort($tecnicos, fn ($a, $b) => $b['n'] <=> $a['n']);
        $notas = $n ? ["Tiempo objetivo: $obj h laborales por caso. $dentroObj de $n casos se resolvieron dentro de ese tiempo."] : [];

        return self::r($v, self::r2($suma), $n, $n ? Texto::num($suma, 0)." ÷ $n casos" : 'No hubo casos resueltos en el periodo.', $filas, $notas, ['tecnicos' => $tecnicos, 'objetivoH' => $obj]);
    }

    /** KPI 3 · satisfacción (kpi3_): promedio de Calificacion > 0 con Cerrado||Resuelto en el periodo. */
    protected function kpiSatisfaccion(array $S, array $per): array
    {
        $fe = fn ($c) => ($c['Cerrado'] ?? '') ?: ($c['Resuelto'] ?? '');
        $suma = 0.0;
        $filas = [];
        foreach ($S['casos'] as $c) {
            $cal = (float) ($c['Calificacion'] ?? 0);
            if ($cal > 0 && self::dentro($per, $fe($c))) {
                $suma += $cal;
                $filas[] = ['ID' => $c['ID'], 'valor' => $cal, 'ok' => $cal >= 4];
            }
        }
        $cerr = count(array_filter($S['casos'], fn ($c) => ($c['Estado'] ?? '') === 'Cerrado' && self::dentro($per, $fe($c))));
        $n = count($filas);
        $v = $n ? self::r2($suma / $n) : null;
        $part = $cerr ? (int) round($n / $cerr * 100) : null;
        $notas = $part !== null ? ["Calificaron $n de $cerr casos cerrados ($part %).".($part < 50 ? ' Respondió menos de la mitad: el promedio dice poco.' : '')] : [];

        return self::r($v, $suma, $n, $n ? Texto::num($suma, 0)." ÷ $n" : 'Nadie ha calificado casos en el periodo.', $filas, $notas, ['participacion' => $part]);
    }

    /** KPI 4 · reincidencia (kpi4_). */
    protected function kpiReincidencia(array $S, array $per): array
    {
        $porId = array_column($this->d['casos'], null, 'ID');
        $rein = new ReincidenciaServicio((int) ((float) $this->cfg['kpi_reinc_dias'] ?: 30));
        $num = 0;
        $filas = [];
        foreach ($S['casos'] as $c) {
            if (empty($c['Resuelto']) || ! self::dentro($per, $c['Resuelto'])) {
                continue;
            }
            $rel = ! empty($c['CasoRelacionado']) ? ($porId[trim((string) $c['CasoRelacionado'])] ?? null) : null;
            $motivo = $rein->motivo($c, $rel);
            $num += $motivo ? 1 : 0;
            $filas[] = ['ID' => $c['ID'], 'motivo' => $motivo, 'ok' => $motivo === ''];
        }
        $n = count($filas);

        return self::r(self::pct($num, $n), $num, $n, $n ? "$num ÷ $n × 100" : 'No hubo casos resueltos en el periodo.', $filas, [], ['invertido' => true]);
    }

    /** KPI 5 · sistemas (kpi5_): rondas Normal del trimestre; promedio ponderado de calificaciones numéricas. */
    protected function kpiSistemas(array $S, array $per, string $emp): array
    {
        $ids = [];
        $sis = [];
        foreach ($this->d['rondas'] as $r) {
            if (($r['Tipo'] ?? '') === 'Normal' && self::dentro($per, ((string) ($r['Ym'] ?? '')).'-01')) {
                $ids[$r['ID']] = true;
                foreach (EncuestaServicio::sistemas($r['Sistemas'] ?? null) as $x) {
                    $sis[] = $x;
                }
            }
        }
        if (! $ids) {
            return self::r(null, null, null, 'Todavía no se ha enviado la encuesta de '.$per['etiqueta'].'.', [], [], ['encuestados' => 0, 'invitados' => 0]);
        }
        $resp = array_values(array_filter($this->d['respuestas'], fn ($x) => isset($ids[$x['Ronda'] ?? '']) && ($emp === 'consolidado' || ($x['Empresa'] ?? '') === $emp)));
        $rs = EncuestaServicio::resumen($resp, array_values(array_unique($sis)));
        $meta = (float) $this->cfg['kpi_meta_22'] ?: 4.5;
        $filas = array_map(fn ($x) => ['ID' => $x['sistema'], 'valor' => $x['promedio'], 'ok' => $x['promedio'] === null || $x['promedio'] >= $meta], $rs['sistemas']);

        return self::r($rs['promedio'], $rs['suma'], $rs['calificaciones'], $rs['promedio'] === null ? 'Nadie ha respondido todavía la encuesta de '.$per['etiqueta'].'.' : Texto::num($rs['suma'], 0).' ÷ '.$rs['calificaciones'].' calificaciones', $filas, [],
            ['encuestados' => $rs['respondieron'], 'invitados' => $rs['invitados'], 'participacion' => $rs['participacion']]);
    }

    /** KPI 6 · proyectos en fecha (kpi6_): contra la fecha compromiso ORIGINAL. */
    protected function kpiProyectosFecha(array $S, array $per): array
    {
        $num = 0;
        $sinF = 0;
        $filas = [];
        foreach ($S['proyectos'] as $p) {
            if (($p['Estado'] ?? '') !== 'Completado' || ! self::dentro($per, $p['Cierre'] ?? '')) {
                continue;
            }
            $lim = Fecha::dia(($p['CompromisoOrig'] ?? '') ?: ($p['Compromiso'] ?? ''));
            if ($lim === '') {
                $sinF++;

                continue;
            }
            $ok = Fecha::dia($p['Cierre']) <= $lim;
            $num += $ok ? 1 : 0;
            $filas[] = ['ID' => $p['ID'], 'ok' => $ok];
        }
        $n = count($filas);

        return self::r(self::pct($num, $n), $num, $n, $n ? "$num ÷ $n × 100" : 'No se completaron proyectos con fecha compromiso en el periodo.', $filas, $sinF ? [$sinF.' proyecto(s) terminados sin fecha compromiso: no se pueden medir.'] : []);
    }

    /** KPI 7 · desviación (kpi7_): (Σ real − Σ est) / Σ est × 100 de los completados con horas estimadas. */
    protected function kpiDesviacion(array $S, array $per): array
    {
        $hrs = HorasAutomaticasServicio::totalPor($this->horas(), 'ProyectoID');
        $estP = [];
        foreach ($this->d['tareas'] as $t) {
            $k = (string) ($t['ProyectoID'] ?? '');
            $estP[$k] = ($estP[$k] ?? 0) + (float) ($t['HorasEst'] ?? 0);
        }
        $est = 0.0;
        $real = 0.0;
        $sin = 0;
        $filas = [];
        $meta = (float) $this->cfg['kpi_meta_7'] ?: 15;
        foreach ($S['proyectos'] as $p) {
            if (($p['Estado'] ?? '') !== 'Completado' || ! self::dentro($per, $p['Cierre'] ?? '')) {
                continue;
            }
            $e = $estP[$p['ID']] ?? 0;
            if (! ($e > 0)) {
                $sin++;

                continue;
            }
            $r = round(($hrs[$p['ID']] ?? 0) * 10) / 10;
            $est += $e;
            $real += $r;
            $dv = self::r2(($r - $e) / $e * 100);
            $filas[] = ['ID' => $p['ID'], 'estimadas' => $e, 'reales' => $r, 'valor' => $dv, 'ok' => abs($dv) <= $meta];
        }
        $v = $est > 0 ? self::r2(($real - $est) / $est * 100) : null;

        return self::r($v, $real, $est, $est > 0 ? '('.Texto::num($real, 1).' − '.Texto::num($est, 1).') ÷ '.Texto::num($est, 1).' × 100' : 'No se completaron proyectos con horas estimadas en el periodo.', $filas, $sin ? [$sin.' proyecto(s) terminados sin horas estimadas: no se cuentan.'] : []);
    }

    /** KPI 8 · reapertura (kpi10_): max(Reaperturas, comentarios «Reabierto:») > 0. */
    protected function kpiReapertura(array $S, array $per): array
    {
        $num = 0;
        $filas = [];
        foreach ($S['casos'] as $c) {
            if (empty($c['Resuelto']) || ! self::dentro($per, $c['Resuelto'])) {
                continue;
            }
            $n = ReincidenciaServicio::reaperturas((int) ($c['Reaperturas'] ?? 0), (int) ($this->d['reabiertos'][$c['ID']] ?? 0));
            $num += $n > 0 ? 1 : 0;
            $filas[] = ['ID' => $c['ID'], 'reaperturas' => $n, 'ok' => $n === 0];
        }
        $t = count($filas);

        return self::r(self::pct($num, $t), $num, $t, $t ? "$num ÷ $t × 100" : 'No hubo casos resueltos en el periodo.', $filas);
    }

    /** KPI 9 · tareas (kpi12_): hechas en el periodo con compromiso, Cierre ≤ Compromiso. */
    protected function kpiTareas(array $S, array $per): array
    {
        $conF = 0;
        $num = 0;
        $filas = [];
        $hechas = 0;
        foreach ($S['tareas'] as $t) {
            if (($t['Estado'] ?? '') !== 'Hecha' || ! self::dentro($per, $t['Cierre'] ?? '')) {
                continue;
            }
            $hechas++;
            $tiene = ! empty($t['Compromiso']);
            $ok = $tiene ? Fecha::dia($t['Cierre']) <= Fecha::dia($t['Compromiso']) : true;
            if ($tiene) {
                $conF++;
                $num += $ok ? 1 : 0;
            }
            $filas[] = ['ID' => $t['ID'], 'ok' => $ok];
        }

        return self::r(self::pct($num, $conF), $num, $conF, $conF ? "$num ÷ $conF × 100 · tareas hechas en el periodo: $hechas" : "Tareas hechas en el periodo: $hechas (ninguna con fecha compromiso).", $filas, [], ['hechas' => $hechas]);
    }

    /** KPI 10 · retorno (kpi14_): Σ inversión / Σ neto mensual de los proyectos medibles no cancelados. */
    protected function kpiRetorno(array $S): array
    {
        $sumC = 0.0;
        $sumB = 0.0;
        $filas = [];
        $lim = (float) $this->cfg['kpi_meta_14'] ?: 12;
        foreach ($S['proyectos'] as $p) {
            if (($p['Estado'] ?? '') === 'Cancelado') {
                continue;
            }
            $r = $this->roi->roiProyecto($p, $this->horas(), $this->d['tareas']);
            if (! $r['obligatorio'] && ! in_array($r['decision'], ['Falta el beneficio mensual', 'Falta el costo'], true) && $r['meses'] !== null) {
                $sumC += $r['inversion'];
                $sumB += $r['netoMensual'];
            }
            $filas[] = ['ID' => $p['ID'], 'valor' => $r['meses'], 'decision' => $r['decision'], 'ok' => $r['obligatorio'] || ($r['meses'] !== null && $r['meses'] <= $lim)];
        }
        $v = $sumB > 0 ? self::r2($sumC / $sumB) : null;

        return self::r($v, $sumC, $sumB, $v !== null ? Texto::dinero($sumC).' ÷ '.Texto::dinero($sumB) : 'Ningún proyecto tiene todavía costo y beneficio mensual.', $filas, [], ['medidos' => count(array_filter($filas, fn ($f) => $f['valor'] !== null))]);
    }

    /** KPI 11 · horas ahorradas (kpi15_): acumulado de los completados con Cierre ≤ fin del periodo. */
    protected function kpiHorasAhorradas(array $S, array $per): array
    {
        $horas = 0.0;
        $filas = [];
        foreach ($S['proyectos'] as $p) {
            if (($p['Estado'] ?? '') !== 'Completado' || empty($p['Cierre']) || Fecha::dia($p['Cierre']) > $per['hasta']) {
                continue;
            }
            $h = (float) ($p['MinutosTarea'] ?? 0) * (float) ($p['VecesMes'] ?? 0) / 60;
            if (! ($h > 0)) {
                continue;
            }
            $horas += $h;
            $filas[] = ['ID' => $p['ID'], 'valor' => $h, 'ok' => true];
        }
        $v = $horas > 0 ? self::r2($horas) : ($filas ? 0.0 : null);

        return self::r($v, $horas, null, $filas ? implode(' + ', array_map(fn ($f) => Texto::num($f['valor'], 1), $filas)) : 'Ninguna automatización entregada tiene llenos los minutos y las veces al mes.', $filas, [], ['valorPesos' => $horas * $this->roi->tarifaPromedio()]);
    }

    /** KPI 12 · mantenimiento (kpi16_): programados en el periodo, hechos ≤ fin del periodo. */
    protected function kpiMantenimiento(array $S, array $per): array
    {
        $num = 0;
        $filas = [];
        foreach ($S['mant'] as $m) {
            if (! self::dentro($per, $m['Programada'] ?? '')) {
                continue;
            }
            $ok = ! empty($m['Hecha']) && Fecha::dia($m['Hecha']) <= $per['hasta'];
            $num += $ok ? 1 : 0;
            $filas[] = ['ID' => $m['ID'], 'ok' => $ok];
        }
        $n = count($filas);
        $abiertos = [];
        foreach ($this->d['mant'] as $m) {
            if (empty($m['Hecha'])) {
                $abiertos[$m['EquipoID'] ?? ''] = true;
            }
        }
        $sinPlan = count(array_filter($S['inv'], fn ($e) => ($e['Estado'] ?? '') === 'Activo' && in_array($e['Tipo'] ?? '', self::MANT_TIPOS, true) && ! isset($abiertos[$e['ID']])));

        return self::r(self::pct($num, $n), $num, $n, $n ? "$num ÷ $n × 100" : 'No había mantenimientos programados para el periodo.', $filas, $sinPlan ? [$sinPlan.' equipo(s) activos no tienen mantenimiento programado.'] : []);
    }

    /** KPI 13 · vida útil (kpi17_): portátiles y de mesa activos con edad ≥ vida útil / los que tienen fecha. */
    protected function kpiVidaUtil(array $S): array
    {
        $vida = (float) $this->cfg['inv_vida_util_anios'] ?: 5;
        $conF = 0;
        $sinF = 0;
        $venc = 0;
        $filas = [];
        foreach ($S['inv'] as $e) {
            if (($e['Estado'] ?? '') !== 'Activo' || ! in_array($e['Tipo'] ?? '', ['Portátil', 'Equipo de mesa'], true)) {
                continue;
            }
            $a = Fecha::anios(($e['FechaFactura'] ?? '') ?: ($e['FechaIngreso'] ?? ''), $this->hoy);
            if ($a === null) {
                $sinF++;

                continue;
            }
            $conF++;
            if ($a >= $vida) {
                $venc++;
                $filas[] = ['ID' => $e['ID'], 'anios' => $a, 'ok' => false];
            }
        }

        return self::r(self::pct($venc, $conF), $venc, $conF, $conF ? "$venc ÷ $conF × 100 (vida útil: $vida años)" : 'Ningún equipo activo tiene fecha de compra o ingreso.', $filas, $sinF ? [$sinF.' equipo(s) activos sin fecha de compra ni de ingreso: no se pueden medir.'] : [], ['foto' => true]);
    }

    /** KPI 14 · presupuesto (kpi19_): ejecutado acumulado / presupuesto anual × 100 frente al avance del año. */
    protected function kpiPresupuesto(array $per, string $emp): array
    {
        $P = $this->d['presupuesto'];
        if (! $P || empty($P['empresas'])) {
            return self::r(null, 0, 0, 'Falta cargar el presupuesto del año.');
        }
        if ((int) substr($per['hasta'], 0, 4) !== (int) $P['anio']) {
            return self::r(null, 0, 0, 'El presupuesto cargado es del año '.$P['anio'].'.');
        }
        $m = $per['mFin'];
        $Z = PresupuestoServicio::ceros();
        $norm = fn ($s) => trim(preg_replace('/\s+/', ' ', mb_strtolower(Texto::sinTildes((string) $s))));
        $pres = $Z;
        $ejec = $Z;
        $porEmp = [];
        $conFac = false;
        $facs = array_values(array_filter($P['facturas'] ?? [], fn ($f) => substr((string) $f['Fecha'], 0, 4) === (string) $P['anio']));
        $sinRev = count(array_filter($facs, fn ($f) => $f['Estado'] === 'Por revisar'));
        $sinCls = count(array_filter($facs, fn ($f) => $f['Estado'] === 'Por clasificar'));
        $facs = array_values(array_filter($facs, fn ($f) => $f['Estado'] === 'Procesada'));
        $primera = $P['empresas'][0] ?? null;
        foreach ($P['empresas'] as $E) {
            if ($emp !== 'consolidado' && $E['empresa'] !== $emp) {
                continue;
            }
            $pm = $Z;
            $em = $Z;
            $n = $E['nomina'];
            foreach (['salarios', 'auxilios', 'bonifPrest', 'bonifNoPrest', 'segSocial', 'prestaciones'] as $k) {
                for ($q = 0; $q < 12; $q++) {
                    $pm[$q] += $n[$k][$q] ?? 0;
                    $em[$q] += $n[$k][$q] ?? 0;
                }
            }
            $F = array_values(array_filter($facs, fn ($f) => $f['Compania'] === $E['empresa'] || ($f['Compania'] === '' && $emp === 'consolidado' && $E === $primera)));
            $primero = $F ? min(array_map(fn ($f) => (int) substr($f['Fecha'], 5, 2), $F)) : 13;
            $conFac = $conFac || (bool) $F;
            $mapa = [];
            foreach ($E['gastos'] as $g) {
                $k = $norm($g['categoria'] ?: 'Otros');
                $mapa[$k] ??= ['p' => $Z, 'e' => $Z];
                for ($q = 0; $q < 12; $q++) {
                    $mapa[$k]['p'][$q] += $g['meses'][$q] ?? 0;
                    $mapa[$k]['e'][$q] += $q + 1 < $primero ? ($g['meses'][$q] ?? 0) : 0;
                }
            }
            foreach ($F as $f) {
                $q = (int) substr($f['Fecha'], 5, 2) - 1;
                $k = $f['Categoria'] !== '' ? $norm($f['Categoria']) : '';
                if ($k === '' || ! isset($mapa[$k])) {
                    $k = '#'.($f['Categoria'] !== '' ? $f['Categoria'].' (fuera de presupuesto)' : 'Sin clasificar');
                    $mapa[$k] ??= ['p' => $Z, 'e' => $Z];
                }
                $mapa[$k]['e'][$q] += (float) $f['Total'];
            }
            foreach ($mapa as $c) {
                for ($q = 0; $q < 12; $q++) {
                    $pm[$q] += $c['p'][$q];
                    $em[$q] += $c['e'][$q];
                }
            }
            for ($q = 0; $q < 12; $q++) {
                $pres[$q] += $pm[$q];
                $ejec[$q] += $em[$q];
            }
            $a = array_sum($pm);
            $c2 = array_sum(array_slice($em, 0, $m));
            $porEmp[] = ['empresa' => $E['empresa'], 'anual' => $a, 'acum' => $c2, 'saldo' => $a - $c2, 'pct' => $a ? self::r2($c2 / $a * 100) : null];
        }
        $anual = array_sum($pres);
        $acum = array_sum(array_slice($ejec, 0, $m));
        if (! ($anual > 0)) {
            return self::r(null, 0, 0, 'El presupuesto no trae valores para este año.');
        }
        $v = self::r2($acum / $anual * 100);
        $avance = self::r2($m / 12 * 100);
        $notas = [];
        if ($sinCls) {
            $notas[] = "Facturas de proveedores sin clasificar (todavía no suman): $sinCls.";
        }
        if ($sinRev) {
            $notas[] = "Facturas que no se pudieron leer y no suman todavía: $sinRev.";
        }

        return self::r($v, $acum, $anual, Texto::dinero($acum).' ÷ '.Texto::dinero($anual).' × 100 · año transcurrido: '.Texto::num($avance, 1).' %', [], $notas,
            ['avance' => $avance, 'conFacturas' => $conFac, 'porEmpresa' => $porEmp, 'mensualPresupuesto' => $pres, 'mensualEjecutado' => $ejec]);
    }

    /* ------------------------------------------------- cálculo, meta, semáforo */

    /** Calcula un KPI para un mes (ym) y un alcance ('consolidado' o compañía). Los de «foto» del pasado se leen del historial. */
    public function calcular(string $id, string $ym, string $emp = 'consolidado'): array
    {
        $d = KpiCatalogo::def($id) ?? throw new \InvalidArgumentException("Indicador desconocido: $id");
        $per = $d['freq'] === 'Por proyecto' ? self::periodo(substr($this->hoy, 0, 7), 1) : self::periodo($ym, $d['step']);
        if (! empty($d['foto']) && ! ($per['desde'] <= $this->hoy && $this->hoy <= $per['hasta'])) {
            $h = $this->d['fotos'][$id.'|'.$emp.'|'.$per['ym']] ?? $this->d['fotos'][$id.'|'.$emp.'|'.substr($per['hasta'], 0, 7)] ?? null;
            $r = $h ? self::r((float) $h['Resultado'], $h['Numerador'], $h['Denominador'], 'Foto guardada', [], [], ['foto' => true])
                : self::r(null, null, null, 'No hay foto guardada de este periodo.', [], [], ['sinFoto' => true]);
        } else {
            $S = $this->alcance($emp);
            $r = match ($id) {
                'respuesta' => $this->kpiRespuesta($S, $per),
                'solucion' => $this->kpiSolucion($S, $per),
                'satisfaccion' => $this->kpiSatisfaccion($S, $per),
                'reincidencia' => $this->kpiReincidencia($S, $per),
                'sistemas' => $this->kpiSistemas($S, $per, $emp),
                'proyectos_fecha' => $this->kpiProyectosFecha($S, $per),
                'desviacion' => $this->kpiDesviacion($S, $per),
                'reapertura' => $this->kpiReapertura($S, $per),
                'tareas' => $this->kpiTareas($S, $per),
                'retorno' => $this->kpiRetorno($S),
                'horas_ahorradas' => $this->kpiHorasAhorradas($S, $per),
                'mantenimiento' => $this->kpiMantenimiento($S, $per),
                'vida_util' => $this->kpiVidaUtil($S),
                'presupuesto' => $this->kpiPresupuesto($per, $emp),
            };
        }
        $r['periodo'] = $per;
        $r['noAplica'] = $this->noAplica($id, $emp);
        $r['estado'] = $r['noAplica'] ? 'na' : $this->estado($d, $r['valor'], $r['extra']);
        $r['meta'] = $this->meta($d);

        return $r;
    }

    /** Todos los KPI de un mes y alcance: id => resultado. */
    public function todos(string $ym, string $emp = 'consolidado', bool $restringidos = true): array
    {
        $out = [];
        foreach (KpiCatalogo::KPI as $d) {
            if ($restringidos || empty($d['restringido'])) {
                $out[$d['id']] = $this->calcular($d['id'], $ym, $emp);
            }
        }

        return $out;
    }

    /** kpiMeta_ (gs:4177). */
    public function meta(array $d): array
    {
        $m = (float) ($this->cfg['kpi_meta_'.$d['n']] ?? 0);

        return match ($d['sentido']) {
            '>=' => ['valor' => $m, 'texto' => (! empty($d['estricto']) ? '> ' : '≥ ').Texto::num($m, $d['dec'] ?? null)],
            '<=' => ['valor' => $m, 'texto' => '≤ '.Texto::num($m, $d['dec'] ?? null)],
            'rango' => ['valor' => $m, 'texto' => 'Entre −'.Texto::num($m, 0).' % y +'.Texto::num($m, 0).' %'],
            'retorno' => ['valor' => $m, 'valor2' => (float) $this->cfg['kpi_meta_14_max'] ?: 24.0, 'texto' => '≤ '.Texto::num($m, 0).' meses se implementa · hasta '.Texto::num((float) $this->cfg['kpi_meta_14_max'] ?: 24.0, 0).' se evalúa'],
            'presupuesto' => ['valor' => $m, 'texto' => 'No superar el avance del año; ≤ '.Texto::num($m, 0).' % al cierre'],
            default => ['valor' => null, 'texto' => 'Sin meta (es de referencia)'],
        };
    }

    /** Semáforo (kpiEstado_ gs:4188): ok | warn | bad | none. */
    public function estado(array $d, ?float $v, array $extra = []): string
    {
        if ($v === null || ! empty($extra['informativo'])) {
            return 'none';
        }
        $mt = $this->meta($d);
        $m = $mt['valor'];
        $t = (float) ($d['tol'] ?? 0);

        return match ($d['sentido']) {
            '>=' => ! empty($d['estricto']) ? ($v > $m ? 'ok' : 'bad') : ($v >= $m ? 'ok' : ($v >= $m - $t ? 'warn' : 'bad')),
            '<=' => $v <= $m ? 'ok' : ($v <= $m + $t ? 'warn' : 'bad'),
            'rango' => abs($v) <= $m ? 'ok' : (abs($v) <= $m + $t ? 'warn' : 'bad'),
            'retorno' => $v <= $m ? 'ok' : ($v <= $mt['valor2'] ? 'warn' : 'bad'),
            'presupuesto' => $v <= ($extra['avance'] ?? 0) ? 'ok' : ($v <= ($extra['avance'] ?? 0) + 5 ? 'warn' : 'bad'),
            default => 'none',
        };
    }

    /** kpiNoAplica_ (gs:4267): 'id:Empresa;…'; nunca en consolidado. */
    public function noAplica(string $id, string $emp): string
    {
        if ($emp === 'consolidado') {
            return '';
        }
        foreach (explode(';', (string) $this->cfg['kpi_noaplica']) as $x) {
            if (trim($x) === $id.':'.$emp) {
                return 'El administrador lo marcó como no aplicable a esta compañía.';
            }
        }

        return '';
    }
}

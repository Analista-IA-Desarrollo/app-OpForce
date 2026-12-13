<?php

namespace App\Modulos\Tic\Backend\Servicios\Indicadores;

use App\Modulos\Tic\Backend\Catalogos\ConfiguracionPorDefecto;
use App\Modulos\Tic\Backend\Catalogos\KpiCatalogo;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\DatosPlataformaServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\KpiMotorServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use DateTimeImmutable;

/**
 * Pantalla de indicadores (§3.3) sobre el motor de la fase 1 (KpiMotorServicio): tarjetas (kpiItem_ gs:4277),
 * todos los alcances (api_kpisTodo gs:4306), ficha (api_kpiDetalle gs:4336), registros que no cumplieron
 * (kpiFallas_ gs:4222), análisis automático (kpiHallazgos_ gs:5998, kpiAnalisisAuto_ gs:6064), CSV (kpiCsv_ gs:4391)
 * e histórico.
 *
 * Diferencias con el original, a propósito:
 *  - El CSV trae «No aplica» (el original lo ignoraba, §0 hallazgo 14 / D17).
 *  - D23: en un periodo ya cerrado, si hay foto guardada en TIC_KPI_HISTORIAL, el valor oficial es el de la foto
 *    (así el histórico no cambia si se corrigen datos viejos); la ficha muestra además el recálculo de hoy.
 *
 * No escribe en la base (las notas, metas, «no aplica» y fotos están en KpiAdministracionServicio).
 */
class KpiServicio
{
    public const NOMBRE_ESTADO = ['ok' => 'Cumple', 'warn' => 'Cerca de la meta', 'bad' => 'No cumple', 'none' => 'Sin meta o sin datos', 'na' => 'No aplica'];

    protected KpiMotorServicio $motor;

    protected CalendarioLaboralServicio $cal;

    protected array $cfg;

    protected array $datos;

    protected string $hoy;

    protected DateTimeImmutable $ahora;

    protected array $memo = [];

    protected array $porId = [];

    /**
     * @param  array|null  $datos  datos con la forma de DatosPlataformaServicio::paraKpi() (null = leerlos de la base)
     * @param  array|null  $cfg  configuración (null = ConfiguracionTiServicio::todo())
     */
    public function __construct(?array $datos = null, ?array $cfg = null)
    {
        $this->cfg = ($cfg ?? ConfiguracionTiServicio::todo()) + ConfiguracionPorDefecto::VALORES;
        $this->datos = ($datos ?? DatosPlataformaServicio::paraKpi()) + ['casos' => [], 'proyectos' => [], 'tareas' => [], 'mant' => [], 'inv' => [], 'usuarios' => [], 'fotos' => []];
        $this->ahora = $this->datos['ahora'] ?? Fecha::ahora();
        $this->hoy = $this->datos['hoy'] ?? $this->ahora->format('Y-m-d');
        $y = (int) substr($this->hoy, 0, 4);
        $this->cal = new CalendarioLaboralServicio($this->cfg, ConfiguracionTiServicio::festivos([$y - 1, $y, $y + 1], $this->cfg));
        $this->motor = new KpiMotorServicio($this->cal, $this->cfg, $this->datos);
        foreach (['casos', 'proyectos', 'tareas', 'mant', 'inv'] as $t) {
            $this->porId[$t] = array_column($this->datos[$t], null, 'ID');
        }
    }

    public function motor(): KpiMotorServicio
    {
        return $this->motor;
    }

    public function calendario(): CalendarioLaboralServicio
    {
        return $this->cal;
    }

    public function datos(): array
    {
        return $this->datos;
    }

    public function cfg(): array
    {
        return $this->cfg;
    }

    public function hoy(): string
    {
        return $this->hoy;
    }

    public function ahora(): DateTimeImmutable
    {
        return $this->ahora;
    }

    /** Alcances: consolidado y las compañías de la plataforma. */
    public static function alcances(): array
    {
        return array_merge(['consolidado'], PlataformaTiCatalogo::EMPRESAS);
    }

    public static function alcanceValido(?string $emp): string
    {
        return in_array($emp, self::alcances(), true) ? $emp : 'consolidado';
    }

    public function ymValido(?string $ym): string
    {
        return preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $ym) ? (string) $ym : substr($this->hoy, 0, 7);
    }

    /** kpiVisibles_: los restringidos (retorno, presupuesto) solo para quien ve costos. */
    public static function visibles(bool $restringidos): array
    {
        return array_values(array_filter(KpiCatalogo::KPI, fn ($d) => $restringidos || empty($d['restringido'])));
    }

    /* ------------------------------------------------------------ formato */

    /** kpiVal_ (gs:3888). */
    public static function val(array $d, ?float $v): string
    {
        if ($v === null) {
            return '—';
        }
        if (($d['unidad'] ?? '') === '$') {
            return Texto::dinero($v);
        }
        $t = Texto::num($v, $d['dec'] ?? 1);
        if (! empty($d['signo']) && $v > 0) {
            $t = '+'.$t;
        }

        return $t.match ($d['unidad'] ?? '') {
            '%' => ' %', 'meses' => ' meses', 'h' => ' h', default => ''
        };
    }

    /** kpiFh_: 09/10 14:30 (o 09/10 si no trae hora). */
    public static function fh(mixed $x): string
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}:\d{2}))?/', (string) $x, $m)) {
            return $m[3].'/'.$m[2].(! empty($m[4]) && $m[4] !== '00:00' ? ' '.$m[4] : '');
        }

        return (string) $x;
    }

    /** kpiRegla_ (gs:4199). */
    public function regla(array $d, array $extra = []): string
    {
        $mt = $this->motor->meta($d);
        $m = (float) $mt['valor'];
        $t = (float) ($d['tol'] ?? 0);
        $V = fn ($x) => self::val($d, $x);

        return match (true) {
            $d['sentido'] === '>=' && ! empty($d['estricto']) => 'Verde: más de '.$V($m).'. Rojo: '.$V($m).' o menos.',
            $d['sentido'] === '>=' => 'Verde: '.$V($m).' o más. Amarillo: entre '.$V($m - $t).' y '.$V($m).'. Rojo: menos de '.$V($m - $t).'.',
            $d['sentido'] === '<=' => 'Verde: '.$V($m).' o menos. Amarillo: hasta '.$V($m + $t).'. Rojo: más de '.$V($m + $t).'.',
            $d['sentido'] === 'rango' => 'Verde: entre −'.Texto::num($m, 0).' % y +'.Texto::num($m, 0).' %. Amarillo: hasta ±'.Texto::num($m + $t, 0).' %. Rojo: fuera de eso.',
            $d['sentido'] === 'retorno' => 'Verde: '.Texto::num($m, 0).' meses o menos (se implementa). Amarillo: hasta '.Texto::num($mt['valor2'], 0).' (se evalúa). Rojo: más de '.Texto::num($mt['valor2'], 0).' (no se implementa).',
            $d['sentido'] === 'presupuesto' => 'Verde: el gasto acumulado no supera el avance del año. Amarillo: hasta 5 puntos por encima. Rojo: más.',
            default => 'Este indicador no tiene meta: sirve para comparar entre compañías y de un periodo a otro.',
        };
    }

    /* ------------------------------------------------------------ cálculo */

    protected function periodoDe(array $d, string $ym): array
    {
        return $d['freq'] === 'Por proyecto' ? KpiMotorServicio::periodo(substr($this->hoy, 0, 7), 1) : KpiMotorServicio::periodo($ym, $d['step']);
    }

    /**
     * Resultado del motor para el periodo que contiene `ym`, con la foto guardada si el periodo ya cerró (D23).
     * Devuelve además 'recalculo' (valor de hoy) cuando la foto se impone.
     */
    public function calcular(string $id, string $ym, string $emp = 'consolidado'): array
    {
        $d = KpiCatalogo::def($id) ?? throw new \InvalidArgumentException("Indicador desconocido: $id");
        $per = $this->periodoDe($d, $ym);
        $k = $id.'|'.$per['ym'].'|'.$emp;
        if (isset($this->memo[$k])) {
            return $this->memo[$k];
        }
        try {
            $r = $this->motor->calcular($id, $per['ym'], $emp);
        } catch (\Throwable $e) {
            $r = ['valor' => null, 'num' => null, 'den' => null, 'texto' => 'No se pudo calcular: '.$e->getMessage(), 'filas' => [], 'notas' => [], 'extra' => [], 'periodo' => $per, 'noAplica' => $this->motor->noAplica($id, $emp), 'meta' => $this->motor->meta($d)];
            $r['estado'] = $r['noAplica'] ? 'na' : 'none';
        }
        $foto = $this->datos['fotos'][$id.'|'.$emp.'|'.$per['ym']] ?? null;
        if ($foto && empty($d['foto']) && $d['freq'] !== 'Por proyecto' && $per['hasta'] < $this->hoy && $foto['Resultado'] !== null) {
            $antes = $r['valor'];
            $r['valor'] = (float) $foto['Resultado'];
            $r['num'] = $foto['Numerador'] !== null ? (float) $foto['Numerador'] : null;
            $r['den'] = $foto['Denominador'] !== null ? (float) $foto['Denominador'] : null;
            $r['extra']['foto'] = true;
            $r['extra']['recalculo'] = $antes;
            if ($antes === null || abs($antes - $r['valor']) > 0.005) {
                $r['notas'][] = 'Valor de la foto guardada al cierre del periodo. Con los datos de hoy daría '.self::val($d, $antes).'.';
            }
            $r['texto'] .= ' (foto guardada)';
            if (! $r['noAplica']) {
                $r['estado'] = $this->motor->estado($d, $r['valor'], $r['extra']);
            }
        }

        return $this->memo[$k] = $r;
    }

    /** kpiSerie_: los n periodos que terminan en el de `per` (null en los futuros). */
    public function serie(array $d, array $per, string $emp, int $n): array
    {
        $out = [];
        for ($k = $n - 1; $k >= 0; $k--) {
            $p = KpiMotorServicio::periodoAntes($per, $k);
            if ($p['desde'] > $this->hoy) {
                $out[] = ['etq' => $p['etiqueta'], 'ym' => $p['ym'], 'valor' => null];

                continue;
            }
            $r = $this->calcular($d['id'], $p['ym'], $emp);
            $out[] = ['etq' => $p['etiqueta'], 'ym' => $p['ym'], 'valor' => $r['noAplica'] ? null : $r['valor'], 'foto' => ! empty($r['extra']['foto'])];
        }

        return $out;
    }

    /** Tarjeta de un indicador (kpiItem_ gs:4277). */
    public function item(array $d, string $ym, string $emp, bool $verCostos = true, int $nSerie = 6): array
    {
        $per = $this->periodoDe($d, $ym);
        $mt = $this->motor->meta($d);
        $base = ['n' => $d['num'], 'id' => $d['id'], 'nombre' => $d['nombre'], 'grupo' => $d['grupo'], 'area' => $d['area'], 'unidad' => $d['unidad'], 'freq' => $d['freq'],
            'periodo' => $per['etiqueta'], 'metaTxt' => $mt['texto'], 'metaN' => $mt['valor'], 'sentido' => $d['sentido'], 'estricto' => ! empty($d['estricto']),
            'dec' => $d['dec'] ?? 1, 'signo' => ! empty($d['signo']), 'restringido' => ! empty($d['restringido']), 'informativo' => false];
        $na = $this->motor->noAplica($d['id'], $emp);
        if ($na) {
            return $base + ['valor' => null, 'valorTxt' => '—', 'estado' => 'na', 'texto' => $na, 'serie' => [], 'sinDatos' => true, 'noAplica' => true, 'sinActividad' => true, 'cant' => 0,
                'fallas' => [], 'fallasTotal' => 0, 'fallasTit' => '', 'fallasK' => '', 'extraTxt' => '', 'foto' => false];
        }
        $r = $this->calcular($d['id'], $per['ym'], $emp);
        $serie = $d['freq'] === 'Por proyecto' ? [] : $this->serie($d, $per, $emp, $nSerie);
        $fl = $this->fallas($d, $r, $r['estado'], $emp);
        $x = $r['extra'];
        $extraTxt = match ($d['id']) {
            'horas_ahorradas' => $verCostos && ! empty($x['valorPesos']) ? '≈ '.Texto::dinero($x['valorPesos']).' al mes' : '',
            'satisfaccion' => isset($x['participacion']) ? 'Participación '.$x['participacion'].' %' : '',
            'tareas' => isset($x['hechas']) ? $x['hechas'].' tareas hechas' : '',
            'presupuesto' => isset($x['avance']) ? 'Saldo por ejecutar '.Texto::dinero((float) $r['den'] - (float) $r['num']).' · año transcurrido '.Texto::num($x['avance'], 1).' %' : '',
            'solucion' => isset($x['objetivoH']) ? 'Objetivo: '.Texto::num((float) $x['objetivoH']).' h por caso' : '',
            'sistemas' => ! empty($x['invitados']) ? $x['encuestados'].' de '.$x['invitados'].' respondieron' : '',
            default => '',
        };

        return $base + [
            'valor' => $r['valor'], 'valorTxt' => self::val($d, $r['valor']), 'estado' => $r['estado'], 'texto' => $r['texto'], 'serie' => $serie,
            'sinDatos' => $r['valor'] === null, 'noAplica' => false, 'cant' => $r['den'],
            'sinActividad' => $r['valor'] === null && ! array_filter($serie, fn ($s) => $s['valor'] !== null),
            'fallas' => array_slice($fl['lista'], 0, 6), 'fallasTotal' => count($fl['lista']), 'fallasTit' => $fl['tit'], 'fallasK' => $fl['kind'],
            'extraTxt' => $extraTxt, 'foto' => ! empty($x['foto']),
        ];
    }

    /** api_kpisTodo: todos los indicadores del mes para el consolidado y cada compañía. */
    public function todos(string $ym, bool $restringidos = true, bool $verCostos = true): array
    {
        $ym = $this->ymValido($ym);
        $out = ['ym' => $ym, 'hoy' => $this->hoy, 'periodo' => KpiMotorServicio::periodo($ym, 1)['etiqueta'], 'empresas' => self::alcances(), 'porEmpresa' => []];
        foreach (self::alcances() as $emp) {
            $items = array_map(fn ($d) => $this->item($d, $ym, $emp, $verCostos), self::visibles($restringidos));
            $rs = ['ok' => 0, 'warn' => 0, 'bad' => 0, 'none' => 0, 'na' => 0];
            foreach ($items as $i) {
                $rs[$i['estado']] = ($rs[$i['estado']] ?? 0) + 1;
            }
            $out['porEmpresa'][$emp] = ['items' => $items, 'resumen' => $rs];
        }

        return $out;
    }

    /* ------------------------------------------------------------ registros que no cumplieron */

    protected function nombreTec(?string $correo): string
    {
        $c = mb_strtolower((string) $correo);

        return $c === '' ? 'Sin técnico' : ($this->datos['usuarios'][$c]['Nombre'] ?? explode('@', $c)[0]);
    }

    protected function equipoTxt(array $e): string
    {
        return trim(implode(' · ', array_filter([$e['Tipo'] ?? '', $e['Etiqueta'] ?? '', $e['Usuario'] ?? '', trim(($e['Marca'] ?? '').' '.($e['Modelo'] ?? ''))])));
    }

    /**
     * kpiFallas_ (gs:4222): registros que no permitieron cumplir, cada uno con su motivo en una línea.
     *
     * @return array{tit:string, kind:string, lista:list<array>}
     */
    public function fallas(array $d, array $r, string $estado, string $emp = 'consolidado'): array
    {
        $out = [];
        $f = $r['filas'] ?? [];
        $x = $r['extra'] ?? [];
        $caso = fn ($id) => $this->porId['casos'][$id] ?? [];
        $push = function (array $g, string $motivo, string $tipo, bool $pend = false) use (&$out) {
            $out[] = ['ID' => (string) ($g['ID'] ?? ''), '_id' => $g['_id'] ?? null, 'tipo' => $tipo, 'Asunto' => (string) ($g['Asunto'] ?? $g['Nombre'] ?? $g['Titulo'] ?? ''),
                'Empresa' => (string) ($g['Empresa'] ?? ''), 'Prioridad' => (string) ($g['Prioridad'] ?? ''), 'motivo' => $motivo, 'pend' => $pend];
        };
        switch ($d['id']) {
            case 'respuesta':
                foreach ($f as $g) {
                    if (! $g['ok']) {
                        $c = $caso($g['ID']);
                        $push($c + ['ID' => $g['ID']], 'Primera respuesta '.self::fh($c['PrimeraRespuesta'] ?? '').'; el límite era '.self::fh($c['LimiteRespuesta'] ?? ''), 'caso');
                    }
                }
                // pendientes: del periodo, sin primera respuesta y con el límite ya pasado
                foreach ($this->datos['casos'] as $c) {
                    if (($emp === 'consolidado' || ($c['Empresa'] ?? '') === $emp) && KpiMotorServicio::dentro($r['periodo'], $c['Creado'] ?? '') && empty($c['PrimeraRespuesta'])
                        && ($l = Fecha::leer($c['LimiteRespuesta'] ?? null)) && $l < $this->ahora) {
                        $push($c, 'Sigue sin primera respuesta; el límite era '.self::fh($c['LimiteRespuesta']), 'caso', true);
                    }
                }
                break;
            case 'solucion':
                foreach ($f as $g) {
                    if (! $g['ok']) {
                        $push($caso($g['ID']) + ['ID' => $g['ID']], 'Tardó '.Texto::num($g['horas'], 1).' h laborales ('.Texto::num($g['pct'], 0).' % del objetivo) · '.$g['tecnico'], 'caso');
                    }
                }
                if ($r['periodo']['desde'] <= $this->hoy && $this->hoy <= $r['periodo']['hasta']) {
                    foreach ($this->datos['casos'] as $c) {
                        if (($emp === 'consolidado' || ($c['Empresa'] ?? '') === $emp) && empty($c['Resuelto']) && ($l = Fecha::leer($c['LimiteResolucion'] ?? null)) && $l < $this->ahora) {
                            $push($c, 'Abierto y ya pasó el tiempo objetivo (límite '.self::fh($c['LimiteResolucion']).') · '.$this->nombreTec($c['Responsable'] ?? ''), 'caso', true);
                        }
                    }
                }
                break;
            case 'satisfaccion':
                foreach ($f as $g) {
                    if (! $g['ok']) {
                        $c = $caso($g['ID']);
                        $push($c + ['ID' => $g['ID']], 'Calificó '.Texto::num($g['valor'], 0).' de 5 · '.$this->nombreTec($c['Responsable'] ?? ''), 'caso');
                    }
                }
                break;
            case 'reincidencia':
                foreach ($f as $g) {
                    if (! $g['ok']) {
                        $push($caso($g['ID']) + ['ID' => $g['ID']], (string) $g['motivo'], 'caso');
                    }
                }
                break;
            case 'reapertura':
                foreach ($f as $g) {
                    if (! $g['ok']) {
                        $push($caso($g['ID']) + ['ID' => $g['ID']], 'Reabierto '.$g['reaperturas'].($g['reaperturas'] === 1 ? ' vez' : ' veces'), 'caso');
                    }
                }
                break;
            case 'sistemas':
                foreach ($f as $g) {
                    if (! $g['ok']) {
                        $push(['ID' => '', 'Asunto' => $g['ID']], 'Promedio '.Texto::num($g['valor'], 2).' (meta '.$this->motor->meta($d)['texto'].')', '');
                    }
                }
                break;
            case 'proyectos_fecha':
                foreach ($f as $g) {
                    if (! $g['ok']) {
                        $p = $this->porId['proyectos'][$g['ID']] ?? ['ID' => $g['ID']];
                        $rep = (int) ($p['Reprogramaciones'] ?? 0);
                        $push($p, 'Compromiso '.self::fh(($p['CompromisoOrig'] ?? '') ?: ($p['Compromiso'] ?? '')).', entregado '.self::fh($p['Cierre'] ?? '').($rep ? ' · '.$rep.' reprogramación(es)' : ''), 'proyecto');
                    }
                }
                break;
            case 'desviacion':
                foreach ($f as $g) {
                    if (! $g['ok']) {
                        $push($this->porId['proyectos'][$g['ID']] ?? ['ID' => $g['ID']], 'Estimado '.Texto::num($g['estimadas'], 1).' h, real '.Texto::num($g['reales'], 1).' h ('.($g['valor'] > 0 ? '+' : '').Texto::num($g['valor'], 1).' %)', 'proyecto');
                    }
                }
                break;
            case 'tareas':
                foreach ($f as $g) {
                    if (! $g['ok']) {
                        $t = $this->porId['tareas'][$g['ID']] ?? ['ID' => $g['ID']];
                        $push($t, 'Compromiso '.self::fh($t['Compromiso'] ?? '').', cerrada '.self::fh($t['Cierre'] ?? ''), 'tarea');
                    }
                }
                break;
            case 'retorno':
                foreach ($f as $g) {
                    if (! $g['ok']) {
                        $push($this->porId['proyectos'][$g['ID']] ?? ['ID' => $g['ID']], $g['decision'].($g['valor'] !== null ? ' · se recupera en '.Texto::num($g['valor'], 1).' meses' : ''), 'proyecto');
                    }
                }
                break;
            case 'mantenimiento':
                foreach ($f as $g) {
                    if (! $g['ok']) {
                        $m = $this->porId['mant'][$g['ID']] ?? ['ID' => $g['ID']];
                        $e = $this->porId['inv'][$m['EquipoID'] ?? ''] ?? [];
                        $push(['ID' => $g['ID'], 'Asunto' => $e ? $this->equipoTxt($e) : (string) ($m['EquipoID'] ?? ''), 'Empresa' => $m['Empresa'] ?? ''],
                            empty($m['Hecha']) ? 'Programado '.self::fh($m['Programada'] ?? '').' y sin hacer' : 'Programado '.self::fh($m['Programada'] ?? '').', hecho '.self::fh($m['Hecha']).' (fuera del periodo)', 'mantenimiento');
                    }
                }
                break;
            case 'vida_util':
                foreach ($f as $g) {
                    $e = $this->porId['inv'][$g['ID']] ?? ['ID' => $g['ID']];
                    $push(['ID' => $g['ID'], 'Asunto' => $this->equipoTxt($e), 'Empresa' => $e['Empresa'] ?? ''], Texto::num($g['anios'], 1).' años · compra '.Fecha::dia(($e['FechaFactura'] ?? '') ?: ($e['FechaIngreso'] ?? '')), 'equipo');
                }
                break;
            case 'presupuesto':
                if (in_array($estado, ['warn', 'bad'], true)) {
                    foreach ($x['porEmpresa'] ?? [] as $pe) {
                        if ($pe['pct'] !== null && $pe['pct'] > ($x['avance'] ?? 0)) {
                            $push(['ID' => '', 'Asunto' => $pe['empresa'], 'Empresa' => $pe['empresa']], 'Gastado '.Texto::dinero($pe['acum']).' de '.Texto::dinero($pe['anual']).' ('.Texto::num($pe['pct'], 1).' %) y el año va en '.Texto::num($x['avance'] ?? 0, 1).' %', '');
                        }
                    }
                }
                break;
        }

        return ['tit' => KpiFichas::FALLA_TITULO[$d['id']] ?? '', 'kind' => in_array($d['id'], ['respuesta', 'solucion', 'satisfaccion', 'reincidencia', 'reapertura'], true) ? 'caso' : '', 'lista' => $out];
    }

    /* ------------------------------------------------------------ análisis automático */

    /** kpiIncumple_ */
    public static function incumple(array $i, ?float $v): bool
    {
        if ($v === null || $i['metaN'] === null) {
            return false;
        }

        return match ($i['sentido']) {
            '>=' => $i['estricto'] ? $v <= $i['metaN'] : $v < $i['metaN'],
            '<=' => $v > $i['metaN'],
            'rango' => abs($v) > $i['metaN'],
            default => false,
        };
    }

    /** kpiBrecha_: cuánto falta (o se pasa) en las unidades del indicador. */
    public static function brecha(array $i): ?float
    {
        if ($i['valor'] === null || $i['metaN'] === null) {
            return null;
        }

        return match ($i['sentido']) {
            '>=' => $i['metaN'] - $i['valor'],
            '<=' => $i['valor'] - $i['metaN'],
            'rango' => abs($i['valor']) - $i['metaN'],
            default => null,
        };
    }

    /**
     * kpiHallazgos_ (gs:5998). $porEmpresa = alcance => items (en el mismo orden). Texto plano.
     *
     * @return array{resumen:string, items:list<array{id:string, estado:string, texto:string, accion:string}>, sinDatos:list<string>}
     */
    public static function hallazgos(array $porEmpresa): array
    {
        $cons = $porEmpresa['consolidado'] ?? [];
        $out = [];
        $mejor = $peor = $igual = 0;
        $sinDatos = [];
        $mueve = fn ($i) => in_array($i['sentido'], ['>=', '<=', 'rango'], true);
        foreach ($cons as $idx => $i) {
            $d = KpiCatalogo::def($i['id']);
            if (! $d) {
                continue;
            }
            $serie = $i['serie'] ?? [];
            $prev = count($serie) > 1 ? $serie[count($serie) - 2]['valor'] : null;
            if ($i['valor'] !== null && $prev !== null && $i['estado'] !== 'na' && $mueve($i)) {
                $delta = $i['sentido'] === 'rango' ? abs($i['valor']) - abs($prev) : $i['valor'] - $prev;
                $mag = abs($i['valor']) < 1 ? 0.005 : 0.05;
                if (abs($delta) < $mag) {
                    $igual++;
                } elseif (($i['sentido'] === '>=' && $delta > 0) || ($i['sentido'] !== '>=' && $delta < 0)) {
                    $mejor++;
                } else {
                    $peor++;
                }
            }
            if ($i['estado'] === 'none' && $i['sinDatos'] && $i['freq'] !== 'Por proyecto') {
                $sinDatos[] = $i['nombre'];
            }
            if ($i['estado'] !== 'bad' && $i['estado'] !== 'warn') {
                continue;
            }
            $br = self::brecha($i);
            $unidad = match ($i['unidad']) {
                '%', 'pts' => 'puntos', 'meses' => 'meses', 'h' => 'horas', default => ''
            };
            $t = $i['n'].'. '.$i['nombre'].': '.$i['valorTxt'].($i['metaTxt'] ? ' frente a la meta de '.$i['metaTxt'] : '').'.';
            if ($br !== null && $br > 0 && $unidad) {
                $t .= ' '.($i['sentido'] === '>=' ? 'Faltan ' : 'Se pasa por ').Texto::num($br, isset($d['dec']) ? min($d['dec'] + 1, 2) : 1).' '.$unidad.'.';
            }
            if ($prev !== null && $mueve($i)) {
                $dl = $i['sentido'] === 'rango' ? abs($i['valor']) - abs($prev) : $i['valor'] - $prev;
                $mg = abs($i['valor']) < 1 ? 0.005 : 0.05;
                $t .= abs($dl) < $mg ? ' Se mantiene igual que el periodo anterior ('.self::val($d, $prev).').'
                    : ((($i['sentido'] === '>=' && $dl > 0) || ($i['sentido'] !== '>=' && $dl < 0)) ? ' Mejoró frente al periodo anterior (' : ' Empeoró frente al periodo anterior (').self::val($d, $prev).' → '.$i['valorTxt'].').';
            }
            $racha = 0;
            for ($k = count($serie) - 1; $k >= 0 && self::incumple($i, $serie[$k]['valor']); $k--) {
                $racha++;
            }
            if ($racha >= 2) {
                $t .= ' Lleva '.$racha.($i['freq'] === 'Mensual' ? ' meses' : ' periodos').' seguidos sin cumplir.';
            }
            $con = [];
            foreach (PlataformaTiCatalogo::EMPRESAS as $e) {
                $xi = $porEmpresa[$e][$idx] ?? null;
                if ($xi && $xi['valor'] !== null && $xi['estado'] !== 'na') {
                    $con[] = ['e' => $e, 'g' => self::brecha($xi), 'tx' => $xi['valorTxt'], 'es' => $xi['estado']];
                }
            }
            if (count($con) > 1) {
                $con = array_values(array_filter($con, fn ($c) => $c['g'] !== null));
                usort($con, fn ($a, $b) => $b['g'] <=> $a['g']);
                $pc = $con[0] ?? null;
                if ($pc && $pc['g'] > 0 && in_array($pc['es'], ['bad', 'warn'], true)) {
                    $t .= ' El resultado más bajo es el de '.explode(' ', $pc['e'])[0].' ('.$pc['tx'].').';
                }
            }
            $out[] = ['id' => $i['id'], 'estado' => $i['estado'], 'texto' => $t, 'accion' => KpiFichas::ACCION[$i['id']] ?? 'Definir responsable y fecha para llevar el indicador a la meta.'];
        }
        usort($out, fn ($a, $b) => ($a['estado'] === 'bad' ? 0 : 1) <=> ($b['estado'] === 'bad' ? 0 : 1));
        $res = '';
        if ($mejor + $peor + $igual) {
            $res = 'Frente al periodo anterior, '.$mejor.($mejor === 1 ? ' indicador mejoró' : ' indicadores mejoraron').', '.$peor.($peor === 1 ? ' empeoró' : ' empeoraron').' y '.$igual.($igual === 1 ? ' se mantuvo.' : ' se mantuvieron.');
        }

        return ['resumen' => $res, 'items' => $out, 'sinDatos' => $sinDatos];
    }

    /** kpiAnalisisAuto_ (gs:6064): qué pasó, qué lo causó y la acción sugerida, con un borrador de plan. */
    public static function analisisAuto(array $item, array $fl): array
    {
        $out = ['estado' => $item['estado'], 'texto' => '', 'causas' => '', 'accion' => '', 'borrador' => ''];
        if ($item['estado'] === 'na') {
            return $out;
        }
        if ($item['valor'] === null) {
            $out['texto'] = 'Sin datos en el periodo: revisa que se estén registrando los casos, proyectos o equipos que alimentan este indicador.';
            $out['borrador'] = $out['texto'];

            return $out;
        }
        if (in_array($item['estado'], ['bad', 'warn'], true)) {
            $H = self::hallazgos(['consolidado' => [$item]]);
            $out['texto'] = $H['items'][0]['texto'] ?? $item['nombre'].': '.$item['valorTxt'].'.';
            $out['accion'] = $H['items'][0]['accion'] ?? '';
        } elseif ($item['estado'] === 'ok') {
            $out['texto'] = $item['nombre'].': '.$item['valorTxt'].', cumple la meta ('.$item['metaTxt'].').';
        } else {
            $out['texto'] = $item['nombre'].': '.$item['valorTxt'].'. Este indicador es de referencia (sin meta).';
        }
        $l = $fl['lista'] ?? [];
        if ($l) {
            $cuenta = function (string $k) use ($l) {
                $m = [];
                foreach ($l as $x) {
                    if (($x[$k] ?? '') !== '') {
                        $m[$x[$k]] = ($m[$x[$k]] ?? 0) + 1;
                    }
                }
                arsort($m);

                return $m;
            };
            $c = ($fl['tit'] ? $fl['tit'].': ' : '').count($l).' registro(s)';
            $ab = count(array_filter($l, fn ($x) => $x['pend']));
            if ($ab) {
                $c .= ', '.$ab.' todavía abierto(s)';
            }
            $c .= '.';
            $emp = $cuenta('Empresa');
            if (count($emp) > 1 && reset($emp) >= ceil(count($l) / 2)) {
                $c .= ' Se concentran en '.array_key_first($emp).' ('.reset($emp).' de '.count($l).').';
            }
            $pr = $cuenta('Prioridad');
            if ($pr && reset($pr) >= 2 && reset($pr) >= ceil(count($l) / 2)) {
                $c .= ' Prioridad más frecuente: '.array_key_first($pr).' ('.reset($pr).').';
            }
            $ids = array_slice(array_values(array_filter(array_column($l, 'ID'))), 0, 6);
            if ($ids) {
                $c .= ' Revisar primero: '.implode(', ', $ids).'.';
            }
            $out['causas'] = $c;
        }
        $out['borrador'] = implode("\n", array_filter([$out['texto'], $out['causas'], $out['accion'] ? 'Plan de acción: '.$out['accion'].' Responsable: ___ · Fecha: ___' : '']));

        return $out;
    }

    /* ------------------------------------------------------------ ficha */

    /** api_kpiDetalle (gs:4336). Las notas de análisis y los permisos los agrega el controlador. */
    public function detalle(string $id, string $ym, string $emp, bool $verCostos = true): array
    {
        $d = KpiCatalogo::def($id) ?? throw new \InvalidArgumentException('No encontré ese indicador.');
        $ym = $this->ymValido($ym);
        $emp = self::alcanceValido($emp);
        $per = $this->periodoDe($d, $ym);
        $mt = $this->motor->meta($d);
        $na = $this->motor->noAplica($id, $emp);
        $r = $na ? ['valor' => null, 'num' => null, 'den' => null, 'texto' => $na, 'filas' => [], 'notas' => [], 'extra' => [], 'estado' => 'na', 'periodo' => $per] : $this->calcular($id, $per['ym'], $emp);
        $scopes = [];
        foreach (self::alcances() as $e) {
            if ($nae = $this->motor->noAplica($id, $e)) {
                $scopes[$e] = ['valor' => null, 'valorTxt' => '—', 'estado' => 'na', 'texto' => $nae, 'den' => 0];

                continue;
            }
            $x = $this->calcular($id, $per['ym'], $e);
            $scopes[$e] = ['valor' => $x['valor'], 'valorTxt' => self::val($d, $x['valor']), 'estado' => $x['estado'], 'texto' => $x['texto'], 'den' => $x['den']];
        }
        $fl = $na ? ['tit' => '', 'kind' => '', 'lista' => []] : $this->fallas($d, $r, $r['estado'], $emp);
        $item = $na ? null : $this->item($d, $ym, $emp, $verCostos, 12);
        $extra = $r['extra'];
        if (! $verCostos) {
            unset($extra['valorPesos']);
        }

        return [
            'def' => ['n' => $d['num'], 'id' => $d['id'], 'nombre' => $d['nombre'], 'grupo' => $d['grupo'], 'area' => $d['area'], 'unidad' => $d['unidad'], 'freq' => $d['freq'],
                'sentido' => $d['sentido'], 'restringido' => ! empty($d['restringido']), 'foto' => ! empty($d['foto'])] + KpiFichas::de($id),
            'periodo' => $per['etiqueta'], 'ym' => $ym, 'empresa' => $emp,
            'resultado' => ['valor' => $r['valor'], 'valorTxt' => self::val($d, $r['valor']), 'estado' => $r['estado'], 'texto' => $r['texto'], 'num' => $r['num'], 'den' => $r['den'],
                'foto' => ! empty($extra['foto']), 'extraTxt' => $item['extraTxt'] ?? ''],
            'meta' => ['texto' => $mt['texto'], 'valor' => $mt['valor'], 'valor2' => $mt['valor2'] ?? null, 'regla' => $this->regla($d, $extra), 'clave' => 'kpi_meta_'.$d['n']],
            'aplica' => ! $na, 'notas' => $r['notas'], 'extra' => $extra,
            'auto' => $item ? self::analisisAuto($item, $fl) : null,
            'fallas' => array_slice($fl['lista'], 0, 150), 'fallasTit' => $fl['tit'], 'fallasK' => $fl['kind'], 'fallasTotal' => count($fl['lista']),
            'filasTotal' => count($r['filas']), 'scopes' => $scopes, 'serie' => $item['serie'] ?? [],
        ];
    }

    /* ------------------------------------------------------------ CSV */

    /**
     * kpiCsv_ (gs:4391): una fila por indicador y compañía, con BOM, «;» y CRLF.
     * Corrección: los indicadores marcados «No aplica» salen como tales (el original los calculaba igual).
     *
     * @return array{nombre:string, csv:string, filas:int}
     */
    public function csv(string $ym, bool $restringidos = true): array
    {
        $ym = $this->ymValido($ym);
        $q = fn ($v) => preg_match('/[";\r\n]/', $s = (string) ($v ?? '')) ? '"'.str_replace('"', '""', $s).'"' : $s;
        $filas = [implode(';', ['N°', 'Indicador', 'Grupo', 'Compañía', 'Periodo', 'Frecuencia', 'Resultado', 'Meta', 'Estado', 'Cálculo con los números del periodo', 'Fórmula', 'Registros que no cumplieron (hasta 30)'])];
        foreach (self::visibles($restringidos) as $d) {
            foreach (self::alcances() as $e) {
                $per = $this->periodoDe($d, $ym);
                $na = $this->motor->noAplica($d['id'], $e);
                if ($na) {
                    $res = '—';
                    $est = 'na';
                    $texto = $na;
                    $ids = '';
                } else {
                    $r = $this->calcular($d['id'], $per['ym'], $e);
                    $res = self::val($d, $r['valor']);
                    $est = $r['estado'];
                    $texto = $r['texto'];
                    $l = array_values(array_filter(array_column($this->fallas($d, $r, $r['estado'], $e)['lista'], 'ID')));
                    $ids = implode(', ', array_slice($l, 0, 30)).(count($l) > 30 ? ' … (+'.(count($l) - 30).')' : '');
                }
                $filas[] = implode(';', array_map($q, [$d['num'], $d['nombre'], $d['grupo'] === 'SGD' ? 'Sistema de gestión documental' : 'Interno', $e === 'consolidado' ? 'Consolidado' : $e,
                    $per['etiqueta'], $d['freq'], $res, $this->motor->meta($d)['texto'], self::NOMBRE_ESTADO[$est] ?? $est, $texto, KpiFichas::de($d['id'])['formula'], $ids]));
            }
        }

        return ['nombre' => 'Indicadores_TI_'.$ym.'.csv', 'csv' => "\u{FEFF}".implode("\r\n", $filas), 'filas' => count($filas) - 1];
    }

    /* ------------------------------------------------------------ histórico */

    /**
     * Matriz indicador × mes (los `n` meses que terminan en `hastaYm`) para un alcance. Cada indicador se muestra en el
     * último mes de cada periodo suyo (o en el mes en curso si el periodo no ha cerrado); los demás meses van vacíos.
     * Marca los valores que salen de una foto guardada.
     */
    public function historico(string $emp, string $hastaYm, bool $restringidos = true, int $n = 12): array
    {
        $emp = self::alcanceValido($emp);
        $hastaYm = $this->ymValido($hastaYm);
        $meses = [];
        for ($k = $n - 1; $k >= 0; $k--) {
            $ym = Fecha::sumarMesesYm($hastaYm, -$k);
            $meses[] = ['ym' => $ym, 'etq' => mb_substr(Fecha::MESES[(int) substr($ym, 5, 2) - 1], 0, 3).' '.substr($ym, 2, 2)];
        }
        $hoyYm = substr($this->hoy, 0, 7);
        $filas = [];
        foreach (self::visibles($restringidos) as $d) {
            if ($d['freq'] === 'Por proyecto') {
                continue;
            }
            $celdas = [];
            foreach ($meses as $m) {
                $per = KpiMotorServicio::periodo($m['ym'], $d['step']);
                $finPer = substr($per['hasta'], 0, 7);
                if ($m['ym'] > $hoyYm || ($m['ym'] !== $finPer && $m['ym'] !== $hoyYm)) {
                    $celdas[] = null;

                    continue;
                }
                if ($na = $this->motor->noAplica($d['id'], $emp)) {
                    $celdas[] = ['valorTxt' => 'N/A', 'estado' => 'na', 'periodo' => $per['etiqueta'], 'foto' => false];

                    continue;
                }
                $r = $this->calcular($d['id'], $per['ym'], $emp);
                $celdas[] = ['valor' => $r['valor'], 'valorTxt' => self::val($d, $r['valor']), 'estado' => $r['estado'], 'periodo' => $per['etiqueta'], 'foto' => ! empty($r['extra']['foto']), 'parcial' => $per['hasta'] >= $this->hoy];
            }
            $filas[] = ['n' => $d['num'], 'id' => $d['id'], 'nombre' => $d['nombre'], 'freq' => $d['freq'], 'metaTxt' => $this->motor->meta($d)['texto'], 'celdas' => $celdas];
        }

        return ['empresa' => $emp, 'meses' => $meses, 'filas' => $filas, 'fotos' => count($this->datos['fotos'])];
    }

    /**
     * Valores de un mes listos para guardar como foto (D23): indicador × alcance con su periodo.
     * Omite los que no aplican, los que no tienen dato, el retorno (no es periódico) y los periodos que no han empezado.
     *
     * @return list<array{indicador:string, alcance:string, periodo:string, resultado:float, numerador:?float, denominador:?float}>
     */
    public function valoresParaFoto(string $ym): array
    {
        $ym = $this->ymValido($ym);
        $out = [];
        foreach (KpiCatalogo::KPI as $d) {
            if ($d['freq'] === 'Por proyecto') {
                continue;
            }
            $per = KpiMotorServicio::periodo($ym, $d['step']);
            if ($per['desde'] > $this->hoy) {
                continue;
            }
            foreach (self::alcances() as $e) {
                if ($this->motor->noAplica($d['id'], $e)) {
                    continue;
                }
                $r = $this->motor->calcular($d['id'], $per['ym'], $e); // sin la foto: lo que dan los datos de hoy
                if ($r['valor'] === null || ! empty($r['extra']['sinFoto']) || (! empty($r['extra']['foto']) && ! empty($d['foto']) && $r['texto'] === 'Foto guardada')) {
                    continue;
                }
                $num = is_numeric($r['num']) ? (float) $r['num'] : null;
                $den = is_numeric($r['den']) ? (float) $r['den'] : null;
                $out[] = ['indicador' => $d['id'], 'alcance' => $e, 'periodo' => $per['ym'], 'resultado' => (float) $r['valor'], 'numerador' => $num, 'denominador' => $den];
            }
        }

        return $out;
    }
}

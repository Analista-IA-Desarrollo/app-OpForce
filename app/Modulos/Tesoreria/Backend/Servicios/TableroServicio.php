<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Modelo de datos del tablero ejecutivo: traducción fiel de Dataservice.gs (Apps Script).
 *
 * Igual que el original, primero «comprime» las líneas de la carga en registros agrupados por
 * (Grupo 1, proyecto, cliente, contrato, unidad, mes) — aquí con un GROUP BY en PostgreSQL — y de ahí
 * deriva todas las vistas (mensual, clientes, contratos, proyectos, cliente de detalle, unidad, proyección)
 * con las mismas fórmulas, el mismo orden y los mismos filtros (p. ej. clientes con ingreso > 0).
 *
 * Diferencias deliberadas (documentadas en docs/modulos/tesoreria.md):
 *  - el mes es el número reconocido en la columna «mes» (enero = 1); el texto que no es un mes queda fuera
 *    del P&G mensual pero sí suma en clientes/contratos, como en la hoja;
 *  - las filas de Grupo 1 = #N/A que no se pudieron clasificar entran como en la hoja (cuentan para detectar
 *    meses, no suman en ninguna categoría);
 *  - proyectos, cliente de detalle, unidad, margen meta y umbrales salen de AjustesTablero;
 *  - filtro opcional de meses (desde/hasta).
 */
class TableroServicio
{
    public const TTL = 6 * 3600;

    protected array $P;

    protected array $aj;

    /** @var array<int, array{g:?string,p:string,c:string,k:string,u:string,m:?int,s:float}> */
    protected array $records = [];

    protected array $indices = [];

    public function __construct()
    {
        $this->P = ImportadorServicio::PYG;
    }

    /** Datos del tablero con caché por carga (se invalida al cargar, reprocesar o reclasificar, y al cambiar ajustes). */
    public function datos(Carga $carga, array $filtros = []): array
    {
        $filtros = $this->limpiarFiltros($filtros);
        $llave = 'fin:tablero:'.$carga->FICA_ID.':'.optional($carga->FICA_FECHAMODIFICADO)->timestamp.':'.AjustesTableroServicio::version().':'.md5(json_encode($filtros));

        return Cache::remember($llave, self::TTL, fn () => $this->calcular($carga, $filtros));
    }

    public function limpiarFiltros(array $f): array
    {
        $desde = isset($f['desde']) && $f['desde'] !== '' ? max(1, min(12, (int) $f['desde'])) : null;
        $hasta = isset($f['hasta']) && $f['hasta'] !== '' ? max(1, min(12, (int) $f['hasta'])) : null;
        if ($desde && $hasta && $desde > $hasta) {
            [$desde, $hasta] = [$hasta, $desde];
        }

        return array_filter(['desde' => $desde, 'hasta' => $hasta]);
    }

    public function calcular(Carga $carga, array $filtros = []): array
    {
        $this->aj = AjustesTableroServicio::obtener();
        $warnings = $carga->FICA_ADVERTENCIAS ?: [];
        $meta = [
            'generatedAt' => now()->toIso8601String(),
            'source' => $carga->FICA_NOMBREORIGINAL,
            'carga' => $carga->FICA_ID,
            'anio' => (int) $carga->FICA_ANIO,
            'compania' => $carga->FICA_COMPANIA,
            'filtros' => $filtros,
            'warnings' => $warnings,
        ];

        $this->records = $this->comprimir($carga, $filtros);
        $this->indices = [];
        if (! $this->records) {
            return ['meta' => $meta + ['error' => 'La carga no tiene ninguna fila con «Grupo 1» poblado'.($filtros ? ' en los meses elegidos' : '').'. Revise el mapeo de columnas o el plan de cuentas.']];
        }
        $months = $this->detectMonths();
        if (! $months) {
            return ['meta' => $meta + ['error' => 'No se reconoció ningún mes en la columna «mes». Revise que los valores sigan siendo «enero», «febrero», etc.']];
        }

        $mensual = $this->buildMensual($months);
        $clientes = $this->buildClientes();
        $contratos = $this->buildContratos();
        $total = $this->buildTotal($mensual, $clientes, $contratos);

        return [
            'meta' => $meta,
            'meses' => array_map(fn ($m) => MovimientosServicio::mesNombre($m), $months),
            'mesesNum' => $months,
            'mensual' => $mensual,
            'clientes' => $clientes,
            'clienteMes' => $this->buildClienteMes($months, $clientes),
            'contratos' => $contratos,
            'contratoMes' => $this->buildContratoMes($months, $contratos),
            'celsia' => $this->buildCelsia($months),
            'servAgri' => $this->buildUnidad($months, $this->aj['unidad']),
            'proyectos' => $this->buildProyectos($months, $mensual),
            'total' => $total,
            'proyeccion' => $this->buildProyeccion($mensual, $total),
        ];
    }

    /** aggregateBase_: una sola consulta GROUP BY, en el orden de la primera fila de cada combinación (como el original). */
    protected function comprimir(Carga $carga, array $filtros): array
    {
        $sd = MovimientosServicio::SIN_DATO;
        $q = DB::table('FIN_MOVIMIENTOS')->where('FICA_ID', $carga->FICA_ID)->where('FIMO_ENPYG', true)
            ->selectRaw('"FIMO_GRUPO1" as g, COALESCE("FIMO_PROYECTO", ?) as p, COALESCE("FIMO_CLIENTE", ?) as c,
                COALESCE("FIMO_CONTRATO", ?) as k, COALESCE("FIMO_UNIDAD", ?) as u, "FIMO_MES" as m, SUM("FIMO_SALDO") as s, MIN("FIMO_FILA") as f', [$sd, $sd, $sd, $sd])
            ->groupByRaw('1, 2, 3, 4, 5, 6')->orderByRaw('8');
        if ($filtros['desde'] ?? null) {
            $q->where('FIMO_MES', '>=', $filtros['desde']);
        }
        if ($filtros['hasta'] ?? null) {
            $q->where('FIMO_MES', '<=', $filtros['hasta']);
        }

        return $q->get()->map(fn ($r) => ['g' => $r->g, 'p' => $r->p, 'c' => $r->c, 'k' => $r->k, 'u' => $r->u, 'm' => $r->m === null ? null : (int) $r->m, 's' => (float) $r->s])->all();
    }

    protected function detectMonths(): array
    {
        $set = [];
        foreach ($this->records as $r) {
            if ($r['m'] !== null) {
                $set[$r['m']] = true;
            }
        }
        $m = array_keys($set);
        sort($m);

        return $m;
    }

    /**
     * Índice de sumas por dimensiones (reemplaza los sumWhere_ del original sin recorrer los registros cada vez).
     * Ej.: idx('g', 'm')['INGRESOS OPERACIONALES|3'].
     */
    protected function idx(string ...$dims): array
    {
        $k = implode(',', $dims);
        if (! isset($this->indices[$k])) {
            $i = [];
            foreach ($this->records as $r) {
                $key = implode("\u{1}", array_map(fn ($d) => $r[$d] ?? '', $dims));
                $i[$key] = ($i[$key] ?? 0) + $r['s'];
            }
            $this->indices[$k] = $i;
        }

        return $this->indices[$k];
    }

    /** Suma de saldo para la combinación [dim => valor]; los valores de 'g' pueden ser varios (OR). */
    protected function sum(array $where): float
    {
        $dims = array_keys($where);
        $idx = $this->idx(...$dims);
        $combos = [[]];
        foreach ($where as $v) {
            $nuevos = [];
            foreach ((array) $v as $x) {
                foreach ($combos as $c) {
                    $nuevos[] = array_merge($c, [$x ?? '']);
                }
            }
            $combos = $nuevos;
        }
        $t = 0.0;
        foreach ($combos as $c) {
            $t += $idx[implode("\u{1}", $c)] ?? 0;
        }

        return $t;
    }

    /** distinctValues_: valores en orden de aparición, opcionalmente sin «(Sin dato)» y filtrando por otra dimensión. */
    protected function distinct(string $campo, bool $sinDato = true, array $where = []): array
    {
        $set = [];
        foreach ($this->records as $r) {
            foreach ($where as $d => $v) {
                if ($r[$d] !== $v) {
                    continue 2;
                }
            }
            if (! $sinDato || $r[$campo] !== MovimientosServicio::SIN_DATO) {
                $set[$r[$campo]] = true;
            }
        }

        return array_map('strval', array_keys($set));
    }

    protected static function pct(float $a, float $b): ?float
    {
        return $b ? $a / $b : null;
    }

    /* ───────────────────────────── P&G mensual ───────────────────────────── */

    protected function buildMensual(array $months): array
    {
        $P = $this->P;

        return array_map(function ($mes) use ($P) {
            $ingresos = $this->sum(['g' => $P['ING_OP'], 'm' => $mes]);
            $ingresosNoOp = $this->sum(['g' => $P['ING_NOOP'], 'm' => $mes]);
            $costo = abs($this->sum(['g' => $P['COSTO_VENTAS'], 'm' => $mes]));
            $admin = abs($this->sum(['g' => $P['ADMIN'], 'm' => $mes]));
            $ventas = abs($this->sum(['g' => $P['VENTAS'], 'm' => $mes]));
            $gastosOp = $admin + $ventas;
            $gastoNoOp = abs($this->sum(['g' => $P['GASTO_NOOP'], 'm' => $mes]));
            $margenBruto = $ingresos - $costo;
            $utilidadOp = $margenBruto - $gastosOp;
            $resNoOp = $ingresosNoOp - $gastoNoOp;
            $utilidadNeta = $utilidadOp + $resNoOp;

            return [
                'mes' => MovimientosServicio::mesNombre($mes), 'ingresos' => $ingresos, 'costo' => $costo, 'margenBruto' => $margenBruto,
                'gastosOp' => $gastosOp, 'utilidadNeta' => $utilidadNeta,
                'mbPct' => self::pct($margenBruto, $ingresos), 'mnPct' => self::pct($utilidadNeta, $ingresos),
                'utilidadOp' => $utilidadOp, 'resNoOp' => $resNoOp, 'moPct' => self::pct($utilidadOp, $ingresos),
                'ingresosNoOp' => $ingresosNoOp, 'gastoNoOp' => $gastoNoOp, 'admin' => $admin, 'ventas' => $ventas,
            ];
        }, $months);
    }

    protected function buildTotal(array $mensual, array $clientes, array $contratos): array
    {
        $sum = fn ($k) => array_sum(array_column($mensual, $k));
        $ingresos = $sum('ingresos');
        $margenBruto = $sum('margenBruto');
        $utilidadOp = $sum('utilidadOp');
        $utilidadNeta = $sum('utilidadNeta');

        return [
            'ingresos' => $ingresos, 'costo' => $sum('costo'), 'margenBruto' => $margenBruto, 'gastosOp' => $sum('gastosOp'),
            'utilidadOp' => $utilidadOp, 'resNoOp' => $sum('resNoOp'), 'utilidadNeta' => $utilidadNeta,
            'mbPct' => self::pct($margenBruto, $ingresos), 'moPct' => self::pct($utilidadOp, $ingresos), 'mnPct' => self::pct($utilidadNeta, $ingresos),
            'nClientes' => count($clientes), 'nContratos' => count($contratos),
        ];
    }

    /* ───────────────────────────── Por cliente ───────────────────────────── */

    protected function filaCliente(string $cliente, array $extraWhere = []): array
    {
        $P = $this->P;
        $ingresos = $this->sum($extraWhere + ['c' => $cliente, 'g' => $P['ING_OP']]);
        $costo = abs($this->sum($extraWhere + ['c' => $cliente, 'g' => [$P['COSTO_VENTAS'], $P['ADMIN'], $P['VENTAS']]]));
        $mb = $ingresos - $costo;

        return ['cliente' => $cliente, 'ingresos' => $ingresos, 'costo' => $costo, 'margenBruto' => $mb, 'mbPct' => self::pct($mb, $ingresos), 'esOverhead' => false];
    }

    protected function filaContrato(string $contrato, array $extraWhere = []): array
    {
        $P = $this->P;
        $ingresos = $this->sum($extraWhere + ['k' => $contrato, 'g' => $P['ING_OP']]);
        $costo = abs($this->sum($extraWhere + ['k' => $contrato, 'g' => $P['COSTO_VENTAS']]));
        $gastosOp = abs($this->sum($extraWhere + ['k' => $contrato, 'g' => [$P['ADMIN'], $P['VENTAS']]]));
        $mb = $ingresos - $costo;

        return ['contrato' => $contrato, 'ingresos' => $ingresos, 'costo' => $costo, 'gastosOp' => $gastosOp, 'margenBruto' => $mb, 'mbPct' => self::pct($mb, $ingresos)];
    }

    protected static function porIngreso(array $lista): array
    {
        usort($lista, fn ($a, $b) => $b['ingresos'] <=> $a['ingresos']);

        return $lista;
    }

    protected function buildClientes(): array
    {
        $list = array_map(fn ($c) => $this->filaCliente($c), $this->distinct('c'));

        return self::porIngreso(array_values(array_filter($list, fn ($c) => $c['ingresos'] > 0)));
    }

    protected function buildClienteMes(array $months, array $clientes): array
    {
        $out = [];
        foreach ($clientes as $c) {
            $out[$c['cliente']] = array_map(fn ($m) => $this->sum(['c' => $c['cliente'], 'g' => $this->P['ING_OP'], 'm' => $m]), $months);
        }

        return $out;
    }

    /* ───────────────────────────── Por contrato ───────────────────────────── */

    protected function buildContratos(): array
    {
        return self::porIngreso(array_map(fn ($k) => $this->filaContrato($k), $this->distinct('k')));
    }

    protected function buildContratoMes(array $months, array $contratos, array $extraWhere = []): array
    {
        $out = [];
        foreach ($contratos as $c) {
            $out[$c['contrato']] = [
                'ingresos' => array_map(fn ($m) => $this->sum($extraWhere + ['k' => $c['contrato'], 'g' => $this->P['ING_OP'], 'm' => $m]), $months),
                'costo' => array_map(fn ($m) => abs($this->sum($extraWhere + ['k' => $c['contrato'], 'g' => $this->P['COSTO_VENTAS'], 'm' => $m])), $months),
            ];
        }

        return $out;
    }

    /* ───────────────────────────── Por proyecto ───────────────────────────── */

    protected function buildProyectos(array $months, array $mensualEmpresa): array
    {
        $P = $this->P;
        $out = [];
        $principal = $this->aj['proyectos'][0] ?? null;
        foreach ($this->aj['proyectos'] as $proyecto) {
            $mensual = [];
            foreach ($months as $i => $mes) {
                $w = ['p' => $proyecto, 'm' => $mes];
                $ingresos = $this->sum($w + ['g' => $P['ING_OP']]);
                $costo = abs($this->sum($w + ['g' => $P['COSTO_VENTAS']]));
                $admin = abs($this->sum($w + ['g' => $P['ADMIN']]));
                $ventas = abs($this->sum($w + ['g' => $P['VENTAS']]));
                $gastosOp = $admin + $ventas;
                $margenBruto = $ingresos - $costo;
                // El resultado no operacional (BASE no lo etiqueta por proyecto) se atribuye completo al proyecto principal.
                $resNoOp = $proyecto === $principal ? $mensualEmpresa[$i]['resNoOp'] : 0;
                $utilidadNeta = $margenBruto - $gastosOp + $resNoOp;
                $mensual[] = [
                    'mes' => MovimientosServicio::mesNombre($mes), 'ingresos' => $ingresos, 'costo' => $costo, 'margenBruto' => $margenBruto, 'gastosOp' => $gastosOp,
                    'utilidadNeta' => $utilidadNeta, 'mbPct' => self::pct($margenBruto, $ingresos), 'mnPct' => self::pct($utilidadNeta, $ingresos),
                ];
            }
            $s = fn ($k) => array_sum(array_column($mensual, $k));
            $ingresos = $s('ingresos');
            $margenBruto = $s('margenBruto');
            $utilidadNeta = $s('utilidadNeta');

            $clientes = array_map(fn ($c) => $this->filaCliente($c, ['p' => $proyecto]), $this->distinct('c', true, ['p' => $proyecto]));
            $clientes = self::porIngreso(array_values(array_filter($clientes, fn ($c) => $c['ingresos'] > 0)));
            $contratos = self::porIngreso(array_map(fn ($k) => $this->filaContrato($k, ['p' => $proyecto]), $this->distinct('k', true, ['p' => $proyecto])));

            $out[$proyecto] = [
                'ingresos' => $ingresos, 'costo' => $s('costo'), 'gastosOp' => $s('gastosOp'), 'margenBruto' => $margenBruto, 'utilidadNeta' => $utilidadNeta,
                'mbPct' => self::pct($margenBruto, $ingresos), 'mnPct' => self::pct($utilidadNeta, $ingresos),
                'clientes' => $clientes, 'mensual' => $mensual, 'contratos' => $contratos,
            ];
        }

        return $out;
    }

    /* ───────────────────────────── Cliente de detalle (CELSIA) por contrato ───────────────────────────── */

    protected function buildCelsia(array $months): array
    {
        $cliente = $this->aj['clienteDetalle'];
        $w = ['c' => $cliente];
        $contratos = self::porIngreso(array_map(fn ($k) => $this->filaContrato($k, $w), $this->distinct('k', true, $w)));
        $mes = $this->buildContratoMes($months, $contratos, $w);
        $ingresos = array_sum(array_column($contratos, 'ingresos'));
        $costo = array_sum(array_column($contratos, 'costo'));
        $mb = $ingresos - $costo;

        return ['cliente' => $cliente, 'contratos' => $contratos, 'mes' => $mes, 'total' => ['ingresos' => $ingresos, 'costo' => $costo, 'margenBruto' => $mb, 'mbPct' => self::pct($mb, $ingresos)]];
    }

    /* ───────────────────────────── Unidad de negocio (Servicios Agrícolas) ───────────────────────────── */

    protected function buildUnidad(array $months, string $unidad): array
    {
        $P = $this->P;
        $w = ['u' => $unidad];
        $ingresos = $this->sum($w + ['g' => $P['ING_OP']]);
        $ingresosNoOp = $this->sum($w + ['g' => $P['ING_NOOP']]);
        $costo = abs($this->sum($w + ['g' => $P['COSTO_VENTAS']]));
        $gastosOp = abs($this->sum($w + ['g' => [$P['ADMIN'], $P['VENTAS']]]));
        $gastoNoOp = abs($this->sum($w + ['g' => $P['GASTO_NOOP']]));
        $margenBruto = $ingresos - $costo;
        $utilidadOp = $margenBruto - $gastosOp;
        $utilidadNeta = $utilidadOp + ($ingresosNoOp - $gastoNoOp);

        $mensual = array_map(function ($mes) use ($w, $P) {
            $ing = $this->sum($w + ['m' => $mes, 'g' => $P['ING_OP']]);
            $cos = abs($this->sum($w + ['m' => $mes, 'g' => $P['COSTO_VENTAS']]));
            $gOp = abs($this->sum($w + ['m' => $mes, 'g' => [$P['ADMIN'], $P['VENTAS']]]));
            $mb = $ing - $cos;
            $un = $mb - $gOp;

            return ['mes' => MovimientosServicio::mesNombre($mes), 'ingresos' => $ing, 'costo' => $cos, 'margenBruto' => $mb, 'gastosOp' => $gOp, 'utilidadNeta' => $un,
                'mbPct' => self::pct($mb, $ing), 'mnPct' => self::pct($un, $ing)];
        }, $months);

        $clientes = array_map(fn ($c) => $this->filaCliente($c, $w), $this->distinct('c', true, $w));
        $clientes = self::porIngreso(array_values(array_filter($clientes, fn ($c) => $c['ingresos'] > 0)));
        $contratos = self::porIngreso(array_map(fn ($k) => $this->filaContrato($k, $w), $this->distinct('k', true, $w)));

        return [
            'unidad' => $unidad, 'ingresos' => $ingresos, 'costo' => $costo, 'gastosOp' => $gastosOp, 'gastoNoOp' => $gastoNoOp, 'margenBruto' => $margenBruto,
            'utilidadNeta' => $utilidadNeta, 'mbPct' => self::pct($margenBruto, $ingresos), 'mnPct' => self::pct($utilidadNeta, $ingresos),
            'mensual' => $mensual, 'clientes' => $clientes, 'contratos' => $contratos,
        ];
    }

    /* ───────────────────────────── Proyección de cierre de año ───────────────────────────── */

    /** Regresión lineal simple (mínimos cuadrados) sobre y = ys[0..n-1], x = 0..n-1. */
    public static function linreg(array $ys): array
    {
        $n = count($ys);
        if ($n < 2) {
            return ['slope' => 0, 'intercept' => $ys[0] ?? 0];
        }
        $sx = $sy = $sxy = $sxx = 0;
        foreach (array_values($ys) as $x => $y) {
            $sx += $x;
            $sy += $y;
            $sxy += $x * $y;
            $sxx += $x * $x;
        }
        $den = $n * $sxx - $sx * $sx;
        $slope = $den != 0 ? ($n * $sxy - $sx * $sy) / $den : 0;

        return ['slope' => $slope, 'intercept' => ($sy - $slope * $sx) / $n];
    }

    protected function buildProyeccion(array $mensual, array $total): ?array
    {
        $observados = array_map(fn ($m) => mb_strtolower($m['mes']), $mensual);
        $faltantes = array_values(array_filter(MovimientosServicio::MESES, fn ($m) => ! in_array($m, $observados, true)));
        if (! $faltantes) {
            return null;
        }
        $n = count($mensual);
        $ingReg = self::linreg(array_column($mensual, 'ingresos'));
        $cosReg = self::linreg(array_column($mensual, 'costo'));
        $gOpReg = self::linreg(array_column($mensual, 'gastosOp'));
        $avg = $total['mnPct'] ?: 0;
        $metaM = (float) $this->aj['margenMeta'];
        $pred = fn ($r, $x) => $r['intercept'] + $r['slope'] * $x;

        $meses = [];
        foreach ($faltantes as $i => $nombre) {
            $x = $n + $i;
            $ingresos = max(0, $pred($ingReg, $x));
            $costo = max(0, $pred($cosReg, $x));
            $gastosOp = max(0, $pred($gOpReg, $x));
            $un = $ingresos - $costo - $gastosOp;
            $meses[] = [
                'mes' => MovimientosServicio::mesNombre(array_search($nombre, MovimientosServicio::MESES) + 1), 'ingresos' => $ingresos, 'costo' => $costo, 'gastosOp' => $gastosOp,
                'inercial' => ['un' => $un, 'mn' => $ingresos ? $un / $ingresos : 0],
                'estab' => ['un' => $ingresos * $avg, 'mn' => $avg],
                'meta' => ['un' => $ingresos * $metaM, 'mn' => $metaM],
            ];
        }
        $anio = function ($k) use ($total, $meses) {
            $ing = $total['ingresos'] + array_sum(array_column($meses, 'ingresos'));
            $un = $total['utilidadNeta'] + array_sum(array_map(fn ($m) => $m[$k]['un'], $meses));

            return ['ingresos' => $ing, 'utilidadNeta' => $un, 'mn' => $ing ? $un / $ing : 0];
        };

        return [
            'futuros' => array_column($meses, 'mes'), 'meses' => $meses,
            'reg' => ['ing' => [$ingReg['intercept'], $ingReg['slope']], 'cos' => [$cosReg['intercept'], $cosReg['slope']]],
            'anio' => ['inercial' => $anio('inercial'), 'estab' => $anio('estab'), 'meta' => $anio('meta')],
            'realIng' => $total['ingresos'], 'realUn' => $total['utilidadNeta'], 'margenMeta' => $metaM,
        ];
    }
}

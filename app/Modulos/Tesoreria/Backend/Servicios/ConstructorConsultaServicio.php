<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\AuxiliarSap;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Constructor de reportes · consultas SQL.
 *
 * Toda la agregación se hace en PostgreSQL con GROUP BY GROUPING SETS sobre FIN_MOVIMIENTOS (una sola
 * consulta trae las celdas, los subtotales de cada nivel y los totales). Solo se usan campos de la lista
 * blanca de Movimientos::campos() (incluye las columnas de FIMO_EXTRA conocidas de la fuente); los valores
 * que escribe el usuario viajan siempre como parámetros (?), nunca dentro del SQL.
 *
 * La configuración del reporte se limpia primero con normalizar(): lo que no está en la lista blanca se descarta.
 */
class ConstructorConsultaServicio
{
    public const MAX_FILAS_NIVEL = 3;

    public const MAX_GRUPOS = 6000;

    public const MAX_VALORES = 6;

    public const OTROS = 'Otros';

    public const OPERACIONES = ['suma' => 'Suma', 'conteo' => 'Conteo', 'promedio' => 'Promedio', 'min' => 'Mínimo', 'max' => 'Máximo'];

    public const SIGNOS = ['normal' => 'Tal cual', 'invertir' => 'Cambiar signo', 'absoluto' => 'Valor absoluto'];

    public const FORMATOS = ['moneda' => 'Pesos ($)', 'numero' => 'Número', 'millones' => 'Millones', 'porcentaje' => 'Porcentaje'];

    public const GRAFICAS = ['bar' => 'Barras', 'barh' => 'Barras horizontales', 'line' => 'Líneas', 'stacked' => 'Barras apiladas', 'pie' => 'Torta', 'doughnut' => 'Dona', 'combo' => 'Barras + línea'];

    private array $camposCache = [];

    public function __construct(private MovimientosServicio $movimientos) {}

    /* ───────────── Campos ───────────── */

    /** Lista blanca de campos de la fuente (con la expresión SQL de cada uno). */
    public function campos(string $fuente = AuxiliarSap::CLAVE): array
    {
        if (! isset($this->camposCache[$fuente])) {
            $c = $this->movimientos->campos($fuente);
            // El mes se agrupa por su número para que salga en orden calendario (0 = sin mes).
            if (isset($c['mes'])) {
                $c['mes']['sql'] = 'COALESCE("FIMO_MES", 0)';
                $c['mes']['tipo'] = 'mes';
            }
            unset($c['mes_numero']);
            $this->camposCache[$fuente] = $c;
        }

        return $this->camposCache[$fuente];
    }

    /** Campos para el editor: [clave => [etiqueta, tipo, agrupable, sumable]] sin el SQL. */
    public function camposParaEditor(string $fuente = AuxiliarSap::CLAVE): array
    {
        $out = [];
        foreach ($this->campos($fuente) as $k => $c) {
            $out[$k] = ['etiqueta' => $c['etiqueta'], 'tipo' => $c['tipo'], 'agrupable' => (bool) $c['agrupable'], 'sumable' => (bool) $c['sumable'], 'extra' => ($c['origen'] ?? '') === 'extra'];
        }

        return $out;
    }

    private function sql(string $campo, string $fuente): string
    {
        $c = $this->campos($fuente)[$campo] ?? null;
        if (! $c) {
            throw new InvalidArgumentException('El campo «'.$campo.'» no existe en esta fuente.');
        }

        return $c['sql'];
    }

    /** Expresión de agrupación como texto (las comparaciones de filtros y del detalle usan esta misma forma). */
    private function dim(string $campo, string $fuente): string
    {
        return 'CAST(('.$this->sql($campo, $fuente).') AS text)';
    }

    /* ───────────── Configuración ───────────── */

    /** Limpia y valida la configuración que llega del navegador. Lo desconocido se descarta. */
    public function normalizar(array $c): array
    {
        $fuente = is_string($c['fuente'] ?? null) && $c['fuente'] !== '' ? $c['fuente'] : AuxiliarSap::CLAVE;
        $campos = $this->campos($fuente);
        $agrupable = fn ($k) => is_string($k) && isset($campos[$k]) && $campos[$k]['agrupable'];

        $filtros = [];
        foreach (array_slice((array) ($c['filtros'] ?? []), 0, 20) as $f) {
            if (! is_array($f) || ! isset($campos[$f['campo'] ?? null])) {
                continue;
            }
            $vals = array_values(array_unique(array_map(fn ($v) => mb_substr((string) $v, 0, 200), array_filter((array) ($f['valores'] ?? []), fn ($v) => is_scalar($v)))));
            $filtros[] = [
                'campo' => $f['campo'],
                'modo' => ($f['modo'] ?? '') === 'excluir' ? 'excluir' : 'incluir',
                'valores' => array_slice($vals, 0, 500),
                'preguntar' => ! empty($f['preguntar']),
            ];
        }

        $filas = array_values(array_unique(array_filter((array) ($c['filas'] ?? []), $agrupable)));
        $filas = array_slice($filas, 0, self::MAX_FILAS_NIVEL);
        $columnas = $agrupable($c['columnas'] ?? null) && ! in_array($c['columnas'], $filas, true) ? $c['columnas'] : null;

        $valores = [];
        foreach (array_slice((array) ($c['valores'] ?? []), 0, self::MAX_VALORES) as $v) {
            if (! is_array($v)) {
                continue;
            }
            $op = isset(self::OPERACIONES[$v['op'] ?? '']) ? $v['op'] : 'suma';
            $campo = $v['campo'] ?? 'saldo';
            if ($op !== 'conteo' && (! isset($campos[$campo]) || ! $campos[$campo]['sumable'])) {
                continue;
            }
            $valores[] = [
                'campo' => $op === 'conteo' ? ($campos[$campo] ?? null ? $campo : 'saldo') : $campo,
                'op' => $op,
                'signo' => isset(self::SIGNOS[$v['signo'] ?? '']) ? $v['signo'] : 'normal',
                'etiqueta' => mb_substr(trim((string) ($v['etiqueta'] ?? '')), 0, 60) ?: $this->etiquetaValor($op, $campos[$campo]['etiqueta'] ?? $campo),
                'formato' => isset(self::FORMATOS[$v['formato'] ?? '']) ? $v['formato'] : null,
            ];
        }
        if (! $valores) {
            $valores[] = ['campo' => 'saldo', 'op' => 'suma', 'signo' => 'normal', 'etiqueta' => 'Saldo', 'formato' => null];
        }

        $calculos = [];
        foreach (array_slice((array) ($c['calculos'] ?? []), 0, 12) as $k) {
            if (! is_array($k) || trim((string) ($k['formula'] ?? '')) === '') {
                continue;
            }
            $calculos[] = [
                'tipo' => ($k['tipo'] ?? '') === 'columna' ? 'columna' : 'fila',
                'nombre' => mb_substr(trim((string) ($k['nombre'] ?? '')), 0, 60) ?: 'Cálculo',
                'formula' => mb_substr((string) $k['formula'], 0, ConstructorFormulaServicio::MAX_LARGO),
                'formato' => isset(self::FORMATOS[$k['formato'] ?? '']) ? $k['formato'] : 'porcentaje',
                'semaforo' => ! empty($k['semaforo']),
                'grafica' => ! empty($k['grafica']),
            ];
        }

        $graficas = [];
        foreach (array_slice((array) ($c['graficas'] ?? []), 0, 4) as $g) {
            if (! is_array($g) || ! isset(self::GRAFICAS[$g['tipo'] ?? ''])) {
                continue;
            }
            $graficas[] = [
                'tipo' => $g['tipo'],
                'titulo' => mb_substr(trim((string) ($g['titulo'] ?? '')), 0, 80),
                'series' => ($g['series'] ?? '') === 'filas' ? 'filas' : 'columnas',
                'valor' => max(0, min(count($valores) - 1, (int) ($g['valor'] ?? 0))),
                'calculos' => ! empty($g['calculos']),
                'max' => max(3, min(30, (int) ($g['max'] ?? 12))),
            ];
        }

        $orden = (array) ($c['orden'] ?? []);
        $top = (array) ($c['top'] ?? []);
        $formato = (array) ($c['formato'] ?? []);
        $colores = (array) ($c['colores'] ?? []);
        $carga = (array) ($c['carga'] ?? []);

        return [
            'version' => 1,
            'fuente' => $fuente,
            'carga' => [
                'anio' => isset($carga['anio']) && is_numeric($carga['anio']) ? (int) $carga['anio'] : null,
                'compania' => isset($carga['compania']) && is_string($carga['compania']) && $carga['compania'] !== '' ? mb_substr($carga['compania'], 0, 60) : null,
            ],
            'filtros' => $filtros,
            'filas' => $filas,
            'columnas' => $columnas,
            'valores' => $valores,
            'calculos' => $calculos,
            'subtotales' => in_array($c['subtotales'] ?? 'arriba', ['arriba', 'abajo', 'no'], true) ? ($c['subtotales'] ?? 'arriba') : 'arriba',
            'totales' => ['filas' => (bool) ($c['totales']['filas'] ?? true), 'columnas' => (bool) ($c['totales']['columnas'] ?? true)],
            'orden' => ['por' => ($orden['por'] ?? '') === 'valor' ? 'valor' : 'etiqueta', 'dir' => ($orden['dir'] ?? '') === 'desc' ? 'desc' : 'asc'],
            'top' => ['n' => max(0, min(500, (int) ($top['n'] ?? 0))), 'otros' => (bool) ($top['otros'] ?? true)],
            'formato' => ['tipo' => isset(self::FORMATOS[$formato['tipo'] ?? '']) ? $formato['tipo'] : 'moneda', 'decimales' => max(0, min(4, (int) ($formato['decimales'] ?? 0)))],
            'colores' => [
                'negativos' => (bool) ($colores['negativos'] ?? true),
                'rojo' => is_numeric($colores['rojo'] ?? null) ? (float) $colores['rojo'] : 0.0,
                'amarillo' => is_numeric($colores['amarillo'] ?? null) ? (float) $colores['amarillo'] : 0.10,
            ],
            'ocultarCeros' => (bool) ($c['ocultarCeros'] ?? true),
            'graficas' => $graficas,
        ];
    }

    public function etiquetaValor(string $op, string $campo): string
    {
        return $op === 'conteo' ? 'Movimientos' : (self::OPERACIONES[$op] ?? 'Suma').' de '.mb_strtolower($campo);
    }

    /** Valida las fórmulas: devuelve [índice => mensaje] de las que están mal escritas. */
    public function erroresFormulas(array $config): array
    {
        $err = [];
        foreach ($config['calculos'] as $i => $k) {
            try {
                ConstructorFormulaServicio::analizar($k['formula']);
            } catch (InvalidArgumentException $e) {
                $err[$i] = $e->getMessage();
            }
        }

        return $err;
    }

    /* ───────────── Carga ───────────── */

    public function carga(array $config): ?Carga
    {
        return $this->movimientos->cargaActiva($config['fuente'], $config['carga']['anio'], $config['carga']['compania']);
    }

    /* ───────────── Agregación ───────────── */

    /**
     * Filas crudas de la agregación con GROUPING SETS:
     *   ['d' => [nivel0, nivel1, …], 'c' => columna|null, 'g' => máscara GROUPING, 'v' => [valor0, …]]
     * La máscara tiene un bit por dimensión (filas…, columna) en ese orden; 1 = «agregado» (subtotal).
     */
    public function agrupar(Carga $carga, array $config): array
    {
        $clave = 'fin-rep:'.$carga->FICA_ID.':'.($carga->FICA_FECHAMODIFICADO?->timestamp ?? 0).':'.md5(json_encode([
            $config['filtros'], $config['filas'], $config['columnas'], $config['valores'], $config['top'], $config['fuente'],
        ]));

        return Cache::remember($clave, now()->addHours(12), fn () => $this->agruparSinCache($carga, $config));
    }

    private function agruparSinCache(Carga $carga, array $config): array
    {
        $fuente = $config['fuente'];
        $filas = $config['filas'];
        $col = $config['columnas'];
        $top = $this->topValores($carga, $config);

        $sub = $this->base($carga, $config);
        $dims = [];
        foreach ($filas as $i => $campo) {
            $expr = $this->dim($campo, $fuente);
            if ($i === 0 && $top !== null && $config['top']['otros']) {
                $ph = implode(',', array_fill(0, count($top), '?'));
                $sub->selectRaw("CASE WHEN $expr IN ($ph) THEN $expr ELSE ? END AS d$i", array_merge($top, [self::OTROS]));
            } else {
                $sub->selectRaw("$expr AS d$i");
            }
            $dims[] = "d$i";
        }
        if ($col) {
            $sub->selectRaw($this->dim($col, $fuente).' AS c');
            $dims[] = 'c';
        }
        foreach ($config['valores'] as $i => $v) {
            $sub->selectRaw($v['op'] === 'conteo' ? "1 AS m$i" : '('.$this->sql($v['campo'], $fuente).")::numeric AS m$i");
        }
        if ($top !== null && ! $config['top']['otros'] && $filas) {
            $this->whereEn($sub, $this->dim($filas[0], $fuente), $top);
        }

        $q = DB::query()->fromSub($sub, 't');
        $sel = [];
        foreach ($dims as $d) {
            $sel[] = $d;
        }
        $sel[] = $dims ? 'GROUPING('.implode(',', $dims).') AS g' : '0 AS g';
        foreach ($config['valores'] as $i => $v) {
            $agg = match ($v['op']) {
                'conteo' => "COUNT(m$i)",
                'promedio' => "AVG(m$i)",
                'min' => "MIN(m$i)",
                'max' => "MAX(m$i)",
                default => "SUM(m$i)",
            };
            $agg = match ($v['signo']) {
                'invertir' => "-($agg)",
                'absoluto' => "ABS($agg)",
                default => $agg,
            };
            $sel[] = "$agg AS v$i";
        }
        $q->selectRaw(implode(', ', $sel));
        if ($dims) {
            $q->groupByRaw('GROUPING SETS ('.implode(', ', $this->conjuntos(count($filas), (bool) $col)).')');
        }

        $out = [];
        foreach ($q->cursor() as $r) {
            $r = (array) $r;
            $d = [];
            foreach ($filas as $i => $_) {
                $d[] = $r["d$i"];
            }
            $vals = [];
            foreach ($config['valores'] as $i => $_) {
                $vals[] = $r["v$i"] === null ? null : (float) $r["v$i"];
            }
            $out[] = ['d' => $d, 'c' => $col ? $r['c'] : null, 'g' => (int) $r['g'], 'v' => $vals];
            if (count($out) > self::MAX_GRUPOS * 3) {
                throw new InvalidArgumentException('El reporte tiene demasiados grupos para mostrarlos. Agregue filtros, quite un nivel de filas o use «Mostrar solo los primeros N».');
            }
        }

        return $out;
    }

    /** Conjuntos de agrupación: cada prefijo de las filas, con y sin la columna. */
    private function conjuntos(int $niveles, bool $conColumna): array
    {
        $sets = [];
        for ($i = $niveles; $i >= 0; $i--) {
            $pref = array_map(fn ($k) => "d$k", range(0, $i - 1));
            if ($i === 0) {
                $pref = [];
            }
            if ($conColumna) {
                $sets[] = '('.implode(',', array_merge($pref, ['c'])).')';
            }
            $sets[] = '('.implode(',', $pref).')';
        }

        return $sets;
    }

    /** Valores del primer nivel de filas que entran en el «Top N» (null si no hay top). */
    public function topValores(Carga $carga, array $config): ?array
    {
        $n = $config['top']['n'];
        if (! $n || ! $config['filas']) {
            return null;
        }
        $expr = $this->dim($config['filas'][0], $config['fuente']);
        $v = $config['valores'][0];
        $m = $v['op'] === 'conteo' ? '1' : '('.$this->sql($v['campo'], $config['fuente']).')::numeric';
        $agg = match ($v['op']) {
            'conteo' => 'COUNT(*)', 'promedio' => "AVG($m)", 'min' => "MIN($m)", 'max' => "MAX($m)", default => "SUM($m)",
        };
        $q = $this->base($carga, $config)->selectRaw("$expr AS k")->groupByRaw('1')->orderByRaw("ABS(COALESCE($agg, 0)) DESC")->orderByRaw('1')->limit($n);

        return $q->pluck('k')->map(fn ($x) => (string) $x)->all();
    }

    /** Consulta de los movimientos de la carga con los filtros del reporte (sin SELECT). */
    public function base(Carga $carga, array $config): Builder
    {
        $q = $this->movimientos->consulta($carga)->toBase();
        $q->columns = null;
        foreach ($config['filtros'] as $f) {
            if (! $f['valores']) {
                continue;
            }
            $this->whereEn($q, $this->dim($f['campo'], $config['fuente']), $f['valores'], $f['modo'] === 'excluir');
        }

        return $q;
    }

    private function whereEn(Builder $q, string $expr, array $valores, bool $negar = false): void
    {
        $ph = implode(',', array_fill(0, count($valores), '?'));
        $q->whereRaw("$expr ".($negar ? 'NOT ' : '')."IN ($ph)", array_values($valores));
    }

    /* ───────────── Valores de un campo (para los filtros) ───────────── */

    /** Valores distintos de un campo con su número de movimientos (búsqueda opcional). */
    public function valores(Carga $carga, array $config, string $campo, string $buscar = '', int $limite = 300): array
    {
        $expr = $this->dim($campo, $config['fuente']);
        // Los demás filtros acotan las opciones (como en Excel), pero no el del propio campo.
        $config['filtros'] = array_values(array_filter($config['filtros'], fn ($f) => $f['campo'] !== $campo));
        $q = $this->base($carga, $config)->selectRaw("$expr AS valor, COUNT(*) AS n")->groupByRaw('1')->limit($limite);
        if ($buscar !== '') {
            $q->whereRaw("$expr ILIKE ?", ['%'.addcslashes($buscar, '%_\\').'%']);
        }
        $tipo = $this->campos($config['fuente'])[$campo]['tipo'] ?? 'texto';
        $q->orderByRaw(in_array($tipo, ['mes', 'numero'], true) ? 'MIN('.$this->sql($campo, $config['fuente']).')' : '1');

        return $q->get()->map(fn ($r) => ['valor' => (string) $r->valor, 'etiqueta' => $this->etiqueta($campo, (string) $r->valor, $config['fuente']), 'n' => (int) $r->n])->all();
    }

    /** Texto que se muestra para un valor de un campo (el mes 3 → «Marzo»; una fecha → dd/mm/aaaa). */
    public function etiqueta(string $campo, ?string $valor, string $fuente = AuxiliarSap::CLAVE): string
    {
        if ($valor === null) {
            return MovimientosServicio::SIN_DATO;
        }
        $tipo = $this->campos($fuente)[$campo]['tipo'] ?? 'texto';
        if ($tipo === 'mes') {
            return (int) $valor >= 1 && (int) $valor <= 12 ? MovimientosServicio::mesNombre((int) $valor) : '(Sin mes)';
        }
        if ($tipo === 'fecha' && preg_match('/^(\d{4})-(\d{2})-(\d{2})/', $valor, $m)) {
            return "$m[3]/$m[2]/$m[1]";
        }

        return $valor;
    }

    /* ───────────── Detalle (drill-down) ───────────── */

    /** Columnas del detalle de movimientos: [clave => etiqueta]. */
    public function columnasDetalle(string $fuente = AuxiliarSap::CLAVE): array
    {
        $c = $this->campos($fuente);
        $out = [];
        foreach (['fecha', 'cuenta', 'nombre_cuenta', 'tercero', 'proyecto', 'cliente', 'contrato', 'unidad', 'grupo1', 'mes', 'comentarios', 'debito', 'credito', 'saldo'] as $k) {
            if (isset($c[$k])) {
                $out[$k] = $c[$k]['etiqueta'];
            }
        }

        return $out;
    }

    /**
     * Movimientos detrás de una celda. $ruta = valores de los niveles de filas (puede ser más corta: subtotal);
     * $columna = valor de la columna o null (total). El valor especial «Otros» del primer nivel excluye el Top N.
     */
    public function detalle(Carga $carga, array $config, array $ruta, ?string $columna, bool $columnaTotal = true): Builder
    {
        $fuente = $config['fuente'];
        $q = $this->base($carga, $config);
        foreach (array_slice($ruta, 0, count($config['filas'])) as $i => $valor) {
            $expr = $this->dim($config['filas'][$i], $fuente);
            if ($i === 0 && $valor === self::OTROS && ($top = $this->topValores($carga, $config)) !== null) {
                $this->whereEn($q, $expr, $top, true);
            } else {
                $q->whereRaw("$expr = ?", [(string) $valor]);
            }
        }
        if ($config['columnas'] && ! $columnaTotal && $columna !== null) {
            $q->whereRaw($this->dim($config['columnas'], $fuente).' = ?', [$columna]);
        }
        $sel = ['"FIMO_ID" AS id'];
        foreach ($this->columnasDetalle($fuente) as $k => $_) {
            $sel[] = '('.$this->sql($k, $fuente).') AS "'.$k.'"';
        }
        $q->selectRaw(implode(', ', $sel))->orderBy('FIMO_FECHA')->orderBy('FIMO_ID');

        return $q;
    }
}

<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use RuntimeException;

/**
 * Presupuesto del área de TI (§1.17, §1.18, §3.10; decisión D18: se carga el mismo .xlsx en OpForce).
 *  - leerPestana(): parser de una pestaña por compañía (readCompanyExt_ gs:1935-1989), con los mismos errores.
 *  - leerFacturas(): pestaña FACTURAS por posición de columna (facLeerHoja_ gs:7174).
 *  - vista(): derivados por mes (nómina por rubro, gastos por categoría, totales).
 * Estructura de una compañía: ['empresa', 'nomina' => [salarios, auxilios, bonifPrest, bonifNoPrest, segSocial,
 * prestaciones] (12 meses cada uno), 'colaboradores' => [...], 'gastos' => [['categoria','concepto','meses','total']]].
 */
class PresupuestoServicio
{
    public const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];

    public static function ceros(): array
    {
        return array_fill(0, 12, 0.0);
    }

    protected static function num(mixed $v): float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }

        return is_numeric(trim((string) $v)) ? (float) trim((string) $v) : Texto::numero($v);
    }

    /** extHeaderMap_: encabezado normalizado → primera columna. */
    protected static function mapa(array $fila): array
    {
        $m = [];
        foreach (array_values($fila) as $i => $v) {
            $k = Texto::encabezado($v);
            if ($k !== '' && ! isset($m[$k])) {
                $m[$k] = $i;
            }
        }

        return $m;
    }

    /** extFindCol_: coincidencia exacta y luego «empieza por». */
    protected static function col(array $mapa, string $nombre, bool $obligatoria, string $etiqueta = '', string $donde = 'nómina'): int
    {
        if (isset($mapa[$nombre])) {
            return $mapa[$nombre];
        }
        foreach ($mapa as $k => $i) {
            if (str_starts_with($k, $nombre)) {
                return $i;
            }
        }
        if ($obligatoria) {
            throw new RuntimeException('No encontré la columna "'.($etiqueta ?: $nombre).'" en la tabla de '.$donde.'.');
        }

        return -1;
    }

    protected static function val(array $fila, int $i): float
    {
        return $i >= 0 ? self::num($fila[$i] ?? 0) : 0.0;
    }

    /**
     * @param  list<list<mixed>>  $filas  valores de la pestaña (fila por fila, columna A primero)
     */
    public function leerPestana(string $nombre, array $filas): array
    {
        $filas = array_values(array_map('array_values', $filas));
        $hdrNom = $totNom = $hdrGas = $totGas = -1;
        foreach ($filas as $i => $f) {
            $a = mb_strtoupper(trim((string) ($f[0] ?? '')));
            if ($a === 'NOMBRE' && $hdrNom < 0) {
                $hdrNom = $i;
            } elseif (str_starts_with($a, 'TOTAL N') && $totNom < 0) {
                $totNom = $i;
            } elseif (str_starts_with($a, 'CATEGOR') && $hdrGas < 0) {
                $hdrGas = $i;
            } elseif (str_starts_with($a, 'TOTAL GASTOS') && $totGas < 0) {
                $totGas = $i;
            }
        }
        if ($hdrNom < 0 || $totNom < 0 || $hdrGas < 0 || $totGas < 0) {
            throw new RuntimeException('La pestaña "'.$nombre.'" no tiene la estructura esperada (encabezados "Nombre", "TOTAL NÓMINA", "Categoría", "TOTAL GASTOS").');
        }
        $hm = self::mapa($filas[$hdrNom]);
        $cSal = self::col($hm, 'salario basico', true, 'Salario básico');
        $cAux = self::col($hm, 'aux transporte', false);
        $cOtro = self::col($hm, 'otro auxilio', false);
        $cBnp = self::col($hm, 'bonif no prestacional', false);
        $cBp = self::col($hm, 'bonif prestacional', false);
        $cIni = self::col($hm, 'mes inicio', false);
        $cFin = self::col($hm, 'mes fin', false);
        $cCosto = self::col($hm, 'total costo mensual', true, 'Total costo mensual');
        $seg = array_map(fn ($n) => self::col($hm, $n, true, $n), ['salud', 'pension', 'arl', 'caja comp', 'icbf', 'sena']);
        $pre = array_map(fn ($n) => self::col($hm, $n, true, $n), ['cesantias', 'int cesantias', 'prima', 'vacaciones']);
        $meses = array_map(fn ($n) => self::col($hm, $n, true, $n), self::MESES);

        $nomina = ['salarios' => self::ceros(), 'auxilios' => self::ceros(), 'bonifPrest' => self::ceros(), 'bonifNoPrest' => self::ceros(), 'segSocial' => self::ceros(), 'prestaciones' => self::ceros()];
        $colab = [];
        for ($r = $hdrNom + 1; $r < $totNom; $r++) {
            $f = $filas[$r];
            $salario = self::val($f, $cSal);
            if (! $salario) {
                continue;
            }
            $aux = self::val($f, $cAux) + self::val($f, $cOtro);
            $bnp = self::val($f, $cBnp);
            $bp = self::val($f, $cBp);
            $s = array_sum(array_map(fn ($c) => self::val($f, $c), $seg));
            $p = array_sum(array_map(fn ($c) => self::val($f, $c), $pre));
            $costoAnual = 0.0;
            $activos = 0;
            $mesVal = [];
            for ($m = 0; $m < 12; $m++) {
                $cm = self::val($f, $meses[$m]);
                $mesVal[] = $cm;
                if ($cm > 0) {
                    $nomina['salarios'][$m] += $salario;
                    $nomina['auxilios'][$m] += $aux;
                    $nomina['bonifNoPrest'][$m] += $bnp;
                    $nomina['bonifPrest'][$m] += $bp;
                    $nomina['segSocial'][$m] += $s;
                    $nomina['prestaciones'][$m] += $p;
                    $costoAnual += $cm;
                    $activos++;
                }
            }
            $colab[] = [
                'nombre' => trim((string) ($f[0] ?? '')) ?: 'Sin nombre', 'cargo' => trim((string) ($f[1] ?? '')),
                'salario' => $salario, 'auxTransporte' => self::val($f, $cAux), 'otroAuxilio' => self::val($f, $cOtro), 'auxilios' => $aux,
                'bonifNoPrest' => $bnp, 'bonifPrest' => $bp, 'segSocial' => $s, 'prestaciones' => $p,
                'aportes' => array_combine(['salud', 'pension', 'arl', 'caja', 'icbf', 'sena'], array_map(fn ($c) => self::val($f, $c), $seg)),
                'prestacionesDetalle' => array_combine(['cesantias', 'intCesantias', 'prima', 'vacaciones'], array_map(fn ($c) => self::val($f, $c), $pre)),
                'costoMensual' => self::val($f, $cCosto), 'costoAnual' => $costoAnual, 'meses' => $mesVal,
                'mesIni' => (int) self::val($f, $cIni) ?: 1, 'mesFin' => (int) self::val($f, $cFin) ?: 12, 'mesesActivos' => $activos,
            ];
        }
        $gm = self::mapa($filas[$hdrGas]);
        $gMes = array_map(fn ($n) => self::col($gm, $n, true, $n.' (gastos)'), self::MESES);
        $gastos = [];
        for ($g = $hdrGas + 1; $g < $totGas; $g++) {
            $f = $filas[$g];
            $ms = [];
            foreach ($gMes as $c) {
                $ms[] = self::num($f[$c] ?? 0);
            }
            $total = array_sum($ms);
            if ($total == 0) {
                continue;
            }
            $gastos[] = ['categoria' => trim((string) ($f[0] ?? '')) ?: 'Otros', 'concepto' => trim((string) ($f[1] ?? '')) ?: 'Sin concepto', 'meses' => $ms, 'total' => $total];
        }

        return ['empresa' => $nombre, 'nomina' => $nomina, 'colaboradores' => $colab, 'gastos' => $gastos];
    }

    /** NIT sin dígito de verificación, solo dígitos (facNit_ gs:7093). */
    public static function nit(mixed $s): string
    {
        return preg_replace('/\D/', '', preg_replace('/-\s*\d\s*$/', '', (string) $s));
    }

    /** facFecha_ (gs:7094): Date, 'yyyy-MM-dd' / 'yyyy/MM/dd' o 'd/M/yyyy'. */
    public static function fechaFactura(mixed $v): string
    {
        if ($v instanceof \DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        $s = trim((string) $v);
        if (preg_match('~^(\d{4})[-/](\d{2})[-/](\d{2})~', $s, $m)) {
            return "$m[1]-$m[2]-$m[3]";
        }
        if (preg_match('~^(\d{1,2})[-/](\d{1,2})[-/](\d{4})~', $s, $m)) {
            return sprintf('%s-%02d-%02d', $m[3], $m[2], $m[1]);
        }

        return '';
    }

    /**
     * Pestaña FACTURAS por posición: A Fecha, C Compañía, D Proveedor, E NIT, F Factura, G Categoría, H Concepto,
     * I Subtotal, J IVA, K Total, L Estado (por defecto Procesada), M Origen, N Mensaje. La fila 1 es el encabezado.
     */
    public function leerFacturas(array $filas): array
    {
        $out = [];
        foreach (array_slice(array_values($filas), 1) as $i => $r) {
            $r = array_values($r);
            $f = self::fechaFactura($r[0] ?? '');
            if ($f === '' && empty($r[3]) && empty($r[5]) && empty($r[10])) {
                continue;
            }
            $out[] = [
                'fila' => $i + 2, 'Fecha' => $f, 'Mes' => substr($f, 0, 7), 'Compania' => trim((string) ($r[2] ?? '')), 'Proveedor' => (string) ($r[3] ?? ''),
                'NIT' => self::nit($r[4] ?? ''), 'Factura' => trim((string) ($r[5] ?? '')), 'Categoria' => trim((string) ($r[6] ?? '')), 'Concepto' => (string) ($r[7] ?? ''),
                'Subtotal' => self::num($r[8] ?? 0), 'IVA' => self::num($r[9] ?? 0), 'Total' => self::num($r[10] ?? 0),
                'Estado' => trim((string) ($r[11] ?? '')) ?: 'Procesada', 'Origen' => (string) ($r[12] ?? ''), 'Mensaje' => (string) ($r[13] ?? ''),
            ];
        }

        return $out;
    }

    /**
     * Derivados por mes de un alcance (buildView del tablero de presupuesto, §3.10): nómina por rubro, gastos por
     * categoría (sin distinguir mayúsculas), totales y costo por colaborador.
     *
     * @param  list<array>  $empresas  salida de leerPestana()
     */
    public function vista(array $empresas): array
    {
        $rubros = ['Salarios' => self::ceros(), 'Auxilios' => self::ceros(), 'Bonificaciones' => self::ceros(), 'Seguridad social' => self::ceros(), 'Prestaciones' => self::ceros()];
        $gastos = [];
        $mesesPersona = 0;
        foreach ($empresas as $e) {
            $n = $e['nomina'];
            for ($m = 0; $m < 12; $m++) {
                $rubros['Salarios'][$m] += $n['salarios'][$m];
                $rubros['Auxilios'][$m] += $n['auxilios'][$m];
                $rubros['Bonificaciones'][$m] += $n['bonifPrest'][$m] + $n['bonifNoPrest'][$m];
                $rubros['Seguridad social'][$m] += $n['segSocial'][$m];
                $rubros['Prestaciones'][$m] += $n['prestaciones'][$m];
            }
            foreach ($e['colaboradores'] as $c) {
                $mesesPersona += $c['mesesActivos'];
            }
            foreach ($e['gastos'] as $g) {
                $k = mb_strtolower(trim($g['categoria']));
                $gastos[$k] ??= ['categoria' => $g['categoria'], 'meses' => self::ceros()];
                foreach ($g['meses'] as $m => $v) {
                    $gastos[$k]['meses'][$m] += $v;
                }
            }
        }
        $nomMes = self::ceros();
        $gasMes = self::ceros();
        for ($m = 0; $m < 12; $m++) {
            foreach ($rubros as $r) {
                $nomMes[$m] += $r[$m];
            }
            foreach ($gastos as $g) {
                $gasMes[$m] += $g['meses'][$m];
            }
        }
        $totMes = array_map(fn ($a, $b) => $a + $b, $nomMes, $gasMes);
        $nomina = array_sum($nomMes);
        $total = array_sum($totMes);

        return [
            'rubros' => $rubros, 'gastos' => array_values($gastos), 'nominaMes' => $nomMes, 'gastosMes' => $gasMes, 'totalMes' => $totMes,
            'total' => $total, 'nomina' => $nomina, 'gastoOperativo' => array_sum($gasMes),
            'pesoNomina' => $total > 0 ? $nomina / $total * 100 : null,
            'costoPorColaboradorMes' => $mesesPersona > 0 ? $nomina / $mesesPersona : null,
        ];
    }
}

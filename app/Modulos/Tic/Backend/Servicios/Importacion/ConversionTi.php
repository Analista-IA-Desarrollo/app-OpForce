<?php

namespace App\Modulos\Tic\Backend\Servicios\Importacion;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use DateTimeImmutable;

/**
 * Conversión de valores del .xlsx (§1.24 «Conversión de fechas» y normalización del FOR-TI-004, gs:3163-3245).
 * Puro: sin base de datos.
 */
class ConversionTi
{
    /** @var list<string> textos de fecha que no se reconocieron (para el reporte) */
    public array $fechasRaras = [];

    /**
     * Fecha y hora: celda fecha de Excel, texto 'yyyy-MM-dd[THH:mm[:ss]]', texto 'dd/MM/yyyy[ HH:mm]',
     * número serial de Excel (época 1899-12-30); en el inventario un número entre 1990 y 2100 es el 1 de enero de
     * ese año. Vacío → null.
     */
    public function fecha(mixed $v, bool $inventario = false, string $donde = ''): ?DateTimeImmutable
    {
        if ($v === null || $v === '') {
            return null;
        }
        if ($v instanceof \DateTimeInterface) {
            return Fecha::leer($v);
        }
        if (is_int($v) || is_float($v)) {
            if ($inventario && $v >= 1990 && $v <= 2100) {
                return Fecha::leer(((int) floor($v)).'-01-01');
            }
            if ($v > 20000 && $v < 80000) {
                $base = new DateTimeImmutable('1899-12-30 00:00:00', Fecha::zona());

                return $base->modify('+'.(int) round($v * 86400).' seconds');
            }
        }
        $s = trim((string) $v);
        if ($s === '' || preg_match('/^(n\/a|na|#n\/a|none|-)$/i', $s)) {
            return null;
        }
        if ($d = Fecha::leer($s)) {
            return $d;
        }
        if (preg_match('~^(\d{1,2})/(\d{1,2})/(\d{4})(?:\s+(\d{1,2}):(\d{2})(?::(\d{2}))?)?~', $s, $m) && checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return Fecha::leer(sprintf('%04d-%02d-%02dT%02d:%02d:%02d', $m[3], $m[2], $m[1], $m[4] ?? 0, $m[5] ?? 0, $m[6] ?? 0));
        }
        if ($inventario && preg_match('/^(19[9]\d|20\d\d)$/', $s)) {
            return Fecha::leer($s.'-01-01');
        }
        $this->fechasRaras[] = ($donde ? $donde.': ' : '').$s;

        return null;
    }

    /** 'Y-m-d H:i:s' para la base, o null. */
    public function ts(mixed $v, string $donde = ''): ?string
    {
        return $this->fecha($v, false, $donde)?->format('Y-m-d H:i:s');
    }

    public function dia(mixed $v, bool $inventario = false, string $donde = ''): ?string
    {
        return $this->fecha($v, $inventario, $donde)?->format('Y-m-d');
    }

    /** Valor como lo guardaría la hoja para el motor ('Y-m-d\TH:i:s', o 'Y-m-d' si $soloFecha). */
    public function iso(mixed $v, bool $soloFecha = false): string
    {
        $d = $this->fecha($v);

        return $d ? ($soloFecha ? $d->format('Y-m-d') : Fecha::iso($d)) : '';
    }

    public static function texto(mixed $v, int $max = 0): ?string
    {
        if ($v === null) {
            return null;
        }
        if ($v instanceof \DateTimeInterface) {
            $v = $v->format('Y-m-d');
        }
        if (is_float($v) && floor($v) == $v && abs($v) < 1e15) {
            $v = (string) (int) $v;
        }
        $s = trim((string) $v);
        if ($s === '') {
            return null;
        }

        return $max > 0 ? mb_substr($s, 0, $max) : $s;
    }

    public static function prioridad(mixed $v): string
    {
        $k = Texto::encabezado($v);
        foreach (PlataformaTiCatalogo::PRIORIDAD_A_ZAFORA as $p => $z) {
            if (Texto::encabezado($p) === $k) {
                return $z;
            }
        }

        return 'media';
    }

    /** Valor canónico de una lista (sin distinguir mayúsculas ni tildes) o el valor por defecto. */
    public static function deLista(mixed $v, array $lista, string $defecto): string
    {
        $k = Texto::encabezado($v);
        foreach ($lista as $x) {
            if (Texto::encabezado($x) === $k) {
                return $x;
            }
        }

        return $defecto;
    }

    /** ID de un archivo de Drive a partir de su enlace (/d/<id>/, ?id=<id>, /folders/<id>). */
    public static function driveId(?string $url): ?string
    {
        if (! $url) {
            return null;
        }
        if (preg_match('~/(?:d|folders)/([A-Za-z0-9_-]{10,})~', $url, $m) || preg_match('~[?&]id=([A-Za-z0-9_-]{10,})~', $url, $m)) {
            return $m[1];
        }

        return null;
    }

    /** Casos.Adjuntos: una línea por archivo, 'nombre|url'. */
    public static function adjuntos(mixed $v): array
    {
        $out = [];
        foreach (preg_split('/\r?\n/', (string) $v) as $l) {
            $l = trim($l);
            if ($l === '') {
                continue;
            }
            $p = strrpos($l, '|');
            $out[] = $p === false ? ['nombre' => $l, 'url' => null] : ['nombre' => trim(substr($l, 0, $p)), 'url' => trim(substr($l, $p + 1)) ?: null];
        }

        return $out;
    }

    /* ------------------------------------------------ FOR-TI-004 (inventario) */

    public static function invSx(mixed $v): string
    {
        if ($v === null) {
            return '';
        }
        $v = trim(is_float($v) && floor($v) == $v ? (string) (int) $v : (string) $v);

        return preg_match('/^(n\/a|na|#n\/a|none)$/i', $v) ? '' : $v;
    }

    public static function invTit(mixed $v): string
    {
        $v = self::invSx($v);

        return $v === '' ? '' : implode(' ', array_map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)).mb_strtolower(mb_substr($w, 1)), preg_split('/\s+/', $v)));
    }

    /** invGb_: '256 GB - SOLIDO' → 256; '1 TB' → 1000. */
    public static function invGb(mixed $v): float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $v = self::invSx($v);
        if ($v === '' || ! preg_match('/(\d+(?:[.,]\d+)?)\s*(TB|GB)?/', mb_strtoupper($v), $m)) {
            return 0.0;
        }
        $n = (float) str_replace(',', '.', $m[1]);

        return ($m[2] ?? '') === 'TB' ? $n * 1000 : $n;
    }

    public static function invTipoDisco(mixed $v): string
    {
        $v = self::invSx($v);

        return preg_match('/SOLID|SSD/i', $v) ? 'Sólido' : (preg_match('/MECAN|HDD/i', Texto::sinTildes($v)) ? 'Mecánico' : '');
    }

    /** invSO_ (gs:3169). */
    public static function invSO(mixed $v): string
    {
        $v = self::invSx($v);
        if ($v === '') {
            return '';
        }
        $x = preg_replace('/\s*\(64 bits\)/i', '', preg_replace('/microsoft\s+/i', '', $v));
        $x = preg_replace_callback('/windows\s*(\d+)\s*(pro|home)/i', fn ($m) => 'Windows '.$m[1].' '.ucfirst(strtolower($m[2])), $x);
        if ($x === mb_strtoupper($x)) {
            $x = implode(' ', array_map(fn ($w) => preg_match('/^(\d|R2)/i', $w) ? $w : mb_strtoupper(mb_substr($w, 0, 1)).mb_strtolower(mb_substr($w, 1)), preg_split('/\s+/', $x)));
        }

        return preg_replace(['/^centos/i', '/vmware vsphere/i', '/red hat/i', '/suse linux enterprise/i'], ['CentOS', 'VMware vSphere', 'Red Hat', 'SUSE Linux Enterprise'], $x);
    }

    /** invOffice_ (gs:3176). */
    public static function invOffice(mixed $v): string
    {
        $v = self::invSx($v);
        if ($v === '') {
            return '';
        }
        $mil = preg_match('/MILENIO/i', $v) ? ' - Milenio' : '';
        if (preg_match('/(^|\D)(2010|2013|2016|2019|2021|2024)(?!\d)/', $v, $m)) {
            return 'Office '.$m[2].$mil;
        }
        if (preg_match('/^si/i', $v)) {
            return 'Sí'.$mil;
        }

        return mb_strtoupper(mb_substr($v, 0, 1)).mb_strtolower(mb_substr($v, 1));
    }

    /** invDinero_ (gs:3183): '$ 1.200.000 + IVA 228.000' → 1428000. */
    public static function invDinero(mixed $v): float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $v = self::invSx($v);
        if ($v === '') {
            return 0.0;
        }
        preg_match_all("/\d[\d'´.,]*/u", str_replace('$', '', $v), $m);
        $vals = array_values(array_filter(array_map(fn ($p) => (float) preg_replace('/\D/', '', $p), $m[0]), fn ($n) => $n > 0));
        if (! $vals) {
            return 0.0;
        }

        return preg_match('/IVA/i', $v) && count($vals) >= 2 ? $vals[0] + $vals[1] : $vals[0];
    }

    /** Una fila del FOR-TI-004 ya con los campos de la plataforma (invDeFila_ gs:3228-3245). */
    public function filaForTi004(array $g): array
    {
        $get = fn ($k) => $g[$k] ?? '';
        $emp = mb_strtoupper(self::invSx($get('Empresa')));
        $tipo = mb_strtoupper(self::invSx($get('Tipo')));
        $est = mb_strtoupper(self::invSx($get('Estado')));
        $o = [
            'Empresa' => PlataformaTiCatalogo::INV_EMP[$emp] ?? self::invTit($emp),
            'Tipo' => PlataformaTiCatalogo::INV_TIPO[$tipo] ?? self::invTit($tipo),
            'Estado' => PlataformaTiCatalogo::INV_EST[$est] ?? self::invTit($est),
        ];
        foreach (['Ciudad', 'Usuario', 'UsuarioAnterior', 'IngresoPor', 'FormaCompra'] as $k) {
            $o[$k] = self::invTit($get($k));
        }
        foreach (['Proceso', 'Cargo', 'Serial', 'CargadorSerial', 'Modelo', 'CargadorModelo', 'NombreEquipo', 'Procesador', 'Cuenta', 'AnyDesk', 'Observaciones', 'Proveedor', 'Factura', 'Etiqueta'] as $k) {
            $o[$k] = self::invSx($get($k));
        }
        $m = self::invSx($get('Marca'));
        $o['Marca'] = preg_match('/^servidor virtual$/i', $m) ? '' : (mb_strlen($m) <= 4 ? mb_strtoupper($m) : self::invTit($m));
        $o['Correo'] = Texto::correo($get('Correo'));
        $o['SO'] = self::invSO($get('SO'));
        $o['Office'] = self::invOffice($get('Office'));
        $o['RamGB'] = self::invGb($get('RamGB'));
        $o['DiscoGB'] = self::invGb($get('DiscoGB'));
        $o['TipoDisco'] = self::invTipoDisco($get('DiscoGB'));
        $av = mb_strtoupper(self::invSx($get('Antivirus')));
        $o['Antivirus'] = in_array($av, ['SI', 'SÍ'], true) ? 'Sí' : ($av === 'NO' ? 'No' : '');
        $cel = $get('Celular');
        $o['Celular'] = is_int($cel) || is_float($cel) ? (string) round($cel) : self::invSx($cel);
        $o['ValorCompra'] = self::invDinero($get('ValorCompra'));
        foreach (['FechaIngreso', 'FechaFactura', 'UltMantenimiento'] as $k) {
            $o[$k] = $this->dia($get($k), true, 'FOR-TI-004 '.$k) ?? '';
        }
        $o['ID'] = self::invSx($get('ID'));

        return $o;
    }

    /**
     * Busca la tabla del FOR-TI-004 en las primeras 25 filas (invAbrir_ gs:3195): la fila con EMPRESA, TIPO DE
     * EQUIPO, ETIQUETA DE EQUIPO, ESTADO y USUARIO ACTUAL. Devuelve las filas con los campos de la plataforma.
     */
    public function tablaForTi004(array $filas): array
    {
        foreach (array_slice($filas, 0, 25, true) as $r => $fila) {
            $cols = [];
            $vistos = [];
            foreach ($fila as $c => $v) {
                $k = Texto::encabezado($v);
                $campos = PlataformaTiCatalogo::INV_COLS[$k] ?? null;
                if (! $campos) {
                    continue;
                }
                $n = $vistos[$k] = ($vistos[$k] ?? 0) + 1;
                if (isset($campos[$n - 1]) && ! isset($cols[$campos[$n - 1]])) {
                    $cols[$campos[$n - 1]] = $c;
                }
            }
            if (isset($cols['Etiqueta'], $cols['Empresa'], $cols['Tipo'], $cols['Estado'], $cols['Usuario'])) {
                $out = [];
                foreach (array_slice($filas, $r + 1) as $i => $f) {
                    if ($f === [] || ! array_filter($f, fn ($x) => $x !== null && $x !== '')) {
                        continue;
                    }
                    $g = [];
                    foreach ($cols as $campo => $c) {
                        $g[$campo] = $f[$c] ?? null;
                    }
                    $o = $this->filaForTi004($g);
                    $o['_fila'] = $r + $i + 2;
                    $out[] = $o;
                }

                return $out;
            }
        }
        throw new \RuntimeException('No encontré la tabla del inventario (los títulos "EMPRESA", "TIPO DE EQUIPO", "ETIQUETA DE EQUIPO", "ESTADO" y "USUARIO ACTUAL") en ese archivo.');
    }
}

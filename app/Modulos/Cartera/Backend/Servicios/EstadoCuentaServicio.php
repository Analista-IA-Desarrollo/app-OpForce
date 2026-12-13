<?php

namespace App\Modulos\Cartera\Backend\Servicios;

use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Estado de cuenta de un cliente (expXLS y genPDF del dashboard original) y exportación general de la cartera.
 * Los textos de observación registrados por el equipo se agregan al concepto, como en el original.
 */
class EstadoCuentaServicio
{
    public const ETQ_NC = ['DESCONTADO' => 'Aplicada', 'PARCIAL' => 'Aplic. parcial', 'ANULADO' => 'Anulada'];

    /** Todo lo que necesita el estado de cuenta de un cliente, o null si no tiene documentos. */
    public static function datos(array $D, array $estados, string $codigo): ?array
    {
        $rows = array_values(array_filter($D['detail'], fn ($d) => $d[0] === $codigo));
        $sr = collect($D['summary'])->first(fn ($r) => $r[0] === $codigo);
        if (! $sr || ! $rows) {
            return null;
        }
        $obs = fn ($tipo, $d) => $estados[$tipo][DatosServicio::llave($d)] ?? ['estado' => 'PENDIENTE', 'observacion' => ''];
        $concepto = function ($tipo, $d, $m1, $m2) use ($obs) {
            $c = static::corto($d[13], $m1);
            $o = trim($obs($tipo, $d)['observacion'] ?? '');

            return $o !== '' ? $c.($c !== '' ? ' | ' : '').static::corto($o, $m2) : $c;
        };
        $hoy = Carbon::today();
        $fa = array_values(array_filter($rows, fn ($d) => $d[6] > 0));
        $nc = array_values(array_filter($rows, fn ($d) => $d[6] < 0));
        $venc = array_values(array_filter($fa, fn ($d) => $d[8] > 0 || $d[9] > 0 || $d[10] > 0 || $d[11] > 0 || $d[12] > 0));
        $porVencer = array_values(array_filter($fa, fn ($d) => $d[7] > 0 && ! $d[8] && ! $d[9] && ! $d[10] && ! $d[11] && ! $d[12]));
        $suma = fn ($l) => array_sum(array_column($l, 6));

        return [
            'codigo' => $codigo, 'nombre' => $sr[1], 'sr' => $sr, 'kpis' => $D['kpis'], 'empresa' => $D['empresa'],
            'facturas' => array_map(fn ($d) => $d + ['antig' => static::antiguedad($d), 'concepto' => $concepto('F', $d, 60, 35)], $fa),
            'vencidas' => array_map(fn ($d) => $d + ['dias' => $d[5] ? max(0, Carbon::parse($d[5])->diffInDays($hoy, false)) : 0, 'concepto' => $concepto('F', $d, 48, 25)], $venc),
            'porVencer' => array_map(fn ($d) => $d + ['concepto' => $concepto('F', $d, 55, 28)], $porVencer),
            'notas' => array_map(fn ($d) => $d + ['estadoNc' => self::ETQ_NC[$obs('NC', $d)['estado'] ?? ''] ?? 'Por aplicar', 'concepto' => $concepto('NC', $d, 40, 20)], $nc),
            'tF' => $suma($fa), 'tN' => $suma($nc), 'tV' => $suma($venc), 'tP' => $suma($porVencer),
            'generado' => now()->locale('es')->translatedFormat('d \d\e F \d\e Y'),
        ];
    }

    /**
     * Clientes con cartera vencida a HOY (ecData de la versión «CLIENTES PT CARTERA»): facturas vencidas,
     * días máximos de mora, mora ponderada por valor, vencido, por vencer y notas crédito.
     */
    public static function clientesVencidos(array $D, string $mora = '', string $q = ''): array
    {
        $hoy = Carbon::today();
        $by = [];
        foreach ($D['detail'] as $d) {
            $c = &$by[$d[0]];
            $c ??= ['cod' => $d[0], 'nom' => $d[1], 'nV' => 0, 'vencida' => 0, 'porVencer' => 0, 'nc' => 0, 'maxD' => 0, 'pond' => 0];
            if ($d[6] > 0) {
                $n = $d[5] ? max(0, (int) Carbon::parse($d[5])->diffInDays($hoy, false)) : 0;
                if ($n > 0) {
                    $c['nV']++;
                    $c['vencida'] += $d[6];
                    $c['pond'] += $n * $d[6];
                    $c['maxD'] = max($c['maxD'], $n);
                } else {
                    $c['porVencer'] += $d[6];
                }
            } else {
                $c['nc'] += $d[6];
            }
            unset($c);
        }
        $q = mb_strtolower(trim($q));
        $lista = array_values(array_filter($by, function ($c) use ($mora, $q) {
            if ($c['nV'] <= 0) {
                return false;
            }
            $m = match ($mora) {
                '30' => $c['maxD'] <= 30, '60' => $c['maxD'] > 30 && $c['maxD'] <= 60,
                '90' => $c['maxD'] > 60 && $c['maxD'] <= 90, '91' => $c['maxD'] > 90, default => true,
            };

            return $m && ($q === '' || str_contains(mb_strtolower($c['nom']), $q) || str_contains(mb_strtolower($c['cod']), $q));
        }));
        usort($lista, fn ($a, $b) => $b['vencida'] <=> $a['vencida']);

        return $lista;
    }

    public static function nombreArchivo(array $e, string $ext): string
    {
        $n = preg_replace('/[^a-zA-Z0-9]/', '_', mb_substr($e['nombre'], 0, 22));

        return 'EstadoCuenta_'.$n.'_'.str_replace(' ', '', $e['kpis']['fechaCorteCorta']).'.'.$ext;
    }

    /** Excel del estado de cuenta (misma estructura que expXLS, con números de verdad y formato de pesos). */
    public static function excel(array $e): string
    {
        $emp = $e['empresa'];
        $sr = $e['sr'];
        $ss = new Spreadsheet;
        $h = $ss->getActiveSheet()->setTitle('Estado de Cuenta');
        $f = 1;
        $put = function (array $vals, array $estilo = []) use ($h, &$f) {
            foreach (array_values($vals) as $i => $v) {
                $h->setCellValue([$i + 1, $f], $v);
            }
            if ($estilo) {
                $h->getStyle('A'.$f.':H'.$f)->applyFromArray($estilo);
            }
            $f++;
        };
        $neg = ['font' => ['bold' => true]];
        $cab = ['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F6F8B']]];
        $put([$emp['razonSocial']], ['font' => ['bold' => true, 'size' => 14, 'color' => ['rgb' => '144A5D']]]);
        $put(['NIT: '.$emp['nit'].' | '.$emp['email'].' | Cel: '.$emp['telefono']]);
        $f++;
        $put(['ESTADO DE CUENTA - CARTERA PENDIENTE DE PAGO'], ['font' => ['bold' => true, 'size' => 12]]);
        $put(['Fecha de corte: '.$e['kpis']['fechaCorteLabel']]);
        $f++;
        $put(['Cliente:', $e['nombre'], '', 'Código:', $e['codigo']]);
        $put(['Total:', $sr[2], '', 'Sin vencer:', $sr[3]]);
        $put(['Vencido:', $sr[4], '', '% Vencido:', $sr[10] / 100]);
        $h->getStyle('E'.($f - 1))->getNumberFormat()->setFormatCode('0.0%');
        $put(['NC:', -$sr[12]]);
        foreach (['B'.($f - 4).':B'.($f - 1), 'E'.($f - 3).':E'.($f - 3)] as $r) {
            $h->getStyle($r)->getNumberFormat()->setFormatCode('"$" #,##0;[Red]("$" #,##0)');
        }
        $f++;
        $put(['FACTURAS'], $neg);
        $put(['N', 'Referencia', 'Tipo', 'F.Cont.', 'F.Venc.', 'Valor', 'Antigüedad', 'Observaciones'], $cab);
        $ini = $f;
        foreach ($e['facturas'] as $i => $d) {
            $put([$i + 1, $d[2] ?: '-', $d[3], $d[4], $d[5], $d[6], $d['antig'], $d['concepto']]);
        }
        $put(['', 'SUBTOTAL FACTURAS ('.count($e['facturas']).')', '', '', '', $e['tF'], '', ''], $neg);
        $h->getStyle('F'.$ini.':F'.($f - 1))->getNumberFormat()->setFormatCode('"$" #,##0;[Red]("$" #,##0)');
        if ($e['notas']) {
            $f++;
            $put(['NOTAS CRÉDITO'], $neg);
            $put(['N', 'Referencia NC', 'Tipo', 'F.Cont.', 'F.Venc.', 'Valor NC', 'Estado', 'Concepto'], $cab);
            $ini = $f;
            foreach ($e['notas'] as $i => $d) {
                $put([$i + 1, $d[2] ?: '-', $d[3], $d[4], $d[5], $d[6], $d['estadoNc'], $d['concepto']]);
            }
            $put(['', 'SUBTOTAL NC ('.count($e['notas']).')', '', '', '', $e['tN'], '', ''], $neg);
            $h->getStyle('F'.$ini.':F'.($f - 1))->getNumberFormat()->setFormatCode('"$" #,##0;[Red]("$" #,##0)');
        }
        $f++;
        $put(['TOTAL NETO A PAGAR', '', '', '', '', $sr[2] - $sr[12]], ['font' => ['bold' => true, 'size' => 12, 'color' => ['rgb' => '144A5D']]]);
        $h->getStyle('F'.($f - 1))->getNumberFormat()->setFormatCode('"$" #,##0');
        foreach (['A' => 6, 'B' => 18, 'C' => 12, 'D' => 12, 'E' => 16, 'F' => 20, 'G' => 14, 'H' => 55] as $c => $w) {
            $h->getColumnDimension($c)->setWidth($w);
        }

        return static::binario($ss);
    }

    /** PDF del estado de cuenta (formato de cobro de genPDF). */
    public static function pdf(array $e): string
    {
        return Pdf::setOption(['isFontSubsettingEnabled' => true, 'isRemoteEnabled' => false])->loadView('cartera::pdf.estado-cuenta', ['e' => $e])->setPaper('a4', 'portrait')->output();
    }

    /** Excel de toda la cartera: resumen por cliente, documentos y notas crédito, con estados registrados. */
    public static function excelGeneral(array $D, array $estados): string
    {
        $ss = new Spreadsheet;
        $peso = '"$" #,##0;[Red]-"$" #,##0';
        $hojas = [
            'Por cliente' => [
                ['Código', 'Cliente', 'Total', 'Sin vencer', 'Vencido', '0-30', '31-60', '61-90', '91-120', '>120', '% vencido', 'Docs', 'NC', 'Nivel', 'Acción'],
                array_map(fn ($r) => [$r[0], $r[1], $r[2], $r[3], $r[4], $r[5], $r[6], $r[7], $r[8], $r[9], $r[10] / 100, $r[11], $r[12], DatosServicio::riesgo($r), DatosServicio::ACCIONES[DatosServicio::riesgo($r)]], $D['summary']),
                'CDEFGHIJM', 'K',
            ],
            'Documentos' => [
                ['Código', 'Cliente', 'Referencia', 'Tipo', 'F. contab.', 'F. venc.', 'Saldo', 'Sin vencer', '0-30', '31-60', '61-90', '91-120', '>120', 'Comentario SAP', 'Estado de pago', 'Observación'],
                array_map(function ($d) use ($estados) {
                    $o = $estados[$d[6] < 0 ? 'NC' : 'F'][DatosServicio::llave($d)] ?? [];

                    return [$d[0], $d[1], $d[2], $d[3], $d[4], $d[5], $d[6], $d[7], $d[8], $d[9], $d[10], $d[11], $d[12], $d[13], $o['estado'] ?? 'PENDIENTE', $o['observacion'] ?? ''];
                }, $D['detail']),
                'GHIJKLM', null,
            ],
        ];
        $k = $D['kpis'];
        $i = 0;
        foreach ($hojas as $titulo => [$enc, $filas, $colsPeso, $colPct]) {
            $h = $i++ ? $ss->createSheet() : $ss->getActiveSheet();
            $h->setTitle($titulo);
            $h->fromArray($enc, null, 'A1');
            if ($filas) {
                $h->fromArray($filas, null, 'A2', true);
            }
            $ult = count($filas) + 1;
            $finCol = chr(64 + count($enc));
            $h->getStyle('A1:'.$finCol.'1')->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '18252B']]]);
            foreach (str_split($colsPeso) as $c) {
                $h->getStyle($c.'2:'.$c.$ult)->getNumberFormat()->setFormatCode($peso);
            }
            if ($colPct) {
                $h->getStyle($colPct.'2:'.$colPct.$ult)->getNumberFormat()->setFormatCode('0.0%');
            }
            foreach (range('A', $finCol) as $c) {
                $h->getColumnDimension($c)->setAutoSize(true);
            }
            $h->freezePane('C2');
            $h->setAutoFilter('A1:'.$finCol.$ult);
        }
        $r = $ss->createSheet()->setTitle('Indicadores');
        $r->fromArray([
            ['Indicador', 'Valor'],
            ['Fecha de corte', $k['fechaCorteLabel']], ['Cartera bruta', $k['total']], ['Notas crédito', $k['ncVal']], ['Cartera neta', $k['total'] - $k['ncVal']],
            ['Sin vencer', $k['sinVencer']], ['Vencido', $k['vencido']], ['% sin vencer', $k['pctSinVencer'] / 100], ['% vencido', $k['pctVencido'] / 100],
            ['% vencido > 60 días', $k['pctRiesgo60'] / 100], ['DSO estimado (días)', $k['dso']], ['Meta DSO (días)', $k['dsoMeta']],
            ['Clientes', $k['numClientes']], ['Documentos', $k['numDocs']], ['Clientes 100 % vencidos', $k['clientes100PctVencido']],
        ], null, 'A1');
        $r->getStyle('B3:B7')->getNumberFormat()->setFormatCode($peso);
        $r->getStyle('B8:B10')->getNumberFormat()->setFormatCode('0.0%');
        $r->getStyle('A1:B1')->getFont()->setBold(true);
        $r->getColumnDimension('A')->setWidth(28);
        $r->getColumnDimension('B')->setWidth(22);
        $r->getStyle('B2:B15')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $ss->setActiveSheetIndex(0);

        return static::binario($ss);
    }

    protected static function binario(Spreadsheet $ss): string
    {
        ob_start();
        (new Xlsx($ss))->save('php://output');

        return (string) ob_get_clean();
    }

    public static function antiguedad(array $d): string
    {
        return match (true) {
            $d[12] > 0 => '>120d', $d[11] > 0 => '91-120d', $d[10] > 0 => '61-90d', $d[9] > 0 => '31-60d', $d[8] > 0 => '0-30d', default => 'Sin vencer',
        };
    }

    public static function corto(?string $s, int $m = 80): string
    {
        $r = trim(preg_replace('/ {2,}/', ' ', preg_replace('/[\r\n\t]+/', ' ', (string) $s)));

        return mb_strlen($r) > $m ? mb_substr($r, 0, $m - 1).'...' : $r;
    }

    public static function pesos($v): string
    {
        if (! $v) {
            return '$ -';
        }
        $s = number_format(abs(round($v)), 0, ',', '.');

        return $v < 0 ? '($ '.$s.')' : '$ '.$s;
    }
}

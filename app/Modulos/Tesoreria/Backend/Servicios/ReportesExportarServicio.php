<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Drawing;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Constructor de reportes · exportar a Excel (PhpSpreadsheet) y PDF (dompdf).
 *
 * El Excel guarda números de verdad (se pueden volver a sumar) con formato de pesos, millones o porcentaje,
 * negativos en rojo, semáforo en los cálculos marcados, niveles agrupados (esquema +/−) para los subtotales
 * y, si el navegador las envió, las gráficas como imagen en una segunda hoja.
 */
class ReportesExportarServicio
{
    public const MAX_FILAS_PDF = 1500;

    public const MAX_DETALLE = 50000;

    private const VERDE = 'D1F2E0';

    private const AMARILLO = 'FFF1C2';

    private const ROJO = 'FDE0DE';

    public static function formatoExcel(string $formato, int $decimales = 0): string
    {
        $d = $decimales > 0 ? '.'.str_repeat('0', $decimales) : '';

        return match ($formato) {
            'porcentaje' => '0.0%;[Red]-0.0%',
            'millones' => '#,##0.0,,"M";[Red]-#,##0.0,,"M"',
            'numero' => "#,##0$d;[Red]-#,##0$d",
            default => "\"$\" #,##0$d;[Red]-\"$\" #,##0$d",
        };
    }

    /** Texto del filtro aplicado: «Proyecto: A, B · Mes: excepto Enero». */
    public static function textoFiltros(array $config, ConstructorConsultaServicio $consulta): string
    {
        $campos = $consulta->campos($config['fuente']);
        $partes = [];
        foreach ($config['filtros'] as $f) {
            if (! $f['valores']) {
                continue;
            }
            $vals = array_map(fn ($v) => $consulta->etiqueta($f['campo'], $v, $config['fuente']), $f['valores']);
            $txt = count($vals) > 6 ? implode(', ', array_slice($vals, 0, 6)).' y '.(count($vals) - 6).' más' : implode(', ', $vals);
            $partes[] = ($campos[$f['campo']]['etiqueta'] ?? $f['campo']).': '.($f['modo'] === 'excluir' ? 'excepto ' : '').$txt;
        }

        return $partes ? implode(' · ', $partes) : 'Sin filtros';
    }

    public static function semaforo(?float $v, array $config): ?string
    {
        if ($v === null) {
            return null;
        }

        return $v < $config['colores']['rojo'] ? 'rojo' : ($v < $config['colores']['amarillo'] ? 'amarillo' : 'verde');
    }

    /* ───────────── Excel ───────────── */

    public function excel(array $res, array $config, array $meta, array $imagenes = []): StreamedResponse
    {
        $libro = new Spreadsheet;
        $libro->getProperties()->setCreator('EcoGestion')->setTitle($meta['nombre']);
        $h = $libro->getActiveSheet();
        $h->setTitle('Reporte');
        $cols = $res['columnas'];
        $ultima = Coordinate::stringFromColumnIndex(count($cols) + 1);

        // Auditoría 2026-12: nombre, descripción y títulos vienen del usuario → texto explícito (sin fórmulas).
        $h->setCellValueExplicit('A1', $meta['nombre'], DataType::TYPE_STRING)->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $h->setCellValueExplicit('A2', trim(($meta['descripcion'] ?? '')), DataType::TYPE_STRING);
        $h->setCellValue('A3', 'Datos: '.($res['carga']['etiqueta'] ?? '').' · '.$meta['filtros'].' · Generado el '.now()->format('d/m/Y H:i'));
        $h->getStyle('A2:A3')->getFont()->setItalic(true)->getColor()->setRGB('667085');

        $fila = 5;
        $h->setCellValue("A$fila", implode(' › ', $res['encabezados']['filas']) ?: 'Total');
        foreach ($cols as $j => $c) {
            $h->setCellValueExplicit(Coordinate::stringFromColumnIndex($j + 2).$fila, $c['etiqueta'], DataType::TYPE_STRING);
        }
        $enc = $h->getStyle("A$fila:$ultima$fila");
        $enc->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $enc->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0D7A5F');
        $enc->getAlignment()->setWrapText(true)->setVertical(Alignment::VERTICAL_CENTER);
        $h->getStyle('B'.$fila.':'.$ultima.$fila)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        $h->freezePane('B'.($fila + 1));

        $niveles = max(1, count($res['encabezados']['filas']));
        foreach ($res['filas'] as $f) {
            $fila++;
            $sangria = max(0, $f['nivel'] - 1);
            $h->setCellValueExplicit("A$fila", $f['etiqueta'], DataType::TYPE_STRING);
            $h->getStyle("A$fila")->getAlignment()->setIndent($sangria * 2);
            if ($f['celdas'] !== null) {
                foreach ($cols as $j => $c) {
                    $v = $f['celdas'][$j] ?? null;
                    $celda = Coordinate::stringFromColumnIndex($j + 2).$fila;
                    if ($v === null) {
                        continue;
                    }
                    $h->setCellValue($celda, $v);
                    $fmt = $f['tipo'] === 'calculo' ? ($f['formato'] ?? 'porcentaje') : ($c['formato'] ?? 'moneda');
                    $h->getStyle($celda)->getNumberFormat()->setFormatCode(self::formatoExcel($fmt, $config['formato']['decimales']));
                    $sem = ($f['tipo'] === 'calculo' && ! empty($f['semaforo'])) || ($c['tipo'] === 'calculo' && ! empty($c['semaforo']));
                    if ($sem && ($s = self::semaforo($v, $config))) {
                        $h->getStyle($celda)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB(['verde' => self::VERDE, 'amarillo' => self::AMARILLO, 'rojo' => self::ROJO][$s]);
                    }
                }
            }
            $estilo = $h->getStyle("A$fila:$ultima$fila");
            if (in_array($f['tipo'], ['grupo', 'encabezado', 'subtotal'], true)) {
                $estilo->getFont()->setBold(true);
                if ($f['nivel'] === 1) {
                    $estilo->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('EEF4F1');
                }
            } elseif ($f['tipo'] === 'total') {
                $estilo->getFont()->setBold(true);
                $estilo->getBorders()->getTop()->setBorderStyle(Border::BORDER_MEDIUM);
                $estilo->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('DDEBE5');
            } elseif ($f['tipo'] === 'calculo') {
                $estilo->getFont()->setBold(true)->setItalic(true);
            }
            // Esquema (+/−) de Excel: cada nivel de detalle queda agrupado bajo su grupo.
            $nivelEsquema = in_array($f['tipo'], ['hoja', 'grupo', 'encabezado'], true) ? $f['nivel'] - 1 : ($f['tipo'] === 'subtotal' ? $f['nivel'] - 1 : 0);
            if ($nivelEsquema > 0 && $niveles > 1) {
                $h->getRowDimension($fila)->setOutlineLevel(min(7, $nivelEsquema));
            }
        }
        $h->getColumnDimension('A')->setWidth(min(70, 22 + 8 * $niveles));
        for ($j = 2; $j <= count($cols) + 1; $j++) {
            $h->getColumnDimension(Coordinate::stringFromColumnIndex($j))->setWidth(17);
        }
        $h->setShowSummaryBelow(false);

        if ($imagenes) {
            $g = $libro->createSheet();
            $g->setTitle('Gráficas');
            $y = 1;
            foreach ($imagenes as $i => $img) {
                $archivo = $this->imagenTemporal($img['datos']);
                if (! $archivo) {
                    continue;
                }
                $g->setCellValueExplicit("A$y", $img['titulo'] ?: 'Gráfica '.($i + 1), DataType::TYPE_STRING)->getStyle("A$y")->getFont()->setBold(true);
                $d = new Drawing;
                $d->setPath($archivo)->setCoordinates('A'.($y + 1))->setHeight(320)->setWorksheet($g);
                $y += 19;
            }
        }
        $libro->setActiveSheetIndex(0);

        return response()->streamDownload(function () use ($libro) {
            (new Xlsx($libro))->save('php://output');
        }, $this->nombreArchivo($meta['nombre'], 'xlsx'), ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'no-store']);
    }

    /** Detalle de movimientos (drill-down) a Excel. */
    public function excelDetalle(Builder $q, array $columnas, string $titulo, string $subtitulo): StreamedResponse
    {
        $libro = new Spreadsheet;
        $h = $libro->getActiveSheet();
        $h->setTitle('Movimientos');
        // Auditoría 2026-12: título y subtítulo como texto explícito (sin fórmulas).
        $h->setCellValueExplicit('A1', $titulo, DataType::TYPE_STRING)->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $h->setCellValueExplicit('A2', $subtitulo, DataType::TYPE_STRING)->getStyle('A2')->getFont()->setItalic(true);
        $claves = array_keys($columnas);
        $ultima = Coordinate::stringFromColumnIndex(count($claves));
        foreach (array_values($columnas) as $j => $et) {
            $h->setCellValue(Coordinate::stringFromColumnIndex($j + 1).'4', $et);
        }
        $enc = $h->getStyle("A4:{$ultima}4");
        $enc->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $enc->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0D7A5F');
        $r = 4;
        foreach ($q->limit(self::MAX_DETALLE)->cursor() as $m) {
            $r++;
            foreach ($claves as $j => $k) {
                $v = $m->$k ?? null;
                $col = Coordinate::stringFromColumnIndex($j + 1);
                if (in_array($k, ['debito', 'credito', 'saldo'], true)) {
                    $h->setCellValue("$col$r", (float) $v);
                } elseif ($k === 'fecha' && $v) {
                    $h->setCellValue("$col$r", Date::PHPToExcel(new \DateTime(substr($v, 0, 10))));
                } else {
                    $h->setCellValueExplicit("$col$r", (string) $v, DataType::TYPE_STRING);
                }
            }
        }
        foreach ($claves as $j => $k) {
            $col = Coordinate::stringFromColumnIndex($j + 1);
            if (in_array($k, ['debito', 'credito', 'saldo'], true)) {
                $h->getStyle("{$col}5:$col".max(5, $r))->getNumberFormat()->setFormatCode(self::formatoExcel('moneda', 0));
                $h->getColumnDimension($col)->setWidth(17);
            } elseif ($k === 'fecha') {
                $h->getStyle("{$col}5:$col".max(5, $r))->getNumberFormat()->setFormatCode('dd/mm/yyyy');
                $h->getColumnDimension($col)->setWidth(12);
            } else {
                $h->getColumnDimension($col)->setWidth(in_array($k, ['comentarios', 'nombre_cuenta', 'tercero', 'contrato'], true) ? 34 : 16);
            }
        }
        if ($r > 4) {
            $h->setAutoFilter("A4:$ultima$r");
            $tot = $r + 1;
            $h->setCellValue("A$tot", 'Total')->getStyle("A$tot:$ultima$tot")->getFont()->setBold(true);
            foreach ($claves as $j => $k) {
                if (in_array($k, ['debito', 'credito', 'saldo'], true)) {
                    $col = Coordinate::stringFromColumnIndex($j + 1);
                    $h->setCellValue("$col$tot", "=SUBTOTAL(9,{$col}5:$col$r)");
                    $h->getStyle("$col$tot")->getNumberFormat()->setFormatCode(self::formatoExcel('moneda', 0));
                }
            }
        }
        $h->freezePane('A5');

        return response()->streamDownload(function () use ($libro) {
            (new Xlsx($libro))->save('php://output');
        }, $this->nombreArchivo($titulo, 'xlsx'), ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'Cache-Control' => 'no-store']);
    }

    /* ───────────── PDF ───────────── */

    public function pdf(array $res, array $config, array $meta, array $imagenes = [])
    {
        $recortado = count($res['filas']) > self::MAX_FILAS_PDF;
        if ($recortado) {
            $res['filas'] = array_slice($res['filas'], 0, self::MAX_FILAS_PDF);
        }
        $imgs = array_values(array_filter(array_map(fn ($i) => $this->imagenValida($i['datos'] ?? '') ? $i : null, $imagenes)));
        $pdf = Pdf::loadView('tesoreria::reportes.pdf', [
            'res' => $res, 'config' => $config, 'meta' => $meta, 'imagenes' => $imgs, 'recortado' => $recortado,
            'marca' => config('areas.brand.name', 'EcoGestion'), 'empresa' => config('areas.brand.company', ''),
        ])->setPaper('letter', count($res['columnas']) > 5 ? 'landscape' : 'portrait');

        return $pdf->download($this->nombreArchivo($meta['nombre'], 'pdf'));
    }

    /** Número con el formato del reporte, para el PDF (1.234.567 · 12,5% · 1,2 M). */
    public static function numero(?float $v, string $formato, int $decimales = 0): string
    {
        if ($v === null) {
            return '—';
        }

        return match ($formato) {
            'porcentaje' => number_format($v * 100, 1, ',', '.').'%',
            'millones' => number_format($v / 1e6, 1, ',', '.').' M',
            'numero' => number_format($v, $decimales, ',', '.'),
            default => '$ '.number_format($v, $decimales, ',', '.'),
        };
    }

    /* ───────────── Utilidades ───────────── */

    /** Solo se aceptan PNG/JPEG en base64 de hasta 3 MB (las gráficas que envía el navegador). */
    private function imagenValida(string $datos): bool
    {
        return (bool) preg_match('#^data:image/(png|jpeg);base64,[A-Za-z0-9+/=]+$#', $datos) && strlen($datos) < 4_000_000;
    }

    private function imagenTemporal(string $datos): ?string
    {
        if (! $this->imagenValida($datos)) {
            return null;
        }
        $bin = base64_decode(substr($datos, strpos($datos, ',') + 1), true);
        if ($bin === false || @getimagesizefromstring($bin) === false) {
            return null;
        }
        $base = tempnam(sys_get_temp_dir(), 'figr');
        $archivo = $base.'.png';
        file_put_contents($archivo, $bin);
        register_shutdown_function(function () use ($base, $archivo) {
            @unlink($archivo);
            @unlink($base);
        });

        return $archivo;
    }

    private function nombreArchivo(string $nombre, string $ext): string
    {
        $base = trim(preg_replace('/[^A-Za-z0-9]+/', '-', Str::ascii($nombre)), '-') ?: 'reporte';

        return mb_substr($base, 0, 80).'-'.now()->format('Ymd-Hi').'.'.$ext;
    }
}

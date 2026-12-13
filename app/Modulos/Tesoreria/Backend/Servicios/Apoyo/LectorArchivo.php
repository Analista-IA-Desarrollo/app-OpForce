<?php

namespace App\Modulos\Tesoreria\Backend\Servicios\Apoyo;

use DateTimeImmutable;
use Generator;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;
use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Lee hojas de cálculo grandes sin cargarlas completas en memoria y SIN ejecutar fórmulas ni macros.
 *
 *  - .xlsx → lector propio en streaming (ZipArchive + XMLReader): toma el valor calculado guardado en la celda
 *            (<v>), nunca la fórmula. 50.000 filas × 47 columnas se leen en pocos segundos con poca memoria.
 *  - .xls  → PhpSpreadsheet en modo solo datos (setReadDataOnly), por bloques de filas.
 *  - .csv  → fgetcsv, detectando separador (; , tab) y codificación (UTF-8 o Windows-1252).
 *
 * Valores que entrega: string, int|float, bool, null, DateTimeImmutable (celdas con formato de fecha) y
 * los errores de Excel como texto ('#N/A', '#REF!'…).
 */
class LectorArchivo
{
    protected string $tipo;

    protected ?array $hojasXlsx = null;

    protected ?array $textos = null;

    protected ?array $estilosFecha = null;

    public function __construct(protected string $ruta, ?string $extension = null)
    {
        $this->tipo = strtolower($extension ?: pathinfo($ruta, PATHINFO_EXTENSION));
        if (! in_array($this->tipo, ['xlsx', 'xls', 'csv', 'txt'], true)) {
            throw new RuntimeException('Tipo de archivo no permitido: use Excel (.xlsx, .xls) o CSV.');
        }
    }

    /** Nombres de las hojas (un CSV tiene una sola hoja: «CSV»). */
    public function hojas(): array
    {
        return match ($this->tipo) {
            'xlsx' => array_keys($this->hojasXlsx()),
            'xls' => IOFactory::createReader('Xls')->listWorksheetNames($this->ruta),
            default => ['CSV'],
        };
    }

    /**
     * Recorre las filas de una hoja: [número de fila (1-n), [índice de columna 0-n => valor]].
     * Las filas totalmente vacías de un .xlsx no se entregan (no existen en el archivo).
     */
    public function filas(string $hoja, int $desde = 1, ?int $hasta = null): Generator
    {
        $gen = match ($this->tipo) {
            'xlsx' => $this->filasXlsx($hoja),
            'xls' => $this->filasXls($hoja),
            default => $this->filasCsv(),
        };
        foreach ($gen as $n => $fila) {
            if ($n < $desde) {
                continue;
            }
            if ($hasta !== null && $n > $hasta) {
                break;
            }
            yield $n => $fila;
        }
    }

    /** Filas que declara la hoja (<dimension> del .xlsx); null si no se sabe sin leerla completa. */
    public function filasDeclaradas(string $hoja): ?int
    {
        if ($this->tipo !== 'xlsx' || ! isset($this->hojasXlsx()[$hoja])) {
            return null;
        }
        $x = new XMLReader;
        $x->open('zip://'.$this->ruta.'#'.$this->hojasXlsx()[$hoja], null, LIBXML_NONET);
        $n = null;
        while ($x->read()) {
            if ($x->nodeType === XMLReader::ELEMENT && $x->localName === 'dimension') {
                $n = preg_match('/(\d+)$/', (string) $x->getAttribute('ref'), $m) ? (int) $m[1] : null;
                break;
            }
            if ($x->nodeType === XMLReader::ELEMENT && $x->localName === 'sheetData') {
                break;
            }
        }
        $x->close();

        return $n;
    }

    /* ───────────────────────────── XLSX en streaming ───────────────────────────── */

    protected function zip(): ZipArchive
    {
        $zip = new ZipArchive;
        if ($zip->open($this->ruta) !== true) {
            throw new RuntimeException('El archivo no es un Excel válido (.xlsx). Ábralo en Excel y guárdelo de nuevo como «Libro de Excel».');
        }

        return $zip;
    }

    protected function hojasXlsx(): array
    {
        if ($this->hojasXlsx !== null) {
            return $this->hojasXlsx;
        }
        $zip = $this->zip();
        $libro = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');
        $zip->close();
        if (! $libro || ! $rels) {
            throw new RuntimeException('El archivo no tiene la estructura de un libro de Excel.');
        }
        $destinos = [];
        $r = simplexml_load_string($rels);
        foreach ($r->Relationship as $rel) {
            $t = ltrim((string) $rel['Target'], '/');
            $destinos[(string) $rel['Id']] = str_starts_with($t, 'xl/') ? $t : 'xl/'.$t;
        }
        $x = simplexml_load_string($libro);
        $x->registerXPathNamespace('m', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');
        $hojas = [];
        foreach ($x->xpath('//m:sheets/m:sheet') as $s) {
            $id = (string) $s->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')['id'];
            if (isset($destinos[$id])) {
                $hojas[(string) $s['name']] = $destinos[$id];
            }
        }

        return $this->hojasXlsx = $hojas;
    }

    /** Textos compartidos (sharedStrings.xml), leídos en streaming. */
    protected function textos(): array
    {
        if ($this->textos !== null) {
            return $this->textos;
        }
        $this->textos = [];
        $zip = $this->zip();
        $existe = $zip->locateName('xl/sharedStrings.xml') !== false;
        $zip->close();
        if (! $existe) {
            return $this->textos;
        }
        $x = new XMLReader;
        $x->open('zip://'.$this->ruta.'#xl/sharedStrings.xml', null, LIBXML_NONET | LIBXML_COMPACT);
        $actual = null;
        $enFonetica = false;
        while ($x->read()) {
            if ($x->nodeType === XMLReader::ELEMENT) {
                if ($x->localName === 'si') {
                    $actual = '';
                } elseif ($x->localName === 'rPh') {
                    $enFonetica = true;
                } elseif ($x->localName === 't' && $actual !== null && ! $enFonetica) {
                    $actual .= $x->readString();
                }
            } elseif ($x->nodeType === XMLReader::END_ELEMENT) {
                if ($x->localName === 'si') {
                    $this->textos[] = $actual;
                    $actual = null;
                } elseif ($x->localName === 'rPh') {
                    $enFonetica = false;
                }
            }
        }
        $x->close();

        return $this->textos;
    }

    /** Índices de estilo (cellXfs) cuyo formato numérico es de fecha. */
    protected function estilosFecha(): array
    {
        if ($this->estilosFecha !== null) {
            return $this->estilosFecha;
        }
        $this->estilosFecha = [];
        $zip = $this->zip();
        $xml = $zip->getFromName('xl/styles.xml');
        $zip->close();
        if (! $xml) {
            return $this->estilosFecha;
        }
        $s = simplexml_load_string($xml);
        $propios = [];
        if (isset($s->numFmts)) {
            foreach ($s->numFmts->numFmt as $f) {
                $codigo = preg_replace('/"[^"]*"|\[[^\]]*\]|\\\\./', '', (string) $f['formatCode']);
                $propios[(int) $f['numFmtId']] = (bool) preg_match('/[dmy]/i', $codigo) && ! preg_match('/^[#0.,%\s]+$/', $codigo);
            }
        }
        $i = 0;
        if (isset($s->cellXfs)) {
            foreach ($s->cellXfs->xf as $xf) {
                $id = (int) $xf['numFmtId'];
                if (($id >= 14 && $id <= 22) || ($id >= 45 && $id <= 47) || ($propios[$id] ?? false)) {
                    $this->estilosFecha[$i] = true;
                }
                $i++;
            }
        }

        return $this->estilosFecha;
    }

    protected function filasXlsx(string $hoja): Generator
    {
        $hojas = $this->hojasXlsx();
        if (! isset($hojas[$hoja])) {
            throw new RuntimeException('El archivo no tiene la hoja «'.$hoja.'».');
        }
        $textos = $this->textos();
        $fechas = $this->estilosFecha();
        $x = new XMLReader;
        $x->open('zip://'.$this->ruta.'#'.$hojas[$hoja], null, LIBXML_NONET | LIBXML_COMPACT | LIBXML_PARSEHUGE);
        $fila = null;
        $n = 0;
        $col = 0;
        $tipo = null;
        $estilo = null;
        while ($x->read()) {
            if ($x->nodeType === XMLReader::ELEMENT) {
                switch ($x->localName) {
                    case 'row':
                        $n = (int) ($x->getAttribute('r') ?: $n + 1);
                        $fila = [];
                        $col = -1;
                        if ($x->isEmptyElement) {
                            $fila = null;
                        }
                        break;
                    case 'c':
                        $ref = $x->getAttribute('r');
                        $col = $ref ? self::columnaIndice($ref) : $col + 1;
                        $tipo = $x->getAttribute('t');
                        $estilo = $x->getAttribute('s');
                        break;
                    case 'v':
                        if ($fila !== null) {
                            $fila[$col] = $this->valorXlsx($x->readString(), $tipo, $estilo, $textos, $fechas);
                        }
                        break;
                    case 'is':
                        if ($fila !== null) {
                            $fila[$col] = $this->textoInline($x);
                        }
                        break;
                }
            } elseif ($x->nodeType === XMLReader::END_ELEMENT && $x->localName === 'row' && $fila !== null) {
                $fila = array_filter($fila, fn ($v) => $v !== null && $v !== '');
                if ($fila) {
                    yield $n => $fila;
                }
                $fila = null;
            }
        }
        $x->close();
    }

    protected function textoInline(XMLReader $x): string
    {
        $t = '';
        $prof = $x->depth;
        while ($x->read() && $x->depth > $prof) {
            if ($x->nodeType === XMLReader::ELEMENT && $x->localName === 't') {
                $t .= $x->readString();
            }
        }

        return $t;
    }

    protected function valorXlsx(string $v, ?string $tipo, ?string $estilo, array $textos, array $fechas): mixed
    {
        switch ($tipo) {
            case 's':
                return $textos[(int) $v] ?? '';
            case 'str':
            case 'e':
                return $v;
            case 'b':
                return $v === '1';
        }
        if ($v === '' || ! is_numeric($v)) {
            return $v;
        }
        $num = str_contains($v, '.') || stripos($v, 'e') !== false ? (float) $v : (int) $v;
        if ($estilo !== null && isset($fechas[(int) $estilo])) {
            return self::fechaDeSerial((float) $num);
        }

        return $num;
    }

    public static function fechaDeSerial(float $serial): ?DateTimeImmutable
    {
        if ($serial < 1 || $serial > 2958465) {
            return null;
        }

        return DateTimeImmutable::createFromMutable(FechaExcel::excelToDateTimeObject($serial));
    }

    /** «AB12» → 27 (índice 0). */
    public static function columnaIndice(string $ref): int
    {
        $letras = strtoupper(preg_replace('/\d+/', '', $ref));
        $n = 0;
        for ($i = 0; $i < strlen($letras); $i++) {
            $n = $n * 26 + (ord($letras[$i]) - 64);
        }

        return $n - 1;
    }

    /* ───────────────────────────── XLS ───────────────────────────── */

    protected function filasXls(string $hoja): Generator
    {
        $lector = IOFactory::createReader('Xls');
        $lector->setReadDataOnly(true);
        $lector->setLoadSheetsOnly([$hoja]);
        $libro = $lector->load($this->ruta);
        $ws = $libro->getSheetByName($hoja) ?? throw new RuntimeException('El archivo no tiene la hoja «'.$hoja.'».');
        foreach ($ws->getRowIterator() as $fila) {
            $vals = [];
            foreach ($fila->getCellIterator() as $celda) {
                $v = $celda->getValue();
                if ($v === null || $v === '') {
                    continue;
                }
                $i = self::columnaIndice($celda->getColumn());
                $vals[$i] = (is_numeric($v) && Date::isDateTime($celda)) ? self::fechaDeSerial((float) $v) : $v;
            }
            if ($vals) {
                yield $fila->getRowIndex() => $vals;
            }
        }
        $libro->disconnectWorksheets();
    }

    /* ───────────────────────────── CSV ───────────────────────────── */

    protected function filasCsv(): Generator
    {
        $h = fopen($this->ruta, 'r');
        if (! $h) {
            throw new RuntimeException('No se pudo abrir el archivo CSV.');
        }
        $primera = (string) fgets($h);
        rewind($h);
        if (str_starts_with($primera, "\xEF\xBB\xBF")) {
            fread($h, 3);
        }
        $sep = collect([';' => substr_count($primera, ';'), ',' => substr_count($primera, ','), "\t" => substr_count($primera, "\t")])->sortDesc()->keys()->first();
        $n = 0;
        while (($fila = fgetcsv($h, 0, $sep, '"', '')) !== false) {
            $n++;
            $vals = [];
            foreach ($fila as $i => $v) {
                if ($v === null || $v === '') {
                    continue;
                }
                if (! mb_check_encoding($v, 'UTF-8')) {
                    $v = mb_convert_encoding($v, 'UTF-8', 'Windows-1252');
                }
                $vals[$i] = $v;
            }
            if ($vals) {
                yield $n => $vals;
            }
        }
        fclose($h);
    }
}

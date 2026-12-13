<?php

namespace App\Modulos\Tic\Backend\Servicios\Importacion;

use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;
use RuntimeException;

/**
 * Lee un .xlsx (exportado de Google Sheets: Archivo → Descargar → Microsoft Excel) con PhpSpreadsheet.
 * Las celdas con formato de fecha llegan como DateTimeImmutable (hora local de Colombia); lo demás, tal cual.
 */
class LectorLibro
{
    /** @var array<string,list<list<mixed>>> */
    protected array $hojas = [];

    public function __construct(public readonly string $ruta)
    {
        if (! is_file($ruta)) {
            throw new RuntimeException("No encontré el archivo $ruta.");
        }
        $libro = IOFactory::load($ruta);
        foreach ($libro->getWorksheetIterator() as $hoja) {
            $filas = [];
            foreach ($hoja->getRowIterator() as $fila) {
                $vals = [];
                $hayAlgo = false;
                $celdas = $fila->getCellIterator();
                $celdas->setIterateOnlyExistingCells(false);
                foreach ($celdas as $celda) {
                    $v = $celda->getValue();
                    if (is_string($v) && str_starts_with($v, '=')) {
                        $v = $celda->getCalculatedValue();
                    }
                    // entero 0..366 = año 1900: es un número con formato de fecha en el Sheet (p. ej. Calificacion 0 → 30/12/1899), no una fecha
                    if ((is_int($v) || is_float($v)) && ! ($v >= 0 && $v < 367 && floor($v) == $v) && FechaExcel::isDateTime($celda)) {
                        $d = FechaExcel::excelToDateTimeObject($v);
                        $v = Fecha::leer($d->format('Y-m-d H:i:s'));
                    }
                    if ($v instanceof RichText) {
                        $v = $v->getPlainText();
                    }
                    $hayAlgo = $hayAlgo || ($v !== null && $v !== '');
                    $vals[] = $v;
                }
                $filas[] = $hayAlgo ? $vals : [];
            }
            while ($filas && end($filas) === []) {
                array_pop($filas);
            }
            $this->hojas[$hoja->getTitle()] = $filas;
        }
        $libro->disconnectWorksheets();
    }

    /** @return list<string> */
    public function nombres(): array
    {
        return array_keys($this->hojas);
    }

    /** Busca una pestaña sin distinguir mayúsculas ni tildes; null si no está. */
    public function nombreDe(string $nombre): ?string
    {
        $k = Texto::encabezado($nombre);
        foreach (array_keys($this->hojas) as $h) {
            if (Texto::encabezado($h) === $k) {
                return $h;
            }
        }

        return null;
    }

    public function tiene(string $nombre): bool
    {
        return $this->nombreDe($nombre) !== null;
    }

    /** Filas crudas de una pestaña. */
    public function filas(string $nombre): array
    {
        $h = $this->nombreDe($nombre);

        return $h === null ? [] : $this->hojas[$h];
    }

    /**
     * Filas de una pestaña con encabezado en la fila 1, como arreglos campo => valor (orden de columnas libre).
     * Devuelve ['encabezados' => [...], 'filas' => [...], 'faltan' => [columnas esperadas que no están]].
     */
    public function tabla(string $nombre, array $esperadas = []): array
    {
        $filas = $this->filas($nombre);
        if (! $filas) {
            return ['encabezados' => [], 'filas' => [], 'faltan' => $esperadas];
        }
        $enc = array_map(fn ($v) => trim((string) $v), $filas[0]);
        $idx = [];
        foreach ($enc as $i => $e) {
            if ($e !== '' && ! isset($idx[$e])) {
                $idx[$e] = $i;
            }
        }
        // admite encabezados con otra capitalización o tildes
        foreach ($esperadas as $e) {
            if (! isset($idx[$e])) {
                foreach ($enc as $i => $x) {
                    if (Texto::encabezado($x) === Texto::encabezado($e)) {
                        $idx[$e] = $i;
                        break;
                    }
                }
            }
        }
        $out = [];
        foreach (array_slice($filas, 1) as $n => $f) {
            if ($f === []) {
                continue;
            }
            $r = ['_fila' => $n + 2];
            foreach ($idx as $campo => $i) {
                $r[$campo] = $f[$i] ?? null;
            }
            $out[] = $r;
        }

        return ['encabezados' => $enc, 'filas' => $out, 'faltan' => array_values(array_filter($esperadas, fn ($e) => ! isset($idx[$e])))];
    }
}

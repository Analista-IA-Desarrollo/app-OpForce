<?php

namespace App\Nucleo\Backend\Servicios\CargaMasiva;

use App\Nucleo\Backend\Contratos\ImportadorExcel;
use App\Nucleo\Backend\Modelos\CargaMasiva;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;
use RuntimeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Cargas masivas por Excel (Sistema › Cargas masivas). Lo común a todas: plantilla, lectura,
 * limpieza de valores, revisión sin guardar, guardado fila por fila, archivo de errores e historial.
 * Lo propio de cada carga lo pone su ImportadorExcel (config/cargas_masivas.php).
 *
 * Flujo: plantilla() → el usuario llena → leer() → revisar() (todo dentro de una transacción que se
 * deshace: se ve qué se crearía, qué se actualizaría y qué tiene error, igual que al guardar) →
 * confirmar() (cada fila en su propia transacción: las buenas se guardan aunque otras tengan error).
 */
class CargaMasivaServicio
{
    public const TIPOS = ['texto', 'numero', 'entero', 'fecha', 'sino', 'lista', 'correo'];

    /** @return array<string, class-string<ImportadorExcel>> */
    public static function registrados(): array
    {
        return (array) config('cargas_masivas.importadores', []);
    }

    public static function importador(string $tipo): ImportadorExcel
    {
        $clase = self::registrados()[$tipo] ?? null;
        abort_unless($clase && class_exists($clase), 404, 'No existe esa carga masiva.');
        $i = app($clase);
        abort_unless($i instanceof ImportadorExcel, 500, 'La carga «'.$tipo.'» no es un ImportadorExcel.');

        return $i;
    }

    /** Las cargas que el usuario puede usar: [tipo => ImportadorExcel]. */
    public static function disponibles($usuario = null): array
    {
        $usuario ??= auth()->user();
        $out = [];
        foreach (self::registrados() as $tipo => $clase) {
            try {
                $i = self::importador($tipo);
                if ($i->puede($usuario)) {
                    $out[$tipo] = $i;
                }
            } catch (Throwable $e) {
                report($e);
            }
        }

        return $out;
    }

    /** Columnas con los valores por defecto completos. */
    public static function columnas(ImportadorExcel $i): array
    {
        return array_map(fn ($c) => $c + ['requerido' => false, 'tipo' => 'texto', 'lista' => [], 'sugerencias' => [], 'ayuda' => '', 'ejemplo' => '', 'alias' => [], 'largo' => null], $i->columnas());
    }

    // ─── Plantilla ────────────────────────────────────────────────────────

    /**
     * Libro con la hoja «Datos» (encabezados, listas desplegables, notas con la ayuda), «Instrucciones»
     * y «Listas». Con $conDatos se llena con los registros actuales para editarlos y volver a subir.
     */
    public static function plantilla(ImportadorExcel $i, bool $conDatos = false): Spreadsheet
    {
        $cols = self::columnas($i);
        $libro = new Spreadsheet;
        $libro->getProperties()->setTitle($i->titulo())->setCreator(config('areas.brand.name', 'OpForce'));
        $hoja = $libro->getActiveSheet()->setTitle('Datos');
        $listas = $libro->createSheet()->setTitle('Listas');
        $nLista = 0;
        $filas = [];
        if ($conDatos) {
            foreach ($i->filasActuales() ?? [] as $f) {
                $filas[] = $f;
            }
        }
        $maxFila = max(1000, count($filas) + 200);

        foreach ($cols as $n => $c) {
            $letra = Coordinate::stringFromColumnIndex($n + 1);
            $hoja->setCellValue($letra.'1', $c['titulo'].($c['requerido'] ? ' *' : ''));
            $hoja->getColumnDimension($letra)->setWidth(max(12, min(42, mb_strlen($c['titulo']) + 6)));
            $nota = trim(($c['requerido'] ? 'Obligatoria. ' : '').$c['ayuda'].($c['lista'] ? ' Elija de la lista.' : '').($c['ejemplo'] !== '' ? ' Ej.: '.$c['ejemplo'] : ''));
            if ($nota !== '') {
                $hoja->getComment($letra.'1')->getText()->createTextRun($nota);
                $hoja->getComment($letra.'1')->setWidth('260pt')->setHeight('90pt');
            }
            $rango = $letra.'2:'.$letra.$maxFila;
            $opciones = $c['tipo'] === 'lista' ? $c['lista'] : $c['sugerencias'];
            if ($opciones && in_array($c['tipo'], ['lista', 'texto'], true)) {
                // lista: solo esos valores · sugerencias (texto): lista desplegable que admite otros valores
                $nLista++;
                $col = Coordinate::stringFromColumnIndex($nLista);
                $listas->setCellValue($col.'1', $c['titulo']);
                foreach (array_values($opciones) as $k => $v) {
                    $listas->setCellValueExplicit($col.($k + 2), (string) $v, DataType::TYPE_STRING);
                }
                $dv = new DataValidation;
                $dv->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)->setShowErrorMessage(true)
                    ->setErrorStyle($c['tipo'] === 'lista' ? DataValidation::STYLE_STOP : DataValidation::STYLE_INFORMATION)->setErrorTitle($c['titulo'])
                    ->setError($c['tipo'] === 'lista' ? 'Elija un valor de la lista.' : 'No está en la lista: se guardará tal como lo escribió.')
                    ->setFormula1("'Listas'!\$".$col.'$2:$'.$col.'$'.(count($opciones) + 1));
                $hoja->setDataValidation($rango, $dv);
            } elseif ($c['tipo'] === 'sino') {
                $dv = new DataValidation;
                $dv->setType(DataValidation::TYPE_LIST)->setAllowBlank(true)->setShowDropDown(true)->setFormula1('"Sí,No"');
                $hoja->setDataValidation($rango, $dv);
            } elseif ($c['tipo'] === 'fecha') {
                $hoja->getStyle($rango)->getNumberFormat()->setFormatCode('yyyy-mm-dd');
            }
            if ($c['tipo'] === 'texto' || $c['tipo'] === 'correo') {
                $hoja->getStyle($rango)->getNumberFormat()->setFormatCode('@');
            }
        }
        $ultima = Coordinate::stringFromColumnIndex(count($cols));
        $hoja->getStyle('A1:'.$ultima.'1')->applyFromArray([
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '17243D']],
        ]);
        foreach ($cols as $n => $c) {
            if ($c['requerido']) {
                $hoja->getStyle(Coordinate::stringFromColumnIndex($n + 1).'1')->getFill()->getStartColor()->setRGB('18509E');
            }
        }
        $hoja->freezePane('A2');
        $hoja->setAutoFilter('A1:'.$ultima.'1');

        foreach ($filas as $k => $f) {
            foreach ($cols as $n => $c) {
                $v = $f[$c['clave']] ?? null;
                if ($v === null || $v === '') {
                    continue;
                }
                $celda = Coordinate::stringFromColumnIndex($n + 1).($k + 2);
                if (in_array($c['tipo'], ['numero', 'entero'], true) && is_numeric($v)) {
                    $hoja->setCellValue($celda, $v + 0);
                } else {
                    $hoja->setCellValueExplicit($celda, (string) $v, DataType::TYPE_STRING);
                }
            }
        }
        $listas->setSheetState(Worksheet::SHEETSTATE_HIDDEN);

        // Instrucciones
        $ins = $libro->createSheet()->setTitle('Instrucciones');
        $ins->setCellValue('A1', $i->titulo());
        $ins->getStyle('A1')->getFont()->setBold(true)->setSize(14);
        $ins->setCellValue('A2', trim($i->descripcion().' '.$i->reglaActualizar()));
        $ins->setCellValue('A3', 'Llene la hoja «Datos» desde la fila 2 (una fila por registro). Las columnas con * son obligatorias; las demás se pueden dejar vacías o borrar. No cambie los títulos de la fila 1. Al subir el archivo verá qué se va a crear, qué se va a actualizar y qué tiene errores antes de guardar.');
        $ins->getStyle('A2:A3')->getAlignment()->setWrapText(true);
        $ins->mergeCells('A2:D2');
        $ins->mergeCells('A3:D3');
        $ins->getRowDimension(2)->setRowHeight(36);
        $ins->getRowDimension(3)->setRowHeight(48);
        $ins->fromArray(['Columna', 'Obligatoria', 'Qué escribir', 'Ejemplo'], null, 'A5');
        $ins->getStyle('A5:D5')->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '17243D']]]);
        $r = 6;
        foreach ($cols as $c) {
            $que = $c['ayuda'] ?: match ($c['tipo']) {
                'fecha' => 'Fecha (2026-12-31 o 31/12/2026).', 'sino' => 'Sí o No.', 'numero' => 'Número.', 'entero' => 'Número entero.', 'correo' => 'Correo electrónico.', default => 'Texto.',
            };
            if ($c['tipo'] === 'lista' && $c['lista']) {
                $que .= ' Valores: '.implode(', ', array_slice($c['lista'], 0, 25)).(count($c['lista']) > 25 ? '…' : '').'.';
            }
            $ins->fromArray([$c['titulo'], $c['requerido'] ? 'Sí' : '', $que, (string) $c['ejemplo']], null, 'A'.$r);
            $r++;
        }
        $ins->getColumnDimension('A')->setWidth(28);
        $ins->getColumnDimension('B')->setWidth(12);
        $ins->getColumnDimension('C')->setWidth(80);
        $ins->getColumnDimension('D')->setWidth(28);
        $ins->getStyle('C6:C'.$r)->getAlignment()->setWrapText(true);
        $libro->setActiveSheetIndex(0);

        return $libro;
    }

    // ─── Lectura ──────────────────────────────────────────────────────────

    public static function normalizar(string $s): string
    {
        $s = \Normalizer::normalize(mb_strtolower(trim(str_replace('*', '', $s))), \Normalizer::FORM_D) ?: $s;

        return preg_replace('/[^a-z0-9]/', '', preg_replace('/\p{Mn}/u', '', $s));
    }

    /**
     * Lee la primera hoja con encabezados reconocibles. Devuelve ['columnas' => [clave => título],
     * 'ignoradas' => [encabezados que no son de esta carga], 'faltan' => [títulos obligatorios que no
     * están], 'filas' => [['fila' => n, 'valores' => [clave => valor crudo]]]].
     */
    public static function leer(ImportadorExcel $i, string $ruta): array
    {
        $cols = self::columnas($i);
        $mapa = [];
        foreach ($cols as $c) {
            foreach (array_merge([$c['titulo'], $c['clave']], (array) $c['alias']) as $n) {
                $mapa[self::normalizar((string) $n)] ??= $c['clave'];
            }
        }
        try {
            $lector = IOFactory::createReaderForFile($ruta);
            $lector->setReadDataOnly(false);
            $libro = $lector->load($ruta);
        } catch (Throwable $e) {
            throw new RuntimeException('No pude abrir el archivo: súbalo como Excel (.xlsx o .xls) o CSV.');
        }

        $mejor = null;
        foreach ($libro->getAllSheets() as $hoja) {
            if (in_array($hoja->getTitle(), ['Listas', 'Instrucciones'], true)) {
                continue;
            }
            $maxF = min($hoja->getHighestDataRow(), 15);
            $maxC = Coordinate::columnIndexFromString($hoja->getHighestDataColumn());
            for ($f = 1; $f <= $maxF; $f++) {
                $enc = [];
                for ($c = 1; $c <= $maxC; $c++) {
                    $v = trim((string) $hoja->getCell([$c, $f])->getValue());
                    if ($v !== '') {
                        $enc[$c] = $v;
                    }
                }
                $reconocidas = array_filter($enc, fn ($v) => isset($mapa[self::normalizar($v)]));
                if (count($reconocidas) >= min(2, count($cols)) && (! $mejor || count($reconocidas) > count($mejor['rec']))) {
                    $mejor = ['hoja' => $hoja, 'fila' => $f, 'enc' => $enc, 'rec' => $reconocidas];
                }
            }
            if ($mejor) {
                break;
            }
        }
        if (! $mejor) {
            throw new RuntimeException('No encontré los títulos de las columnas. Use la plantilla de esta carga (la fila 1 debe tener los títulos, por ejemplo «'.$cols[0]['titulo'].'»).');
        }

        $hoja = $mejor['hoja'];
        $porColumna = [];
        $ignoradas = [];
        foreach ($mejor['enc'] as $c => $titulo) {
            $clave = $mapa[self::normalizar($titulo)] ?? null;
            if ($clave && ! in_array($clave, $porColumna, true)) {
                $porColumna[$c] = $clave;
            } else {
                $ignoradas[] = $titulo;
            }
        }
        $tipos = array_column($cols, 'tipo', 'clave');
        $filas = [];
        $ultima = $hoja->getHighestDataRow();
        for ($f = $mejor['fila'] + 1; $f <= $ultima; $f++) {
            $valores = [];
            $vacia = true;
            foreach ($porColumna as $c => $clave) {
                $celda = $hoja->getCell([$c, $f]);
                $v = $celda->getCalculatedValue();
                if ($v !== null && $v !== '' && is_numeric($v) && ($tipos[$clave] ?? '') === 'fecha' && FechaExcel::isDateTime($celda)) {
                    $v = FechaExcel::excelToDateTimeObject((float) $v)->format('Y-m-d');
                } elseif (is_float($v) && floor($v) == $v && abs($v) < 1e15) {
                    $v = (string) (int) $v;
                } elseif (is_bool($v)) {
                    $v = $v ? 'Sí' : 'No';
                }
                $v = $v === null ? '' : trim((string) $v);
                if ($v !== '') {
                    $vacia = false;
                }
                $valores[$clave] = $v;
            }
            if (! $vacia) {
                $filas[] = ['fila' => $f, 'valores' => $valores];
            }
        }
        if (count($filas) > $i->maxFilas()) {
            throw new RuntimeException('El archivo tiene '.count($filas).' filas; el máximo para esta carga es '.$i->maxFilas().'. Pártalo en varios archivos.');
        }
        $titulos = array_column($cols, 'titulo', 'clave');
        $presentes = array_values($porColumna);

        return [
            'columnas' => array_intersect_key($titulos, array_flip($presentes)),
            'ignoradas' => $ignoradas,
            'faltan' => array_values(array_map(fn ($c) => $c['titulo'], array_filter($cols, fn ($c) => $c['requerido'] && ! in_array($c['clave'], $presentes, true)))),
            'filas' => $filas,
        ];
    }

    // ─── Limpieza de valores ──────────────────────────────────────────────

    public static function numero(string $v): ?float
    {
        $v = preg_replace('/[\s$%]/u', '', $v);
        if ($v === '') {
            return null;
        }
        if (preg_match('/^-?\d{1,3}(\.\d{3})+(,\d+)?$/', $v) || preg_match('/^-?\d+,\d+$/', $v)) {
            $v = str_replace(['.', ','], ['', '.'], $v);
        } else {
            $v = str_replace(',', '', $v);
        }

        return is_numeric($v) ? (float) $v : null;
    }

    public static function fecha(string $v): ?string
    {
        $v = trim($v);
        if (preg_match('/^(\d{4})[-\/.](\d{1,2})[-\/.](\d{1,2})/', $v, $m)) {
            [$a, $mes, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        } elseif (preg_match('/^(\d{1,2})[-\/.](\d{1,2})[-\/.](\d{2,4})/', $v, $m)) {
            [$d, $mes, $a] = [(int) $m[1], (int) $m[2], (int) $m[3]];
            $a = $a < 100 ? 2000 + $a : $a;
        } elseif (is_numeric($v) && (float) $v > 20000 && (float) $v < 80000) {
            return FechaExcel::excelToDateTimeObject((float) $v)->format('Y-m-d');
        } else {
            return null;
        }

        return checkdate($mes, $d, $a) ? sprintf('%04d-%02d-%02d', $a, $mes, $d) : null;
    }

    /**
     * Limpia una fila según el tipo de cada columna. Devuelve [valores limpios, errores por clave].
     * Las celdas vacías llegan como '' (el importador decide si «vacío» borra o deja como estaba).
     */
    public static function limpiar(array $cols, array $crudos): array
    {
        $porClave = array_column($cols, null, 'clave');
        $out = [];
        $err = [];
        foreach ($crudos as $clave => $v) {
            $c = $porClave[$clave] ?? null;
            if (! $c) {
                continue;
            }
            $v = preg_replace('/\s+/u', ' ', trim((string) $v));
            if ($v === '') {
                if ($c['requerido']) {
                    $err[$clave] = 'Es obligatoria.';
                }
                $out[$clave] = '';

                continue;
            }
            switch ($c['tipo']) {
                case 'numero':
                case 'entero':
                    $n = self::numero($v);
                    if ($n === null) {
                        $err[$clave] = '«'.$v.'» no es un número.';
                    } else {
                        $out[$clave] = $c['tipo'] === 'entero' ? (int) round($n) : $n;
                    }
                    break;
                case 'fecha':
                    $f = self::fecha($v);
                    $f === null ? $err[$clave] = '«'.$v.'» no es una fecha (use 2026-12-31 o 31/12/2026).' : $out[$clave] = $f;
                    break;
                case 'sino':
                    $n = self::normalizar($v);
                    if (in_array($n, ['si', 's', 'x', '1', 'true', 'verdadero', 'yes'], true)) {
                        $out[$clave] = 'Sí';
                    } elseif (in_array($n, ['no', 'n', '0', 'false', 'falso'], true)) {
                        $out[$clave] = 'No';
                    } else {
                        $err[$clave] = 'Escriba Sí o No.';
                    }
                    break;
                case 'lista':
                    $hit = null;
                    foreach ((array) $c['lista'] as $op) {
                        if (self::normalizar((string) $op) === self::normalizar($v)) {
                            $hit = (string) $op;
                            break;
                        }
                    }
                    $hit === null ? $err[$clave] = '«'.$v.'» no está en la lista ('.implode(', ', array_slice((array) $c['lista'], 0, 8)).(count((array) $c['lista']) > 8 ? '…' : '').').' : $out[$clave] = $hit;
                    break;
                case 'correo':
                    $m = mb_strtolower($v);
                    filter_var($m, FILTER_VALIDATE_EMAIL) ? $out[$clave] = $m : $err[$clave] = '«'.$v.'» no es un correo válido.';
                    break;
                default:
                    if ($c['largo'] && mb_strlen($v) > $c['largo']) {
                        $err[$clave] = 'Máximo '.$c['largo'].' caracteres (tiene '.mb_strlen($v).').';
                    } else {
                        $out[$clave] = $v;
                    }
            }
        }

        return [$out, $err];
    }

    // ─── Revisar y guardar ────────────────────────────────────────────────

    /** Procesa una fila: limpia y llama al importador. Devuelve el resultado para la pantalla. */
    protected static function fila(ImportadorExcel $i, array $cols, array $f, bool $simular): array
    {
        $titulos = array_column($cols, 'titulo', 'clave');
        [$valores, $err] = self::limpiar($cols, $f['valores']);
        $r = ['fila' => $f['fila'], 'accion' => 'error', 'ref' => '', 'mensaje' => '', 'errores' => []];
        if ($err) {
            $r['errores'] = self::conTitulos($err, $titulos);

            return $r;
        }
        try {
            $res = DB::transaction(fn () => $simular ? $i->simular($valores) : $i->guardar($valores));
            $r['accion'] = $res['accion'] ?? 'creado';
            $r['ref'] = (string) ($res['ref'] ?? '');
            $r['mensaje'] = (string) ($res['mensaje'] ?? '');
        } catch (ValidationException $e) {
            $r['errores'] = self::conTitulos(array_map(fn ($m) => is_array($m) ? implode(' ', $m) : $m, $e->errors()), $titulos);
        } catch (RuntimeException $e) {
            $r['errores'] = ['Fila' => $e->getMessage()];
        } catch (HttpException $e) {
            $r['errores'] = ['Fila' => $e->getMessage() ?: 'No se pudo guardar.'];
        } catch (Throwable $e) {
            report($e);
            $r['errores'] = ['Fila' => 'No se pudo guardar: '.mb_substr($e->getMessage(), 0, 200)];
        }

        return $r;
    }

    protected static function conTitulos(array $err, array $titulos): array
    {
        $out = [];
        foreach ($err as $k => $m) {
            $out[$titulos[$k] ?? (is_string($k) ? $k : 'Fila')] = $m;
        }

        return $out;
    }

    /**
     * Revisión sin guardar: todo dentro de una transacción que se deshace (las filas se ven entre sí:
     * un serial repetido en el mismo archivo también sale como error).
     */
    public static function revisar(ImportadorExcel $i, array $leido): array
    {
        $cols = self::columnas($i);
        $i->simulando = true;
        $res = [];
        DB::beginTransaction();
        try {
            foreach ($leido['filas'] as $f) {
                $res[] = self::fila($i, $cols, $f, true);
            }
        } finally {
            DB::rollBack();
            $i->simulando = false;
        }

        return self::resumen($res);
    }

    /** Guarda de verdad: cada fila en su propia transacción. */
    public static function confirmar(ImportadorExcel $i, string $tipo, array $leido, ?string $archivo): array
    {
        $cols = self::columnas($i);
        @set_time_limit(600);
        $res = [];
        foreach ($leido['filas'] as $f) {
            $res[] = self::fila($i, $cols, $f, false);
        }
        $r = self::resumen($res);
        $porFila = array_column($leido['filas'], 'valores', 'fila');
        $detalle = array_values(array_map(fn ($x) => ['fila' => $x['fila'], 'valores' => $porFila[$x['fila']] ?? [], 'errores' => $x['errores']],
            array_filter($res, fn ($x) => $x['accion'] === 'error')));
        $u = auth()->user();
        $carga = CargaMasiva::create([
            'CAMA_TIPO' => $tipo, 'CAMA_TITULO' => mb_substr($i->titulo(), 0, 120), 'CAMA_ARCHIVO' => $archivo ? mb_substr($archivo, 0, 200) : null,
            'CAMA_FILAS' => $r['total'], 'CAMA_CREADOS' => $r['creados'], 'CAMA_ACTUALIZADOS' => $r['actualizados'], 'CAMA_OMITIDOS' => $r['omitidos'],
            'CAMA_ERRORES' => $r['errores'], 'CAMA_COLUMNAS' => $leido['columnas'], 'CAMA_DETALLE' => array_slice($detalle, 0, 5000),
            'CAMA_USUARIONOMBRE' => $u ? mb_substr((string) ($u->name ?: $u->username), 0, 150) : null,
        ]);
        $r['carga'] = $carga->CAMA_ID;

        return $r;
    }

    protected static function resumen(array $res): array
    {
        $cuenta = fn ($a) => count(array_filter($res, fn ($x) => $x['accion'] === $a));
        // En la vista previa van primero las filas con error.
        usort($res, fn ($a, $b) => [($a['accion'] === 'error' ? 0 : 1), $a['fila']] <=> [($b['accion'] === 'error' ? 0 : 1), $b['fila']]);

        return [
            'total' => count($res), 'creados' => $cuenta('creado'), 'actualizados' => $cuenta('actualizado'), 'omitidos' => $cuenta('omitido'), 'errores' => $cuenta('error'),
            'filas' => array_slice($res, 0, (int) config('cargas_masivas.vista_previa', 300)),
        ];
    }

    /** Excel con las filas que tuvieron error (sus valores y el motivo), para corregir y volver a subir. */
    public static function archivoErrores(ImportadorExcel $i, array $columnas, array $detalle): Spreadsheet
    {
        $libro = new Spreadsheet;
        $hoja = $libro->getActiveSheet()->setTitle('Datos');
        $claves = array_keys($columnas);
        $titulos = array_column(self::columnas($i), null, 'clave');
        $enc = array_map(fn ($k) => ($titulos[$k]['titulo'] ?? $k).(($titulos[$k]['requerido'] ?? false) ? ' *' : ''), $claves);
        $enc[] = 'Error (borre esta columna o déjela: no se lee)';
        $hoja->fromArray($enc, null, 'A1');
        $n = 2;
        foreach ($detalle as $d) {
            $fila = array_map(fn ($k) => (string) ($d['valores'][$k] ?? ''), $claves);
            $fila[] = 'Fila '.$d['fila'].': '.implode(' · ', array_map(fn ($k, $m) => ($k === 'Fila' ? '' : $k.': ').$m, array_keys($d['errores']), $d['errores']));
            foreach ($fila as $c => $v) {
                $hoja->setCellValueExplicit([$c + 1, $n], $v, DataType::TYPE_STRING);
            }
            $n++;
        }
        $ult = Coordinate::stringFromColumnIndex(count($enc));
        $hoja->getStyle('A1:'.$ult.'1')->applyFromArray(['font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']], 'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '17243D']]]);
        $hoja->getStyle($ult.'1:'.$ult.max(1, $n - 1))->getFont()->getColor()->setRGB('BC244A');
        foreach (range(1, count($enc)) as $c) {
            $hoja->getColumnDimension(Coordinate::stringFromColumnIndex($c))->setWidth($c === count($enc) ? 70 : 18);
        }
        $hoja->freezePane('A2');

        return $libro;
    }
}

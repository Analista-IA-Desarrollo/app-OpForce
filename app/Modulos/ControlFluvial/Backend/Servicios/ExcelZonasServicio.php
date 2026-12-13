<?php

namespace App\Modulos\ControlFluvial\Backend\Servicios;

use App\Modulos\ControlFluvial\Backend\Modelos\Zona;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Importar y exportar zonas en Excel.
 * Columnas: nombre, nombre_local, vereda, municipio, margen, lat, lng, radio (encabezados en la fila 1;
 * se aceptan tildes, mayúsculas y «latitud/longitud»). Validación fila por fila: obligatorios, números,
 * margen, radio, coordenadas dentro del embalse (contorno con tolerancia o radio del encuadre),
 * duplicados por nombre y por cercanía (contra las zonas existentes y dentro del mismo archivo).
 * Flujo en dos pasos: analizar() → vista previa con token → importar(token).
 */
class ExcelZonasServicio
{
    public const COLUMNAS = ['nombre', 'nombre_local', 'vereda', 'municipio', 'margen', 'lat', 'lng', 'radio'];

    protected const SINONIMOS = [
        'nombre' => ['nombre', 'zona', 'nombre_zona', 'nombre_oficial'],
        'nombre_local' => ['nombre_local', 'nombrelocal', 'local', 'como_le_dicen'],
        'vereda' => ['vereda'],
        'municipio' => ['municipio'],
        'margen' => ['margen', 'orilla'],
        'lat' => ['lat', 'latitud', 'latitude', 'y'],
        'lng' => ['lng', 'lon', 'long', 'longitud', 'longitude', 'x'],
        'radio' => ['radio', 'radio_m', 'radio_metros'],
    ];

    /** Lee el archivo y valida cada fila. Devuelve ['token', 'filas' => [...], 'validas', 'errores', 'avisos']. */
    public static function analizar(string $ruta, ?string $nombreOriginal = null): array
    {
        $filas = static::leer($ruta, $nombreOriginal);
        $resultado = static::validar($filas);
        $token = (string) Str::uuid();
        Cache::put('cf.import.'.$token, ['filas' => $resultado['filas'], 'usuario' => auth()->id()], now()->addMinutes(30));

        return ['token' => $token] + $resultado;
    }

    /** Crea las filas válidas guardadas en la vista previa. */
    public static function importar(string $token): array
    {
        $datos = Cache::pull('cf.import.'.$token);
        abort_unless($datos && $datos['usuario'] === auth()->id(), 422, 'La vista previa venció: vuelve a subir el archivo.');
        $creadas = 0;
        DB::transaction(function () use ($datos, &$creadas) {
            foreach ($datos['filas'] as $f) {
                if ($f['estado'] === 'error') {
                    continue;
                }
                ZonasServicio::crear($f['datos'], 'EXCEL', 'ACTIVA');
                $creadas++;
            }
        });

        return ['creadas' => $creadas];
    }

    /** @return array<int, array{fila:int, valores:array}> */
    public static function leer(string $ruta, ?string $nombreOriginal = null): array
    {
        try {
            $ext = strtolower(pathinfo($nombreOriginal ?: $ruta, PATHINFO_EXTENSION));
            $lector = IOFactory::createReader(match ($ext) {
                'csv', 'txt' => 'Csv', 'xls' => 'Xls', 'ods' => 'Ods', default => 'Xlsx',
            });
            if ($ext === 'csv' || $ext === 'txt') {
                $primera = (string) fgets(fopen($ruta, 'r'));
                $lector->setDelimiter(substr_count($primera, ';') > substr_count($primera, ',') ? ';' : ',');
                $lector->setInputEncoding('UTF-8');
            }
            $lector->setReadDataOnly(true);
            $hoja = $lector->load($ruta);
            $hoja = $hoja->getSheetByName('ZONAS') ?? $hoja->getSheet(0);
            $matriz = $hoja->toArray(null, true, false, false);
        } catch (\Throwable $e) {
            report($e);
            abort(422, 'No se pudo leer el archivo. Usa la plantilla de Excel (.xlsx) o un CSV.');
        }
        // Encabezados: primera fila que tenga «nombre» y «lat»
        $mapa = null;
        $inicio = 0;
        foreach (array_slice($matriz, 0, 10, true) as $i => $fila) {
            $m = static::mapear($fila);
            if (isset($m['nombre'], $m['lat'], $m['lng'])) {
                $mapa = $m;
                $inicio = $i + 1;
                break;
            }
        }
        abort_unless($mapa, 422, 'No encontré los encabezados. La fila 1 debe tener: '.implode(', ', self::COLUMNAS).'.');
        $out = [];
        for ($i = $inicio; $i < count($matriz); $i++) {
            $v = [];
            foreach ($mapa as $campo => $col) {
                $x = $matriz[$i][$col] ?? null;
                $v[$campo] = is_string($x) ? trim($x) : $x;
            }
            if (count(array_filter($v, fn ($x) => $x !== null && $x !== '')) === 0) {
                continue;
            }
            $out[] = ['fila' => $i + 1, 'valores' => $v];
        }
        abort_if(count($out) > 2000, 422, 'El archivo tiene más de 2.000 filas: divídelo.');

        return $out;
    }

    /** Valida filas ya leídas (también lo usan las pruebas). */
    public static function validar(array $filas): array
    {
        $lim = (float) ParametrosServicio::valor('conflicto_m', 120);
        $aviso = (float) ParametrosServicio::valor('cercania_aviso_m', 300);
        $radioDef = (int) ParametrosServicio::valor('radio_defecto_m', 300);
        $anillos = ZonasServicio::anillosEmbalse();
        $existentes = Zona::query()->vigentes()->whereIn('ZONA_ESTADO', ['ACTIVA', 'PENDIENTE', 'BORRADOR'])->get(['ZONA_ID', 'ZONA_NOMBRE', 'ZONA_LAT', 'ZONA_LNG']);
        $nombres = [];
        foreach ($existentes as $z) {
            $nombres[static::clave($z->ZONA_NOMBRE)] = $z->ZONA_NOMBRE;
        }
        $margenes = [];
        foreach (config('control_fluvial.margenes') as $k => $txt) {
            $margenes[static::clave($k)] = $k;
            $margenes[static::clave($txt)] = $k;
        }
        $enArchivo = [];
        $res = [];
        $validas = $errores = $avisos = 0;

        foreach ($filas as $f) {
            $v = $f['valores'];
            $err = [];
            $av = [];
            $nombre = trim((string) ($v['nombre'] ?? ''));
            $lat = static::numero($v['lat'] ?? null);
            $lng = static::numero($v['lng'] ?? null);
            $radio = ($v['radio'] ?? '') === '' || ($v['radio'] ?? null) === null ? $radioDef : static::numero($v['radio']);
            $margen = null;

            if ($nombre === '') {
                $err[] = 'Falta el nombre.';
            } elseif (mb_strlen($nombre) > 120) {
                $err[] = 'El nombre pasa de 120 caracteres.';
            }
            if ($lat === null || $lng === null) {
                $err[] = 'Latitud y longitud deben ser números (use punto o coma decimal).';
            } elseif (abs($lat) > 90 || abs($lng) > 180) {
                $err[] = 'Coordenadas fuera de rango.';
            } elseif (! ZonasServicio::dentroDelEmbalse($lat, $lng, 1500, $anillos)) {
                $err[] = ZonasServicio::dentroDelEmbalse($lng, $lat, 1500, $anillos)
                    ? 'Parece que latitud y longitud están invertidas.'
                    : 'Las coordenadas quedan fuera del embalse (revisa el signo de la longitud: en Salvajina es negativa).';
            }
            if ($radio === null || $radio < 20 || $radio > 5000) {
                $err[] = 'El radio debe ser un número entre 20 y 5.000 m.';
            }
            if (($v['margen'] ?? '') !== '' && ($v['margen'] ?? null) !== null) {
                $margen = $margenes[static::clave((string) $v['margen'])] ?? null;
                if (! $margen) {
                    $err[] = 'Margen no válido: use Oriental, Occidental, Isla o Cabecera.';
                }
            }
            if ($nombre !== '') {
                $k = static::clave($nombre);
                if (isset($nombres[$k])) {
                    $err[] = 'Ya existe una zona llamada «'.$nombres[$k].'».';
                } elseif (isset($enArchivo[$k])) {
                    $err[] = 'Nombre repetido en el archivo (fila '.$enArchivo[$k].').';
                }
            }
            if (! $err) {
                foreach ($existentes as $z) {
                    $d = GeoServicio::distancia($lat, $lng, $z->ZONA_LAT, $z->ZONA_LNG);
                    if ($d < $lim) {
                        $err[] = 'Está a '.round($d).' m de «'.$z->ZONA_NOMBRE.'» (posible duplicado).';
                        break;
                    } elseif ($d < $aviso) {
                        $av[] = 'A '.round($d).' m de «'.$z->ZONA_NOMBRE.'»: considera radio de 120–150 m.';
                    }
                }
                foreach ($res as $o) {
                    if ($o['estado'] !== 'error') {
                        $d = GeoServicio::distancia($lat, $lng, $o['datos']['ZONA_LAT'], $o['datos']['ZONA_LNG']);
                        if ($d < $lim) {
                            $err[] = 'Está a '.round($d).' m de la fila '.$o['fila'].' (posible duplicado).';
                            break;
                        } elseif ($d < $aviso) {
                            $av[] = 'A '.round($d).' m de la fila '.$o['fila'].'.';
                        }
                    }
                }
            }
            if ($nombre !== '') {
                $enArchivo[static::clave($nombre)] ??= $f['fila'];
            }
            $estado = $err ? 'error' : ($av ? 'aviso' : 'ok');
            $err ? $errores++ : $validas++;
            if (! $err && $av) {
                $avisos++;
            }
            $res[] = [
                'fila' => $f['fila'], 'estado' => $estado, 'mensajes' => array_merge($err, $av),
                'nombre' => $nombre, 'lat' => $lat, 'lng' => $lng, 'radio' => $radio, 'margen' => $margen,
                'datos' => $err ? null : [
                    'ZONA_NOMBRE' => $nombre,
                    'ZONA_NOMBRELOCAL' => static::texto($v['nombre_local'] ?? null, 120),
                    'ZONA_VEREDA' => static::texto($v['vereda'] ?? null, 120),
                    'ZONA_MUNICIPIO' => static::texto($v['municipio'] ?? null, 80),
                    'ZONA_MARGEN' => $margen, 'ZONA_LAT' => round($lat, 7), 'ZONA_LNG' => round($lng, 7), 'ZONA_RADIO' => (int) round($radio),
                ],
            ];
        }

        return ['filas' => $res, 'validas' => $validas, 'errores' => $errores, 'avisos' => $avisos];
    }

    /** Plantilla descargable con datos FICTICIOS (para borrar antes de cargar). */
    public static function plantilla(): string
    {
        $libro = new Spreadsheet;
        $libro->getProperties()->setCreator('EcoGestion · Control Fluvial')->setTitle('Plantilla de zonas (datos ficticios)');
        $h = $libro->getActiveSheet()->setTitle('ZONAS');
        $h->fromArray(self::COLUMNAS, null, 'A1');
        $lat = (float) ParametrosServicio::valor('encuadre_lat', 2.94);
        $lng = (float) ParametrosServicio::valor('encuadre_lng', -76.70);
        $h->fromArray([
            ['EJEMPLO Zona ficticia 1', 'El Ejemplo', 'Vereda Ficticia Uno', 'Municipio Ejemplo', 'Oriental', round($lat + 0.004, 6), round($lng + 0.006, 6), 250],
            ['EJEMPLO Zona ficticia 2', '', 'Vereda Ficticia Dos', 'Municipio Ejemplo', 'Occidental', round($lat - 0.006, 6), round($lng - 0.005, 6), 300],
            ['EJEMPLO Zona ficticia 3', 'Puerto de prueba', 'Vereda Ficticia Tres', 'Municipio Ejemplo', 'Isla', round($lat - 0.015, 6), round($lng + 0.002, 6), 150],
        ], null, 'A2');
        static::formatear($h, 4);

        $ins = $libro->createSheet()->setTitle('INSTRUCCIONES');
        foreach ([
            'Plantilla de zonas del embalse · DATOS FICTICIOS: borre las filas de ejemplo y escriba las zonas reales.',
            '',
            'nombre (obligatorio): nombre oficial de la zona. No se puede repetir.',
            'nombre_local: como le dice la gente o la tripulación.',
            'vereda, municipio: texto libre.',
            'margen: Oriental, Occidental, Isla o Cabecera (puede quedar vacío).',
            'lat, lng (obligatorios): grados decimales (p. ej. 2.9312 y -76.6985). En Salvajina la longitud es NEGATIVA.',
            '   Tome el centro tierra adentro, en la cabecera del camino, no en el borde del agua.',
            'radio: metros de la geocerca (20 a 5.000). Vacío = radio por defecto ('.ParametrosServicio::valor('radio_defecto_m', 300).' m). Zonas a menos de 300 m entre sí: use 120–150 m.',
            '',
            'Al cargar, EcoGestion revisa fila por fila y muestra una vista previa: no se crea nada hasta que usted confirme.',
            'Se rechazan: coordenadas fuera del embalse, nombres repetidos y zonas a menos de '.ParametrosServicio::valor('conflicto_m', 120).' m de otra (posible duplicado).',
        ] as $i => $t) {
            $ins->setCellValue('A'.($i + 1), $t);
        }
        $ins->getStyle('A1')->getFont()->setBold(true);
        $ins->getColumnDimension('A')->setWidth(120);
        $libro->setActiveSheetIndex(0);

        return static::guardar($libro);
    }

    public static function exportar(?array $estados = null): string
    {
        $libro = new Spreadsheet;
        $libro->getProperties()->setCreator('EcoGestion · Control Fluvial')->setTitle('Zonas del embalse');
        $h = $libro->getActiveSheet()->setTitle('ZONAS');
        $cab = array_merge(self::COLUMNAS, ['tipo', 'estado', 'origen', 'pk', 'precision_captura_m', 'nota', 'uuid', 'creado_por', 'fecha_creado']);
        $h->fromArray($cab, null, 'A1');
        $q = Zona::query()->vigentes()->when($estados, fn ($q) => $q->whereIn('ZONA_ESTADO', $estados))->orderBy('ZONA_MARGEN')->orderBy('ZONA_NOMBRE');
        $r = 2;
        foreach ($q->cursor() as $z) {
            $h->fromArray([$z->ZONA_NOMBRE, $z->ZONA_NOMBRELOCAL, $z->ZONA_VEREDA, $z->ZONA_MUNICIPIO,
                $z->ZONA_MARGEN ? config('control_fluvial.margenes.'.$z->ZONA_MARGEN) : null, $z->ZONA_LAT, $z->ZONA_LNG, $z->ZONA_RADIO,
                $z->ZONA_TIPO, $z->ZONA_ESTADO, $z->ZONA_ORIGEN, $z->ZONA_PK, $z->ZONA_PRECISIONCAPTURA, $z->ZONA_NOTA, $z->ZONA_UUID,
                $z->ZONA_CREADOPOR, optional($z->ZONA_FECHACREADO)->format('d/m/Y H:i')], null, 'A'.$r++);
        }
        static::formatear($h, count($cab));

        return static::guardar($libro);
    }

    protected static function formatear($h, int $n): void
    {
        $ultima = Coordinate::stringFromColumnIndex($n);
        $h->getStyle('A1:'.$ultima.'1')->getFont()->setBold(true)->getColor()->setRGB('FFFFFF');
        $h->getStyle('A1:'.$ultima.'1')->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('0071B4');
        foreach (range(1, $n) as $c) {
            $h->getColumnDimensionByColumn($c)->setAutoSize(true);
        }
        $h->freezePane('A2');
        $h->getStyle('F:G')->getNumberFormat()->setFormatCode('0.0000000');
    }

    protected static function guardar(Spreadsheet $libro): string
    {
        $ruta = tempnam(sys_get_temp_dir(), 'cfz').'.xlsx';
        (new Xlsx($libro))->save($ruta);

        return $ruta;
    }

    protected static function mapear(array $fila): array
    {
        $m = [];
        foreach ($fila as $i => $celda) {
            $k = static::clave((string) $celda);
            foreach (self::SINONIMOS as $campo => $sin) {
                if (! isset($m[$campo]) && in_array($k, $sin, true)) {
                    $m[$campo] = $i;
                }
            }
        }

        return $m;
    }

    public static function clave(string $s): string
    {
        return trim(preg_replace('/[^a-z0-9]+/', '_', strtolower(Str::ascii(trim($s)))), '_');
    }

    protected static function numero($v): ?float
    {
        if (is_int($v) || is_float($v)) {
            return (float) $v;
        }
        $v = trim((string) $v);
        if ($v === '') {
            return null;
        }
        // «2,9412» → 2.9412 ; «-76,7» → -76.7 (sin separador de miles en coordenadas)
        if (substr_count($v, ',') === 1 && ! str_contains($v, '.')) {
            $v = str_replace(',', '.', $v);
        }

        return is_numeric($v) ? (float) $v : null;
    }

    protected static function texto($v, int $max): ?string
    {
        $v = trim((string) $v);

        return $v === '' ? null : mb_substr($v, 0, $max);
    }
}

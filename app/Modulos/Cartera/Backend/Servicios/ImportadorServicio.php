<?php

namespace App\Modulos\Cartera\Backend\Servicios;

use App\Modulos\Cartera\Backend\Modelos\Corte;
use App\Modulos\Cartera\Backend\Modelos\Documento;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\LectorArchivo;
use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use RuntimeException;

/**
 * Lee el Excel de cartera de SAP (hoja «Cartera», CLIENTES_PT_DD_MES_AAAA.xlsx) y lo guarda como un corte.
 * Las columnas se reconocen por su encabezado (readSheetRows_), no por su posición. Las filas sin código se saltan.
 */
class ImportadorServicio
{
    public static function importar(UploadedFile $archivo, ?string $fechaCorte = null, ?string $empresa = null): Corte
    {
        $ext = strtolower($archivo->getClientOriginalExtension() ?: $archivo->extension());
        $empresa = DatosServicio::empresa($empresa)['clave'];
        $ruta = $archivo->storeAs('financiera/cartera/'.$empresa.'/'.now()->format('Y'), now()->format('Ymd_His').'_'.Str::random(6).'.'.$ext, config('filesystems.archivos'));
        $completa = archivo_local($ruta);

        $lector = new LectorArchivo($completa, $ext);
        [$hoja, $filaEnc, $mapa] = static::ubicarEncabezados($lector);

        $filas = [];
        foreach ($lector->filas($hoja, $filaEnc + 1) as $n => $celdas) {
            $v = fn ($k) => isset($mapa[$k]) ? ($celdas[$mapa[$k]] ?? null) : null;
            $codigo = trim((string) $v('codigo'));
            if ($codigo === '') {
                continue;
            }
            $filas[] = [
                'FICD_CODIGO' => Str::limit($codigo, 40, ''),
                'FICD_NOMBRE' => Str::limit(trim((string) $v('nombre')), 200, ''),
                'FICD_TIPODOC' => Str::limit(trim((string) $v('tipoDoc')), 30, ''),
                'FICD_REFERENCIA' => Str::limit(trim((string) $v('referencia')), 80, ''),
                'FICD_COMENTARIO' => trim((string) $v('comentario')),
                'FICD_FCONTAB' => static::fecha($v('fContab')),
                'FICD_FVENC' => static::fecha($v('fVenc')),
                'FICD_TOTAL' => ($suma = static::numero($v('sinVencer')) + static::numero($v('d030')) + static::numero($v('d3160')) + static::numero($v('d6190')) + static::numero($v('d91120')) + static::numero($v('mas120'))) !== 0 ? $suma : static::numero($v('total')),
                'FICD_SINVENCER' => static::numero($v('sinVencer')),
                'FICD_D030' => static::numero($v('d030')),
                'FICD_D3160' => static::numero($v('d3160')),
                'FICD_D6190' => static::numero($v('d6190')),
                'FICD_D91120' => static::numero($v('d91120')),
                'FICD_MAS120' => static::numero($v('mas120')),
            ];
        }
        if (! $filas) {
            throw new RuntimeException('La hoja «'.$hoja.'» no tiene documentos (filas con Código SN).');
        }

        return DB::transaction(function () use ($archivo, $ruta, $hoja, $filas, $fechaCorte, $empresa) {
            Corte::where('FICC_ACTIVO', true)->where('FICC_EMPRESA', $empresa)->update(['FICC_ACTIVO' => false]);
            $corte = Corte::create([
                'FICC_EMPRESA' => $empresa,
                'FICC_FECHACORTE' => $fechaCorte ?: now()->format('Y-m-d'),
                'FICC_NOMBREORIGINAL' => Str::limit($archivo->getClientOriginalName(), 250, ''),
                'FICC_ARCHIVO' => $ruta, 'FICC_HOJA' => $hoja, 'FICC_FILAS' => count($filas), 'FICC_ACTIVO' => true,
            ]);
            foreach (array_chunk($filas, 500) as $lote) {
                Documento::insert(array_map(fn ($f) => $f + ['FICC_ID' => $corte->FICC_ID], $lote));
            }

            return $corte;
        });
    }

    /** Busca la hoja y la fila con los encabezados; devuelve [hoja, fila, campo => índice de columna]. */
    public static function ubicarEncabezados(LectorArchivo $lector): array
    {
        $buscados = [];
        foreach (config('cartera.columnas') as $campo => $opciones) {
            foreach ($opciones as $o) {
                $buscados[static::norma($o)] = $campo;
            }
        }
        $hojas = $lector->hojas();
        $preferida = config('cartera.hoja');
        usort($hojas, fn ($a, $b) => (static::norma($b) === static::norma($preferida)) <=> (static::norma($a) === static::norma($preferida)));

        $mejor = null;
        foreach ($hojas as $hoja) {
            foreach ($lector->filas($hoja, 1, 15) as $n => $celdas) {
                $mapa = [];
                foreach ($celdas as $i => $c) {
                    $k = static::norma((string) $c);
                    if (isset($buscados[$k]) && ! isset($mapa[$buscados[$k]])) {
                        $mapa[$buscados[$k]] = $i;
                    }
                }
                if (! array_diff(static::requeridas(), array_keys($mapa))) {
                    return [$hoja, $n, $mapa];
                }
                if (! $mejor || count($mapa) > count($mejor[2])) {
                    $mejor = [$hoja, $n, $mapa];
                }
            }
        }
        $faltan = $mejor ? array_diff(static::requeridas(), array_keys($mejor[2])) : static::requeridas();
        $nombres = array_map(fn ($k) => config('cartera.columnas')[$k][0], $faltan);

        throw new RuntimeException('No encontramos los encabezados de cartera'.($mejor ? ' (hoja «'.$mejor[0].'»)' : '').'. Faltan: '.implode(', ', $nombres).'.');
    }

    /** Columnas que el archivo debe traer sí o sí. */
    protected static function requeridas(): array
    {
        return array_values(array_diff(array_keys(config('cartera.columnas')), config('cartera.opcionales', [])));
    }

    protected static function norma(string $s): string
    {
        return preg_replace('/\s+/', ' ', trim(mb_strtolower(Str::ascii($s))));
    }

    protected static function numero($v): int
    {
        if ($v === null || $v === '') {
            return 0;
        }
        if (is_string($v)) {
            $v = str_replace(['$', ' '], '', $v);
            // 1.234.567,89 → 1234567.89
            if (preg_match('/^-?[\d.]+,\d+$/', $v)) {
                $v = str_replace(['.', ','], ['', '.'], $v);
            } else {
                $v = str_replace(',', '', $v);
            }
        }

        return is_numeric($v) ? (int) round((float) $v) : 0;
    }

    protected static function fecha($v): ?string
    {
        if ($v instanceof DateTimeInterface) {
            return $v->format('Y-m-d');
        }
        if (is_numeric($v) && $v > 20000 && $v < 80000) {
            return Date::excelToDateTimeObject((float) $v)->format('Y-m-d');
        }
        $s = trim((string) $v);
        if ($s === '') {
            return null;
        }
        foreach (['d/m/Y', 'd-m-Y', 'Y-m-d', 'd/m/y', 'm/d/Y'] as $f) {
            try {
                $d = Carbon::createFromFormat('!'.$f, $s);
                if ($d && $d->format($f) === $s) {
                    return $d->format('Y-m-d');
                }
            } catch (\Throwable $e) {
            }
        }
        try {
            return Carbon::parse($s)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}

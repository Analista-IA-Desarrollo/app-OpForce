<?php

namespace App\Modulos\Tesoreria\Backend\Servicios;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use App\Modulos\Tesoreria\Backend\Modelos\Fuente;
use App\Modulos\Tesoreria\Backend\Modelos\Movimiento;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\AuxiliarSap;
use Illuminate\Database\Eloquent\Builder;

/**
 * Puerta de entrada a los datos cargados por Tesorería (FIN_CARGAS + FIN_MOVIMIENTOS).
 *
 * Contrato común con el constructor de reportes (no cambiar las firmas sin avisar):
 *   cargaActiva($fuente, $anio, $compania) → la carga vigente
 *   consulta($carga)                       → Builder de FIN_MOVIMIENTOS de esa carga (agregue select/groupBy encima;
 *                                            ->toBase() si quiere el constructor de consultas sin modelos)
 *   anios() / companias()                  → valores para los filtros
 *   campos($fuente)                        → campos agrupables/sumables con etiqueta y su expresión SQL
 *
 * Reglas de texto (iguales a SheetUtils.norm del Apps Script): los textos se guardan recortados y con los
 * espacios duros (NBSP) convertidos; un vacío se guarda como NULL y al agrupar se muestra «(Sin dato)».
 */
class MovimientosServicio
{
    public const SIN_DATO = '(Sin dato)';

    public const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    /** Carga vigente de la fuente. Sin año: el año más reciente con carga activa. Sin compañía: cualquiera (la más reciente). */
    public function cargaActiva(string $fuente = AuxiliarSap::CLAVE, ?int $anio = null, ?string $compania = null): ?Carga
    {
        $fuenteId = Fuente::where('FIFU_CLAVE', $fuente)->value('FIFU_ID');
        if (! $fuenteId) {
            return null;
        }

        return Carga::where('FIFU_ID', $fuenteId)->where('FICA_ACTIVA', true)->where('FICA_ESTADO', Carga::ACTIVA)
            ->when($anio, fn ($q) => $q->where('FICA_ANIO', $anio))
            ->when($compania !== null && $compania !== '', fn ($q) => $q->where('FICA_COMPANIA', $compania))
            ->orderByDesc('FICA_ANIO')->orderByDesc('FICA_ID')->first();
    }

    /** Movimientos de una carga. */
    public function consulta(Carga|int $carga): Builder
    {
        $id = $carga instanceof Carga ? $carga->FICA_ID : $carga;

        return Movimiento::query()->where('FIN_MOVIMIENTOS.FICA_ID', $id);
    }

    /** Años con alguna carga activa, del más reciente al más antiguo. */
    public function anios(string $fuente = AuxiliarSap::CLAVE): array
    {
        return Carga::whereHas('fuente', fn ($q) => $q->where('FIFU_CLAVE', $fuente))
            ->where('FICA_ACTIVA', true)->distinct()->orderByDesc('FICA_ANIO')->pluck('FICA_ANIO')->map(fn ($a) => (int) $a)->all();
    }

    /** Compañías con alguna carga activa (las cargas sin compañía no aparecen). */
    public function companias(string $fuente = AuxiliarSap::CLAVE, ?int $anio = null): array
    {
        return Carga::whereHas('fuente', fn ($q) => $q->where('FIFU_CLAVE', $fuente))
            ->where('FICA_ACTIVA', true)->whereNotNull('FICA_COMPANIA')
            ->when($anio, fn ($q) => $q->where('FICA_ANIO', $anio))
            ->distinct()->orderBy('FICA_COMPANIA')->pluck('FICA_COMPANIA')->all();
    }

    /**
     * Campos de la fuente para agrupar, filtrar o sumar.
     *
     * Cada campo: etiqueta, tipo, origen (columna|extra), columna, agrupable, sumable y sql = expresión lista para
     * SELECT/GROUP BY (los textos ya traen «(Sin dato)» si están vacíos; los números de FIMO_EXTRA ya vienen como numeric).
     *
     * @return array<string, array<string, mixed>>
     */
    public function campos(string $fuente = AuxiliarSap::CLAVE): array
    {
        $def = Fuente::where('FIFU_CLAVE', $fuente)->value('FIFU_COLUMNAS');
        $def = is_string($def) ? json_decode($def, true) : ($def ?: AuxiliarSap::columnas());

        $campos = [
            'anio' => ['etiqueta' => 'Año', 'tipo' => 'numero', 'origen' => 'columna', 'columna' => 'FIMO_ANIO', 'sql' => '"FIMO_ANIO"', 'agrupable' => true, 'sumable' => false],
            'mes_numero' => ['etiqueta' => 'Mes (número)', 'tipo' => 'numero', 'origen' => 'columna', 'columna' => 'FIMO_MES', 'sql' => '"FIMO_MES"', 'agrupable' => true, 'sumable' => false],
        ];
        foreach ($def as $clave => $c) {
            $col = $c['columna'] ?? null;
            $tipo = $c['tipo'] ?? 'texto';
            if ($clave === 'mes') {
                // El mes se agrupa por su número (orden calendario) y se muestra con su nombre.
                $sql = "COALESCE(INITCAP(\"FIMO_MESNOMBRE\"), '".self::SIN_DATO."')";
            } elseif ($col) {
                $sql = $tipo === 'texto' ? "COALESCE(NULLIF(\"$col\", ''), '".self::SIN_DATO."')" : "\"$col\"";
            } else {
                $enc = str_replace("'", "''", $c['encabezados'][0] ?? $clave);
                $sql = match ($tipo) {
                    'numero' => "COALESCE(NULLIF(\"FIMO_EXTRA\"->>'$enc', '')::numeric, 0)",
                    default => "COALESCE(NULLIF(\"FIMO_EXTRA\"->>'$enc', ''), '".self::SIN_DATO."')",
                };
            }
            $campos[$clave] = [
                'etiqueta' => $c['etiqueta'] ?? $clave,
                'tipo' => $tipo,
                'origen' => $col ? 'columna' : 'extra',
                'columna' => $col,
                'sql' => $sql,
                'agrupable' => (bool) ($c['agrupable'] ?? $tipo !== 'numero'),
                'sumable' => (bool) ($c['sumable'] ?? $tipo === 'numero'),
            ];
        }

        return $campos;
    }

    /** Expresión SQL de un campo (null si no existe). */
    public function expresion(string $campo, string $fuente = AuxiliarSap::CLAVE): ?string
    {
        return $this->campos($fuente)[$campo]['sql'] ?? null;
    }

    /* ───────────── Normalización (compartida con la importación) ───────────── */

    /** SheetUtils.norm: NBSP → espacio y recorte. Devuelve null si queda vacío. */
    public static function norm(mixed $v): ?string
    {
        if ($v === null) {
            return null;
        }
        if (is_float($v) && floor($v) == $v && abs($v) < 1e15) {
            $v = (string) (int) $v;
        }
        $s = trim(str_replace("\u{00A0}", ' ', (string) $v));

        return $s === '' ? null : $s;
    }

    /** Número de mes (1-12) de un nombre de mes («Enero», « enero »…); null si no se reconoce. */
    public static function mesNumero(?string $nombre): ?int
    {
        if ($nombre === null) {
            return null;
        }
        $i = array_search(mb_strtolower(trim($nombre)), self::MESES, true);

        return $i === false ? null : $i + 1;
    }

    public static function mesNombre(int $mes, bool $capital = true): string
    {
        $n = self::MESES[$mes - 1] ?? (string) $mes;

        return $capital ? mb_convert_case(mb_substr($n, 0, 1), MB_CASE_UPPER).mb_substr($n, 1) : $n;
    }
}

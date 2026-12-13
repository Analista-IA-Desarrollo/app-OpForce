<?php

namespace App\Nucleo\Backend\Servicios\DatosPropios;

/**
 * Lógica pura del traslado de datos propios (sin base de datos): convertir referencias a claves naturales y de
 * vuelta a ids del destino, identificar filas por clave natural y decidir si una fila cambió.
 * Pruebas: app/Nucleo/Pruebas/DatosPropiosTest.php
 */
class ReferenciasDatosPropios
{
    /**
     * Exportar: cambia los ids de las columnas de referencia por su clave natural.
     *
     * @param  array  $refs  columna => tipo ('usuario', 'tercero'… o '@TABLA', que se deja igual)
     * @param  array  $diccionarios  tipo => [id => clave]
     * @return array{0: array, 1: array} fila convertida y avisos [columna => id sin clave]
     */
    public static function aClaves(array $fila, array $refs, array $diccionarios): array
    {
        $avisos = [];
        foreach ($refs as $col => $tipo) {
            if (! array_key_exists($col, $fila) || $fila[$col] === null || str_starts_with($tipo, '@')) {
                continue;
            }
            $clave = $diccionarios[$tipo][$fila[$col]] ?? null;
            if ($clave === null || $clave === '') {
                $avisos[$col] = $fila[$col];
            }
            $fila[$col] = $clave === '' ? null : $clave;
        }

        return [$fila, $avisos];
    }

    /**
     * Importar: cambia las claves naturales por ids del destino y los ids del origen de otras tablas del paquete
     * por los ids que recibieron en el destino.
     *
     * @param  array  $diccionarios  tipo => [clave => id destino]
     * @param  array  $mapas  tabla => [id origen => id destino]
     * @return array{fila: array, sinResolver: array, diferidas: array} diferidas = refs a la misma tabla [col => id origen]
     */
    public static function aIds(array $fila, array $refs, array $diccionarios, array $mapas, string $tabla): array
    {
        $sinResolver = [];
        $diferidas = [];
        foreach ($refs as $col => $tipo) {
            if (! array_key_exists($col, $fila) || $fila[$col] === null) {
                continue;
            }
            $valor = $fila[$col];
            if (str_starts_with($tipo, '@')) {
                $destino = substr($tipo, 1);
                if ($destino === $tabla) {
                    $diferidas[$col] = $valor;
                    $fila[$col] = null;

                    continue;
                }
                $id = $mapas[$destino][$valor] ?? null;
            } else {
                $id = $diccionarios[$tipo][(string) $valor] ?? null;
            }
            if ($id === null) {
                $sinResolver[$col] = $valor;
            }
            $fila[$col] = $id;
        }

        return ['fila' => $fila, 'sinResolver' => $sinResolver, 'diferidas' => $diferidas];
    }

    /**
     * Clave natural de una fila con un conjunto de columnas; null si alguna viene vacía.
     * Una columna terminada en «?» puede venir vacía y el vacío cuenta como valor (p. ej. 'TINF_PARA?').
     */
    public static function clave(array $fila, array $columnas): ?string
    {
        $valores = [];
        foreach ($columnas as $c) {
            $opcional = str_ends_with($c, '?');
            $v = $fila[rtrim($c, '?')] ?? null;
            if ($v === null || $v === '') {
                if (! $opcional) {
                    return null;
                }
                $valores[] = null;

                continue;
            }
            $valores[] = static::normalizar($v);
        }

        return json_encode($valores, JSON_UNESCAPED_UNICODE);
    }

    /**
     * Índice de las filas del destino: [n° de conjunto][clave] => [ids…] (o posiciones, si la tabla no tiene pk).
     */
    public static function indexar(iterable $filas, array $conjuntos, ?string $pk): array
    {
        $indice = [];
        foreach ($filas as $pos => $fila) {
            static::agregarAlIndice($indice, (array) $fila, $conjuntos, $pk === null ? $pos : $fila[$pk]);
        }

        return $indice;
    }

    public static function agregarAlIndice(array &$indice, array $fila, array $conjuntos, int|string $id): void
    {
        foreach ($conjuntos as $n => $cols) {
            $k = static::clave($fila, $cols);
            if ($k !== null) {
                $indice[$n][$k][] = $id;
            }
        }
    }

    /**
     * Busca en el índice la fila del destino que corresponde a la del paquete: el primer conjunto de claves con
     * valor y con fila libre en el destino decide; si no la hay, se prueba el siguiente (usuarios: username, correo,
     * cédula). Si varias filas del paquete comparten clave, cada una toma una fila distinta del destino ($tomadas),
     * así una segunda importación vuelve a emparejarlas igual.
     */
    public static function buscar(array $fila, array $conjuntos, array $indice, array $tomadas = []): int|string|null
    {
        foreach ($conjuntos as $n => $cols) {
            $k = static::clave($fila, $cols);
            if ($k === null) {
                continue;
            }
            foreach ($indice[$n][$k] ?? [] as $id) {
                if (! isset($tomadas[$id])) {
                    return $id;
                }
            }
        }

        return null;
    }

    /** Columnas del paquete cuyo valor difiere del que tiene el destino. */
    public static function diferencias(array $destino, array $paquete, array $ignorar = []): array
    {
        $cambios = [];
        foreach ($paquete as $col => $v) {
            if (in_array($col, $ignorar, true) || ! array_key_exists($col, $destino)) {
                continue;
            }
            if (! static::iguales($destino[$col], $v)) {
                $cambios[] = $col;
            }
        }

        return $cambios;
    }

    public static function iguales(mixed $a, mixed $b): bool
    {
        if ($a === null || $b === null) {
            return $a === null && $b === null;
        }

        return static::normalizar($a) === static::normalizar($b);
    }

    /** Texto comparable: booleanos de PostgreSQL, números con ceros de más y JSON con las llaves en otro orden. */
    public static function normalizar(mixed $v): string
    {
        if (is_bool($v)) {
            return $v ? '1' : '0';
        }
        if (is_int($v) || is_float($v)) {
            return static::numero((string) $v);
        }
        $s = (string) $v;
        if ($s === 't' || $s === 'f') {
            return $s === 't' ? '1' : '0';
        }
        if (is_numeric($s) && preg_match('/^-?\d+(\.\d+)?$/', $s)) {
            return static::numero($s);
        }
        $p = ltrim($s);
        if ($p !== '' && ($p[0] === '{' || $p[0] === '[')) {
            $j = json_decode($s, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return json_encode(static::ordenar($j), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRESERVE_ZERO_FRACTION);
            }
        }

        return $s;
    }

    protected static function numero(string $s): string
    {
        if (str_contains($s, '.')) {
            $s = rtrim(rtrim($s, '0'), '.');
        }

        return $s === '-0' ? '0' : $s;
    }

    protected static function ordenar(mixed $v): mixed
    {
        if (! is_array($v)) {
            return is_float($v) && floor($v) === $v ? (int) $v : $v;
        }
        if (! array_is_list($v)) {
            ksort($v);
        }

        return array_map([static::class, 'ordenar'], $v);
    }

    /**
     * Valor que no choca con los ocupados (columnas únicas como el correo o la cédula de un usuario nuevo).
     * Correo: «nombre+opforce@dominio» (Gmail lo entrega al mismo buzón); otros: «valor-2», «valor-3»…
     */
    public static function valorLibre(?string $valor, array $ocupados): ?string
    {
        if ($valor === null || $valor === '') {
            return $valor;
        }
        $usados = array_flip(array_map(fn ($v) => mb_strtolower((string) $v), $ocupados));
        if (! isset($usados[mb_strtolower($valor)])) {
            return $valor;
        }
        for ($n = 1; ; $n++) {
            $sufijo = $n === 1 ? '' : (string) $n;
            $candidato = str_contains($valor, '@')
                ? preg_replace('/@/', '+opforce'.$sufijo.'@', $valor, 1)
                : $valor.'-'.($n + 1);
            if (! isset($usados[mb_strtolower($candidato)])) {
                return $candidato;
            }
        }
    }

    /** Nombres anteriores del producto; el oficial es OpForce (igual que la migración 2026_12_11_000001_renombrar_producto_opforce_en_datos). */
    public const NOMBRES_VIEJOS = ['Siamo Tools', 'SiamoTools', 'Zafora'];

    /** Cambia el nombre viejo del producto por OpForce en las columnas indicadas (valores del sistema, no textos de personas). */
    public static function renombrarProducto(array $fila, array $columnas): array
    {
        foreach ($columnas as $c) {
            if (isset($fila[$c]) && is_string($fila[$c])) {
                $fila[$c] = str_replace(static::NOMBRES_VIEJOS, 'OpForce', $fila[$c]);
            }
        }

        return $fila;
    }

    /** Ruta de archivo segura para escribir dentro del disco (sin «..» ni rutas absolutas). */
    public static function rutaSegura(string $ruta): bool
    {
        $r = str_replace('\\', '/', $ruta);

        return $r !== '' && $r[0] !== '/' && ! preg_match('#(^|/)\.\.(/|$)#', $r) && ! preg_match('#^[a-zA-Z]:#', $r);
    }
}

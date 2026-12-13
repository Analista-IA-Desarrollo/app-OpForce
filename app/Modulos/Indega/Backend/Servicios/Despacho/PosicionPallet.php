<?php

namespace App\Modulos\Indega\Backend\Servicios\Despacho;

/**
 * Dónde va cada pallet dentro del camión y en qué orden se monta. Una sola regla para todo Indega (manifiesto,
 * cargue en el celular, Despacho y Operación en vivo). Pura: se prueba sin base de datos.
 *
 * El campo IDG_MARBETES.MARB_PALLET no es un número: es la POSICIÓN del pallet en el camión, leída del pie del
 * marbete (`KA2A01-1-C1` → «C1»). El camión es de bahías laterales (se carga y descarga por los costados):
 *  - letra A o C = LADO del camión;
 *  - número 1..5 = BAHÍA, de la cabina hacia atrás (1 junto a la cabina, 5 la última);
 *  - «-I» = inferior (abajo, se monta primero), «-S» = superior (encima); sin sufijo = pallet de altura completa;
 *  - «SUELTOS» = productos sueltos, aparte.
 * Valores reales vistos: A1..A5, C1..C5, A3-I, A3-S, A5-I, A5-S, C3-I, C3-S, C5-I, C5-S y SUELTOS.
 * Cualquier otro código (p. ej. «H12» cuando el lector del PDF no encontró la posición) es inválido: va al final
 * del orden con un aviso.
 *
 * Orden de cargue sugerido (por los costados): bahía 1 → 5 (de la cabina hacia atrás); dentro de cada bahía,
 * lado A y luego lado C; en cada posición primero el inferior o el completo y después el superior (el superior
 * nunca antes que su inferior). Varios marbetes con la misma posición son un mismo pallet físico. Al final, los
 * sueltos, luego los cross-dock y por último los que no tienen posición válida.
 *
 * En el navegador, la misma regla es IDG.posicion() / IDG.compararPosicion() (Frontend/Scripts/core.js).
 */
final class PosicionPallet
{
    const LADOS = ['A', 'C'];

    const BAHIAS = 5;

    /** Grupos del orden: primero las posiciones del camión, luego sueltos, cross-dock y por último lo que no se entiende. */
    const GRUPO_CAMION = 0;

    const GRUPO_SUELTOS = 1;

    const GRUPO_CROSSDOCK = 2;

    const GRUPO_INVALIDO = 3;

    const NIVELES = ['completo' => 0, 'inferior' => 0, 'superior' => 1];

    /** Estados del pallet en el plano del camión (de menos a más avanzado). */
    const ESTADOS = ['cola' => 'En cola', 'armando' => 'Armando', 'listo' => 'Listo', 'cargado' => 'Cargado'];

    /** Código escrito siempre igual: mayúsculas, sin espacios; «_» y «–» como guion; «C3I» = «C3-I». */
    public static function normalizar(?string $codigo): string
    {
        $c = mb_strtoupper(trim((string) $codigo));
        $c = preg_replace('/\s+/u', '', $c);
        $c = str_replace(['_', '–', '—', '.'], '-', $c);
        if (preg_match('/^([AC])([1-9]\d?)-?([IS])$/', $c, $m)) {
            return "{$m[1]}{$m[2]}-{$m[3]}";
        }
        if (preg_match('/^SUELTOS?$/', $c)) {
            return 'SUELTOS';
        }

        return $c;
    }

    /**
     * Interpreta un código. @return array{codigo:string, lado:?string, bahia:?int, nivel:?string, suelto:bool,
     *   valido:bool, etiqueta:string, corta:string, grupo:int}
     */
    public static function leer(?string $codigo): array
    {
        $c = self::normalizar($codigo);
        $base = ['codigo' => $c, 'lado' => null, 'bahia' => null, 'nivel' => null, 'suelto' => false, 'valido' => false];
        if ($c === 'SUELTOS') {
            return ['suelto' => true, 'valido' => true, 'etiqueta' => 'Sueltos (aparte)', 'corta' => 'Sueltos', 'grupo' => self::GRUPO_SUELTOS] + $base;
        }
        if (preg_match('/^([AC])([1-9]\d?)(?:-([IS]))?$/', $c, $m) && (int) $m[2] >= 1 && (int) $m[2] <= self::BAHIAS) {
            $nivel = ($m[3] ?? '') === 'I' ? 'inferior' : (($m[3] ?? '') === 'S' ? 'superior' : 'completo');
            $bahia = (int) $m[2];
            $donde = ['inferior' => ' · abajo', 'superior' => ' · arriba', 'completo' => ''][$nivel];

            return ['lado' => $m[1], 'bahia' => $bahia, 'nivel' => $nivel, 'valido' => true,
                'etiqueta' => "Bahía {$bahia} · lado {$m[1]}{$donde}", 'corta' => "B{$bahia} {$m[1]}{$donde}", 'grupo' => self::GRUPO_CAMION] + $base;
        }

        return ['etiqueta' => $c === '' ? 'Sin posición' : "Posición «{$c}» sin interpretar", 'corta' => $c === '' ? 'Sin posición' : $c, 'grupo' => self::GRUPO_INVALIDO] + $base;
    }

    /** Clave para ordenar el cargue: [grupo, bahía, lado, nivel, código]. */
    public static function clave(?string $codigo): array
    {
        return self::claveDe(self::leer($codigo));
    }

    /** @param  array{grupo:int, bahia:?int, lado:?string, nivel:?string, codigo:string}  $p */
    private static function claveDe(array $p): array
    {
        return [$p['grupo'], $p['bahia'] ?? 99, $p['lado'] === null ? 9 : array_search($p['lado'], self::LADOS, true), self::NIVELES[$p['nivel']] ?? 9, $p['codigo']];
    }

    public static function comparar(?string $a, ?string $b): int
    {
        return self::clave($a) <=> self::clave($b);
    }

    /**
     * Plano del camión: agrupa por posición (varios marbetes con la misma posición = un pallet físico), los pone en
     * el orden de cargue, numera cada pallet y dice cuál sigue.
     *
     * @param  array<int,array{posicion:?string, estado?:string, cargado?:bool, crossdock?:bool, id?:int, codigo?:string,
     *   familia?:?string, unidades?:int}>  $items  marbetes del camión (o pallets del manifiesto)
     * @return array{posiciones:array, siguiente:?array, total:int, listas:int, cargadas:int, vacias:array, avisos:array}
     */
    public static function plano(array $items): array
    {
        $grupos = [];
        foreach ($items as $it) {
            $cd = ! empty($it['crossdock']);
            $p = $cd ? ['codigo' => 'XD'.($it['id'] ?? count($grupos)), 'lado' => null, 'bahia' => null, 'nivel' => null, 'suelto' => false, 'valido' => true,
                'etiqueta' => 'Cross-dock (llega armado)', 'corta' => 'Cross-dock', 'grupo' => self::GRUPO_CROSSDOCK] : self::leer($it['posicion'] ?? null);
            $k = $p['codigo'];
            $grupos[$k] ??= $p + ['crossdock' => $cd, 'marbetes' => []];
            $grupos[$k]['marbetes'][] = [
                'id' => $it['id'] ?? null, 'codigo' => $it['codigo'] ?? null, 'familia' => $it['familia'] ?? null,
                'estado' => $it['estado'] ?? 'pending', 'cargado' => ! empty($it['cargado']), 'unidades' => (int) ($it['unidades'] ?? 0),
            ] + array_diff_key($it, array_flip(['posicion', 'estado', 'cargado', 'crossdock', 'id', 'codigo', 'familia', 'unidades']));
        }
        uasort($grupos, fn ($a, $b) => self::claveDe($a) <=> self::claveDe($b));

        $posiciones = [];
        $avisos = [];
        $n = 0;
        foreach ($grupos as $g) {
            $ms = $g['marbetes'];
            $g['orden'] = ++$n;
            $g['estado'] = self::estado($ms);
            $g['unidades'] = array_sum(array_column($ms, 'unidades'));
            $g['familias'] = array_values(array_unique(array_filter(array_column($ms, 'familia'))));
            if (! $g['valido']) {
                $avisos[] = $g['codigo'] === ''
                    ? count($ms).' marbete(s) sin posición en el camión: se cargan al final. Revisa el pie del marbete.'
                    : "La posición «{$g['codigo']}» no se entiende (debería ser A1..A5, C1..C5, con -I / -S, o SUELTOS): se carga al final. Revisa el marbete ".implode(', ', array_filter(array_column($ms, 'codigo'))).'.';
            }
            $posiciones[] = $g;
        }
        // Un superior sin su inferior en el camión: se avisa (puede ser un error del marbete).
        $codigos = array_column($posiciones, 'codigo');
        foreach ($posiciones as $p) {
            if ($p['nivel'] === 'superior' && ! in_array("{$p['lado']}{$p['bahia']}-I", $codigos, true) && ! in_array("{$p['lado']}{$p['bahia']}", $codigos, true)) {
                $avisos[] = "{$p['codigo']} va arriba pero no hay pallet abajo en la bahía {$p['bahia']} lado {$p['lado']}.";
            }
        }
        $ocupadas = [];
        foreach ($posiciones as $p) {
            if ($p['grupo'] === self::GRUPO_CAMION) {
                $ocupadas[$p['lado'].$p['bahia']] = true;
            }
        }
        $vacias = [];
        for ($b = 1; $b <= self::BAHIAS; $b++) {
            foreach (self::LADOS as $l) {
                if (! isset($ocupadas[$l.$b])) {
                    $vacias[] = $l.$b;
                }
            }
        }
        $siguiente = null;
        foreach ($posiciones as $p) {
            if ($p['estado'] !== 'cargado') {
                $siguiente = ['codigo' => $p['codigo'], 'etiqueta' => $p['etiqueta'], 'orden' => $p['orden'], 'estado' => $p['estado'], 'listo' => $p['estado'] === 'listo'];
                break;
            }
        }

        return [
            'posiciones' => $posiciones,
            'siguiente' => $siguiente,
            'total' => count($posiciones),
            'listas' => count(array_filter($posiciones, fn ($p) => in_array($p['estado'], ['listo', 'cargado'], true))),
            'cargadas' => count(array_filter($posiciones, fn ($p) => $p['estado'] === 'cargado')),
            'vacias' => $vacias,
            'avisos' => $avisos,
        ];
    }

    /** Estado del pallet físico según sus marbetes: cargado (todos) > listo (todos terminados) > armando > en cola. */
    public static function estado(array $marbetes): string
    {
        $vivos = array_filter($marbetes, fn ($m) => ($m['estado'] ?? '') !== 'cancelled');
        if (! $vivos) {
            return 'cola';
        }
        if (count(array_filter($vivos, fn ($m) => ! empty($m['cargado']))) === count($vivos)) {
            return 'cargado';
        }
        $listos = count(array_filter($vivos, fn ($m) => ($m['estado'] ?? '') === 'completed' || ! empty($m['cargado'])));
        if ($listos === count($vivos)) {
            return 'listo';
        }
        $activos = count(array_filter($vivos, fn ($m) => ($m['estado'] ?? '') === 'active'));

        return $activos || $listos ? 'armando' : 'cola';
    }
}

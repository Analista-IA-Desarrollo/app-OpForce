<?php

namespace App\Nucleo\Backend\Servicios\CargueT2;

/**
 * Cargue T2 (transporte secundario): cruce marbete ↔ ruta del tablero y orden de la cola.
 *
 * Lógica pura (sin base de datos), traducida de Indega `src/frontend/services/orden-t2.ts`
 * y `prioridad.ts` (ver Documentos/CARGUE-T2.md de Indega). La usan Transporte (el tablero
 * del día) e Indega (la cola de marbetes de cada familia), por eso vive en el Núcleo.
 *
 * Plan del día (lo arma Transporte, ver PlanCargueT2):
 *   ['fecha' => 'Y-m-d', 'version' => 'd3'|'b5', 'desdeBase' => bool, 'andenes' => [nombres en orden],
 *    'rutas' => [['codigo','base','viaje','anden','andenId','orden','posicion_global','estado'], …]]
 * Contexto de la cola: ['plan' => plan|null, 'opciones' => ['ordenarCola' => bool, 'despachadas' => 'final'|'excluir'|'normal']]
 * Marbete: arreglo con 'ruta' y 'rutaNombre' (como los guarda Indega).
 */
class OrdenT2Servicio
{
    public const PENDIENTE = 'PENDIENTE';

    public const EN_PROCESO = 'EN_PROCESO';

    public const DESPACHADA = 'DESPACHADA';

    /** Mayúsculas, espacios seguidos en uno y sin espacios en los extremos. */
    public static function limpio(?string $s): string
    {
        return trim(preg_replace('/\s+/u', ' ', mb_strtoupper((string) $s)));
    }

    /** Código de ruta del tablero: «p91 2» → P91-2, «P33-01» → P33-1, «1» → 1. */
    public static function normalizarCodigo(?string $s): ?array
    {
        $t = static::limpio($s);
        if ($t === '') {
            return null;
        }
        if (preg_match('/^([A-Z0-9]+)\s*[-\s\/]\s*0*(\d+)$/', $t, $m)) {
            $viaje = (int) $m[2];

            return ['base' => $m[1], 'viaje' => $viaje, 'codigo' => $m[1].'-'.$viaje];
        }
        $base = preg_replace('/[\s-]+/', '', $t);

        return ['base' => $base, 'viaje' => null, 'codigo' => $base];
    }

    /**
     * Clave del marbete para buscarlo en el tablero: últimos 3 caracteres del código de ruta antes de «/»
     * (KA2P33/402507384 → P33; MBT KA2A01-1 → A01, viaje 1) y el viaje de rutaNombre (2P33/1 → 1).
     */
    public static function claveDeMarbete(?string $ruta, ?string $rutaNombre): ?array
    {
        $r = preg_replace('/\s+/', '', explode('/', static::limpio($ruta))[0]);
        $partes = array_map(fn ($x) => preg_replace('/\s+/', '', $x), explode('/', static::limpio($rutaNombre)));
        $nomCod = $partes[0] ?? '';
        $nomViaje = $partes[1] ?? '';
        $viaje = ($nomViaje !== '' && preg_match('/^\d+$/', $nomViaje)) ? (int) $nomViaje : null;
        $cod = $r;
        if ($cod !== '') {
            if (preg_match('/^(.*?)-0*(\d{1,2})$/', $cod, $mbt)) {
                $cod = $mbt[1];
                $viaje ??= (int) $mbt[2];
            }
        } else {
            $cod = preg_replace('/-0*\d{1,2}$/', '', $nomCod);
        }
        if (mb_strlen($cod) < 3) {
            return null;
        }

        return ['base' => mb_substr($cod, -3), 'viaje' => $viaje];
    }

    /** Índice código normalizado → ruta del plan (si se repite, gana la primera). */
    public static function indice(array $plan): array
    {
        $ix = [];
        foreach ($plan['rutas'] ?? [] as $r) {
            $n = static::normalizarCodigo($r['codigo']);
            if ($n && ! isset($ix[$n['codigo']])) {
                $ix[$n['codigo']] = $r;
            }
        }

        return $ix;
    }

    /** Agrega el índice de búsqueda al plan (se calcula una vez). */
    public static function conIndice(array $plan): array
    {
        $plan['indice'] = static::indice($plan);

        return $plan;
    }

    public static function buscarRuta(?array $plan, ?string $ruta, ?string $rutaNombre): ?array
    {
        if (! $plan || empty($plan['rutas'])) {
            return null;
        }
        $k = static::claveDeMarbete($ruta, $rutaNombre);
        if (! $k) {
            return null;
        }
        $ix = $plan['indice'] ?? static::indice($plan);

        return ($k['viaje'] !== null ? ($ix[$k['base'].'-'.$k['viaje']] ?? null) : null) ?? $ix[$k['base']] ?? null;
    }

    public static function estadoRuta($inicio, $fin): string
    {
        return ($inicio && $fin) ? static::DESPACHADA : ($inicio ? static::EN_PROCESO : static::PENDIENTE);
    }

    /**
     * Posición global: todos los #1 en el orden de las columnas, luego todos los #2…
     * $rutas: [['anden','orden',…]]; $andenes: nombres en orden.
     */
    public static function conPosicionGlobal(array $rutas, array $andenes): array
    {
        $idx = array_flip(array_values($andenes));
        usort($rutas, function ($a, $b) use ($idx) {
            $ia = $idx[$a['anden']] ?? 999;
            $ib = $idx[$b['anden']] ?? 999;

            return ($a['orden'] <=> $b['orden']) ?: ($ia <=> $ib) ?: strcmp($a['anden'], $b['anden']);
        });
        foreach ($rutas as $i => &$r) {
            $r['posicion_global'] = $i + 1;
        }
        unset($r);

        return $rutas;
    }

    public static function activo(?array $ctx): bool
    {
        return $ctx && ($ctx['opciones']['ordenarCola'] ?? true) !== false && ! empty($ctx['plan']['rutas']);
    }

    /** grupo 0 = en el tablero (por posición), 1 = «Sin T2», 2 = ruta despachada. */
    public static function rango(?string $ruta, ?string $rutaNombre, ?array $plan, string $despachadas = 'final'): array
    {
        $r = static::buscarRuta($plan, $ruta, $rutaNombre);
        if (! $r) {
            return ['grupo' => 1, 'pos' => 0, 'ruta' => null];
        }

        return [
            'grupo' => ($r['estado'] === static::DESPACHADA && $despachadas !== 'normal') ? 2 : 0,
            'pos' => (int) ($r['posicion_global'] ?? 0),
            'ruta' => $r,
        ];
    }

    /** Comparador de dos marbetes ['ruta','rutaNombre'] por el tablero (0 si el orden T2 no está activo). */
    public static function comparar(array $a, array $b, ?array $ctx): int
    {
        if (! static::activo($ctx)) {
            return 0;
        }
        $d = $ctx['opciones']['despachadas'] ?? 'final';
        $ra = static::rango($a['ruta'] ?? null, $a['rutaNombre'] ?? null, $ctx['plan'], $d);
        $rb = static::rango($b['ruta'] ?? null, $b['rutaNombre'] ?? null, $ctx['plan'], $d);

        return ($ra['grupo'] <=> $rb['grupo']) ?: ($ra['pos'] <=> $rb['pos']);
    }

    /** Con «Fuera de la cola», los marbetes de rutas despachadas no se pueden tomar (salvo prioridad del camión). */
    public static function excluido(array $m, ?array $ctx): bool
    {
        return static::activo($ctx) && ($ctx['opciones']['despachadas'] ?? 'final') === 'excluir'
            && (static::buscarRuta($ctx['plan'], $m['ruta'] ?? null, $m['rutaNombre'] ?? null)['estado'] ?? null) === static::DESPACHADA;
    }

    /** Chip «#3 · ANDEN2» (# dentro del andén) o null si la ruta no está en el tablero. */
    public static function chip(?string $ruta, ?string $rutaNombre, ?array $plan): ?array
    {
        $r = static::buscarRuta($plan, $ruta, $rutaNombre);
        if (! $r) {
            return null;
        }

        return [
            'texto' => '#'.$r['orden'].' · '.$r['anden'],
            'estado' => $r['estado'],
            'codigo' => $r['codigo'],
            'orden' => (int) $r['orden'],
            'anden' => $r['anden'],
            'posicion' => (int) ($r['posicion_global'] ?? 0),
        ];
    }

    // ── Prioridad manual del camión (CRÍTICO / URGENTE) ────────────────────

    public const NIVELES = [
        'critico' => ['label' => 'CRÍTICO', 'color' => '#DC2626', 'orden' => 0],
        'urgente' => ['label' => 'URGENTE', 'color' => '#EA580C', 'orden' => 1],
    ];

    /** Clave del camión: cam:{camión} o ruta:{ruta antes de «/»}. */
    public static function claveCamion(?string $camion, ?string $ruta): ?string
    {
        if (trim((string) $camion) !== '') {
            return 'cam:'.trim($camion);
        }
        if (trim((string) $ruta) !== '') {
            return 'ruta:'.trim(explode('/', $ruta)[0]);
        }

        return null;
    }

    public static function etiquetaCamion(string $clave): string
    {
        return str_starts_with($clave, 'cam:') ? 'Camión '.substr($clave, 4) : 'Ruta '.substr($clave, 5);
    }

    /**
     * Orden de la cola de una familia (prioridad.ts › ordenarCola):
     * 1) CRÍTICO < URGENTE < resto (a igual nivel, el marcado antes); 2) tablero T2 (posición; «Sin T2» y
     * despachadas al final); 3) $desempate (preferencia del armador); 4) código; 5) llegada.
     *
     * $items: [['ruta','rutaNombre','camion','codigo','llegada', …]]; $prioridades: [claveCamion => ['nivel','at']].
     * Con «Fuera de la cola» quita los marbetes de rutas despachadas que no tienen prioridad.
     */
    public static function ordenarCola(array $items, array $prioridades, ?array $ctx, ?callable $desempate = null): array
    {
        if ($ctx && ! empty($ctx['plan']) && ! isset($ctx['plan']['indice'])) {
            $ctx['plan'] = static::conIndice($ctx['plan']);
        }
        $rango = function ($m) use ($prioridades) {
            $p = $prioridades[static::claveCamion($m['camion'] ?? null, $m['ruta'] ?? null) ?? ''] ?? null;

            return $p ? [static::NIVELES[$p['nivel']]['orden'] ?? 9, (int) ($p['at'] ?? 0)] : [9, 0];
        };
        if (($ctx['opciones']['despachadas'] ?? null) === 'excluir') {
            $items = array_values(array_filter($items, fn ($m) => ! static::excluido($m, $ctx) || $rango($m)[0] < 9));
        }
        $items = array_values($items);
        $pos = array_keys($items);
        $orden = array_combine($pos, $pos);
        usort($pos, function ($ia, $ib) use ($items, $rango, $ctx, $desempate) {
            $a = $items[$ia];
            $b = $items[$ib];
            $ra = $rango($a);
            $rb = $rango($b);

            return ($ra[0] <=> $rb[0]) ?: ($ra[1] <=> $rb[1])
                ?: static::comparar($a, $b, $ctx)
                ?: ($desempate ? $desempate($a, $b) : 0)
                ?: strcmp((string) ($a['codigo'] ?? ''), (string) ($b['codigo'] ?? ''))
                ?: (($a['llegada'] ?? 0) <=> ($b['llegada'] ?? 0))
                ?: ($ia <=> $ib);
        });

        return array_map(fn ($i) => $items[$i], $pos);
    }
}

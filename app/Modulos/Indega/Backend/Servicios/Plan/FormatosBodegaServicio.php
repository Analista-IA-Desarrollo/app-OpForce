<?php

namespace App\Modulos\Indega\Backend\Servicios\Plan;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\MarbeteProducto;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Inventario\MarbetesInventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use Illuminate\Support\Facades\DB;

/**
 * Configuración → Formatos y estiba (port de config-formatos.tsx y config-maestro.tsx).
 *
 * Las medidas se registran por FORMATO de caja (unos 20–25), no por SKU. La tabla se arma sola con
 * los marbetes cargados y el maestro de productos, y sugiere medidas; un supervisor con un metro
 * corrige lo que haga falta. Se guarda en la config de la bodega: «formatos» y «estiba».
 * El maestro va en IDG_MAESTRO_PRODUCTOS.
 */
class FormatosBodegaServicio
{
    /** Días de marbetes que se miran para saber qué formatos se arman. */
    protected const DIAS = 60;

    public function estiba(Bodega $b): array
    {
        return array_merge(FormatosServicio::ESTIBA_DEFECTO, (array) $b->cfg('estiba', []));
    }

    public function vista(Bodega $b): array
    {
        $formatos = (array) $b->cfg('formatos', []);
        $estiba = $this->estiba($b);
        $aprendido = (array) $b->cfg('cajasPorCamaFormato', []);
        $maestro = MaestroProducto::where('BODE_ID', $b->BODE_ID)->get()->keyBy('MAPM_SKU');

        // Formatos de lo armado (por cajas), del maestro y los ya medidos.
        $filas = [];
        $prods = MarbeteProducto::query()
            ->join('IDG_MARBETES as m', 'm.MARB_ID', '=', 'IDG_MARBETES_PRODUCTOS.MARB_ID')
            ->where('m.BODE_ID', $b->BODE_ID)->where('m.MARB_FECHACREADO', '>=', now()->subDays(self::DIAS))
            ->groupBy('MAPR_CODIGO', 'MAPR_DESCRIPCION')
            ->get([DB::raw('"MAPR_CODIGO" as codigo'), DB::raw('"MAPR_DESCRIPCION" as descripcion'), DB::raw('sum("MAPR_CANTIDAD") as cajas')]);
        $agregar = function (string $desc, string $codigo, int $cajas) use (&$filas) {
            $f = FormatosServicio::formatoDe(PlanArmadoServicio::descripcionBase($desc));
            if ($f['envase'] === 'OTRO') {
                return;
            }
            $filas[$f['clave']] ??= ['clave' => $f['clave'], 'nombre' => $f['nombre'], 'ejemplo' => $desc, 'skus' => [], 'cajas' => 0];
            $filas[$f['clave']]['skus'][MaestroServicio::normSku($codigo)] = true;
            $filas[$f['clave']]['cajas'] += $cajas;
        };
        foreach ($prods as $p) {
            $agregar((string) $p->descripcion, (string) $p->codigo, (int) $p->cajas);
        }
        foreach ($maestro as $sku => $m) {
            if ($m->MAPM_TENDIDO) {
                $agregar($m->MAPM_DESCRIPCION, (string) $sku, 0);
            }
        }
        foreach (array_keys($formatos) as $clave) {
            if (! isset($filas[$clave])) {
                [$env, $ml, $und] = array_pad(explode('-', $clave), 3, '');
                $filas[$clave] = ['clave' => $clave, 'nombre' => "{$env} {$ml} ×{$und}", 'ejemplo' => '—', 'skus' => [], 'cajas' => 0];
            }
        }
        usort($filas, fn ($a, $c) => $c['cajas'] <=> $a['cajas']);

        $moda = function (array $vs) {
            if (! $vs) {
                return null;
            }
            $n = array_count_values($vs);
            arsort($n);

            return (int) array_key_first($n);
        };
        $total = array_sum(array_column($filas, 'cajas'));
        $cajasMaestro = 0;
        $conMaestro = 0;
        $out = [];
        foreach ($filas as $f) {
            $info = FormatosServicio::formatoDe($f['ejemplo'] !== '—' ? $f['ejemplo'] : '');
            $med = (array) ($formatos[$f['clave']] ?? []);
            $items = array_filter(array_map(fn ($sku) => $maestro[$sku] ?? null, array_keys($f['skus'])));
            $tendidos = array_values(array_filter(array_map(fn ($m) => $m->MAPM_TENDIDO, $items)));
            $alturas = array_values(array_filter(array_map(fn ($m) => $m->MAPM_ALTURA, $items)));
            $tMaestro = $moda($tendidos);
            $porMed = FormatosServicio::cajasPorCamaPorMedidas($med, $estiba);
            $cpc = $tMaestro ?: (($aprendido[$f['clave']] ?? 0) ?: ($porMed ?: FormatosServicio::cajasPorCamaEstimadas($info)));
            $fuente = $tMaestro ? (count(array_unique($tendidos)) > 1 ? 'maestro (varía por SKU)' : 'del maestro') : (! empty($aprendido[$f['clave']]) ? 'de los marbetes' : ($porMed ? 'por medidas' : 'estimado'));
            if ($tMaestro) {
                $conMaestro++;
                $cajasMaestro += $f['cajas'];
            }
            $huella = FormatosServicio::huellaEstimada($info, $tMaestro, $estiba);
            $out[] = [
                'clave' => $f['clave'], 'nombre' => $f['nombre'], 'ejemplo' => $f['ejemplo'], 'skus' => count($f['skus']), 'cajas' => $f['cajas'],
                'cajasPorCama' => $cpc, 'fuente' => $fuente,
                'camasMin' => $alturas ? min($alturas) : null, 'camasMax' => $alturas ? max($alturas) : null,
                'sugerido' => ['largo' => $huella['largo'] ?? null, 'ancho' => $huella['ancho'] ?? null, 'alto' => FormatosServicio::altoEstimado($info, $moda($alturas)), 'peso' => FormatosServicio::pesoSugerido($info)],
                'medidas' => $med ?: (object) [],
            ];
        }

        // ¿El plan cuadró? — respuestas de los armadores en los últimos 30 días.
        $fb = Marbete::where('BODE_ID', $b->BODE_ID)->whereNotNull('MARB_PLANFEEDBACK')->where('MARB_FECHACREADO', '>=', now()->subDays(30))->pluck('MARB_PLANFEEDBACK');
        $motivos = [];
        foreach ($fb as $r) {
            if (empty($r['ok'])) {
                $k = $r['motivo'] ?? 'Otro';
                $motivos[$k] = ($motivos[$k] ?? 0) + 1;
            }
        }
        arsort($motivos);

        return [
            'estiba' => $estiba, 'filas' => $out, 'totalCajas' => $total, 'conMaestro' => $conMaestro, 'cajasMaestro' => $cajasMaestro,
            'maestro' => $this->resumenMaestro($b),
            'feedback' => ['total' => $fb->count(), 'ok' => $fb->filter(fn ($r) => ! empty($r['ok']))->count(), 'motivos' => $motivos ?: (object) []],
        ];
    }

    /** Guarda la estiba y las medidas corregidas por formato. */
    public function guardar(Bodega $b, array $estiba, array $formatos): void
    {
        $actor = Actor::actual();
        $num = fn ($v) => is_numeric($v) && $v > 0 ? $v + 0 : null;
        $antes = (array) $b->cfg('formatos', []);
        $limpios = [];
        foreach ($formatos as $clave => $m) {
            $clave = substr((string) $clave, 0, 40);
            $x = array_filter(['largo' => $num($m['largo'] ?? null), 'ancho' => $num($m['ancho'] ?? null), 'alto' => $num($m['alto'] ?? null), 'peso' => $num($m['peso'] ?? null), 'aguantaCajas' => $num($m['aguantaCajas'] ?? null)], fn ($v) => $v !== null);
            if (! $x) {
                continue;
            }
            // Quién y cuándo la midió: se conserva si no cambió.
            $previo = (array) ($antes[$clave] ?? []);
            $igual = array_intersect_key($previo, $x) == $x && count(array_intersect_key($previo, ['largo' => 1, 'ancho' => 1, 'alto' => 1, 'peso' => 1, 'aguantaCajas' => 1])) === count($x);
            $limpios[$clave] = $x + ($igual && isset($previo['medidoAt']) ? ['medidoPorName' => $previo['medidoPorName'] ?? '', 'medidoAt' => $previo['medidoAt']] : ['medidoPorName' => $actor->nombre, 'medidoAt' => (int) round(microtime(true) * 1000)]);
        }
        $e = [];
        foreach (FormatosServicio::ESTIBA_DEFECTO as $k => $v) {
            $e[$k] = is_numeric($estiba[$k] ?? null) ? max(0, $estiba[$k] + 0) : $v;
        }
        $b->ajustarConfig(['formatos' => $limpios ?: (object) [], 'estiba' => $e]);
        $b->save();
        BitacoraServicio::registrar($b->BODE_ID, 'configuracion', 'Formatos y estiba: '.count($limpios).' formato(s) medido(s), estiba '.$e['largo'].'×'.$e['ancho'].' cm', [], $actor);
        TiempoReal::avisar($b->BODE_ID, 'configuracion');
    }

    // ─── Maestro de productos ─────────────────────────────────────────────

    public function resumenMaestro(Bodega $b): ?array
    {
        $info = $b->cfg('maestroInfo');
        if (! $info) {
            return null;
        }

        return $info;
    }

    /** Guarda el maestro leído del Excel: reemplaza el anterior entero. */
    public function guardarMaestro(Bodega $b, array $maestro, ?string $archivo): array
    {
        $actor = Actor::actual();
        $ahora = now();
        $usuario = auth()->user()?->username ?? 'SYSTEM';
        // El maestro también es el del WMS (inventario): se actualiza fila por SKU en vez de reemplazarse, para no
        // perder lo que el WMS guarda (EAN, lote, vencimiento, activo) cuando el Excel no trae esas columnas. Los SKU
        // que ya no vienen se quitan, salvo los que tienen stock (siguen hasta que se les dé salida).
        $wms = array_flip($maestro['wms'] ?? []);
        $quedan = 0;
        DB::transaction(function () use ($b, $maestro, $ahora, $usuario, $wms, &$quedan) {
            $filas = [];
            foreach ($maestro['items'] as $sku => $it) {
                $fila = ['BODE_ID' => $b->BODE_ID, 'MAPM_SKU' => (string) $sku, 'MAPM_CREADOPOR' => $usuario, 'MAPM_FECHACREADO' => $ahora,
                    'MAPM_FECHAMODIFICADO' => $ahora, 'MAPM_FECHAELIMINADO' => null];
                foreach (MaestroProducto::CLAVES as $col => $k) {
                    $v = $it[$k] ?? null;
                    $fila[$col] = $v === null ? null : (in_array($k, ['u', 't', 'a', 'e'], true) ? (int) $v : mb_substr((string) $v, 0, $k === 'd' ? 200 : 60));
                }
                $fila['MAPM_DESCRIPCION'] ??= (string) $sku;
                if (isset($wms['ean'])) {
                    $fila['MAPM_EAN'] = ! empty($it['ean']) ? json_encode(array_values(array_unique($it['ean']))) : null;
                }
                if (isset($wms['lote'])) {
                    $fila['MAPM_MANEJALOTE'] = ! empty($it['lote']);
                }
                if (isset($wms['vence'])) {
                    $fila['MAPM_MANEJAVENCE'] = ! empty($it['vence']);
                }
                $filas[] = $fila;
            }
            $actualizar = array_values(array_diff(array_keys($filas[0] ?? []), ['BODE_ID', 'MAPM_SKU', 'MAPM_CREADOPOR', 'MAPM_FECHACREADO']));
            foreach (array_chunk($filas, 500) as $lote) {
                DB::table('IDG_MAESTRO_PRODUCTOS')->upsert($lote, ['BODE_ID', 'MAPM_SKU'], $actualizar);
            }
            $conStock = DB::table('IDG_STOCK')->where('BODE_ID', $b->BODE_ID)->distinct()->pluck('STOC_SKU')->all();
            $sobran = DB::table('IDG_MAESTRO_PRODUCTOS')->where('BODE_ID', $b->BODE_ID)
                ->whereNotIn('MAPM_SKU', array_map('strval', array_keys($maestro['items'])));
            $quedan = (clone $sobran)->whereIn('MAPM_SKU', $conStock)->count();
            $sobran->whereNotIn('MAPM_SKU', $conStock)->delete();
        });
        $info = ['total' => (int) $maestro['total'], 'conTendido' => (int) $maestro['conTendido'], 'archivo' => $archivo, 'actualizadoAt' => (int) round(microtime(true) * 1000), 'actualizadoPorName' => $actor->nombre];
        $b->ajustarConfig(['maestroInfo' => $info]);
        $b->save();
        BitacoraServicio::registrar($b->BODE_ID, 'configuracion', "Maestro de productos: {$info['total']} productos ({$info['conTendido']} con tendido y altura)"
            .($quedan ? "; {$quedan} que ya no vienen siguen porque tienen stock" : ''), [], $actor);
        TiempoReal::avisar($b->BODE_ID, 'configuracion');
        // Con las unidades por caja nuevas, los marbetes que no se pudieron descontar del inventario se descuentan.
        app()->terminating(fn () => rescue(fn () => app(MarbetesInventarioServicio::class)->recalcular($b)));

        return $info;
    }

    /** Productos del maestro para ver en pantalla (40, o 200 si se busca). */
    public function listaMaestro(Bodega $b, ?string $buscar): array
    {
        $q = MaestroProducto::where('BODE_ID', $b->BODE_ID);
        $t = trim((string) $buscar);
        if ($t !== '') {
            $q->where(fn ($w) => $w->where('MAPM_SKU', 'like', '%'.$t.'%')->orWhere('MAPM_DESCRIPCION', 'ilike', '%'.$t.'%'));
        }
        $total = (clone $q)->count();

        return [
            'total' => $total,
            'items' => $q->orderByRaw('"MAPM_TENDIDO" is null')->orderBy('MAPM_DESCRIPCION')->limit($t !== '' ? 200 : 40)->get()
                ->map(fn ($m) => ['sku' => $m->MAPM_SKU] + $m->item())->values(),
        ];
    }
}

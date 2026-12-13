<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use Illuminate\Support\Str;

/**
 * Kits y promociones: pedidos que se arman juntando productos (combos, exhibidores). Son marbetes de tipo «kit»
 * que el armador toma de la cola como cualquier otro, con su receta paso a paso.
 *
 * Tipos de kit en BODE_CONFIG.kitTipos (Configuración › Despacho y retornos):
 *   [{id, nombre, skus[] (códigos SAP que lo identifican), minutos (tiempo estándar por kit),
 *     receta[{codigo, descripcion, cantidad}] (componentes por kit), pasos (instrucciones)}]
 *
 * Tiempo esperado de un marbete kit = número de kits × minutos del tipo (en vez de la regla de 3 por unidades).
 */
final class KitsServicio
{
    /** Tipos por bodega, leídos una vez por petición (los pide paraVista() de cada marbete kit). */
    private static array $cache = [];

    /** @return array<int,array> */
    public static function tipos(Bodega $b): array
    {
        $l = $b->cfg('kitTipos');

        return is_array($l) ? array_values($l) : [];
    }

    public static function tipo(Bodega $b, ?string $id): ?array
    {
        return $id ? collect(self::tipos($b))->firstWhere('id', $id) : null;
    }

    /** Limpia lo que llega de la pantalla de configuración. */
    public static function limpiar(array $kits): array
    {
        $out = [];
        foreach ($kits as $k) {
            $nombre = trim((string) ($k['nombre'] ?? ''));
            if ($nombre === '') {
                continue;
            }
            $receta = [];
            foreach ((array) ($k['receta'] ?? []) as $r) {
                $codigo = OrdenArmadoServicio::normSku($r['codigo'] ?? '');
                $cant = (int) ($r['cantidad'] ?? 0);
                if ($codigo !== '' && $cant > 0) {
                    $receta[] = ['codigo' => $codigo, 'descripcion' => mb_substr(trim((string) ($r['descripcion'] ?? '')), 0, 120), 'cantidad' => $cant];
                }
            }
            $out[] = [
                'id' => ($k['id'] ?? '') !== '' ? (string) $k['id'] : (Str::slug($nombre) ?: 'kit').'-'.Str::lower(Str::random(4)),
                'nombre' => mb_substr($nombre, 0, 80),
                'skus' => OrdenArmadoServicio::parsearSkus(is_array($k['skus'] ?? null) ? implode("\n", $k['skus']) : (string) ($k['skus'] ?? '')),
                'minutos' => max(0.1, min(600, (float) ($k['minutos'] ?? 2))),
                'receta' => $receta,
                'pasos' => mb_substr(trim((string) ($k['pasos'] ?? '')), 0, 1000),
            ];
        }

        return $out;
    }

    /**
     * Carga SAP: si un producto del marbete es el SKU de un tipo de kit, el marbete queda como kit
     * y sus kits son la cantidad de ese producto. Devuelve true si lo marcó.
     */
    public static function detectar(Marbete $m, array $tipos): bool
    {
        if (! $tipos) {
            return false;
        }
        foreach ($tipos as $t) {
            $set = array_flip($t['skus'] ?? []);
            if (! $set) {
                continue;
            }
            $kits = 0;
            foreach ($m->todosLosProductos as $p) {
                if (isset($set[OrdenArmadoServicio::normSku($p->MAPR_CODIGO)])) {
                    $kits += (int) $p->MAPR_CANTIDAD;
                }
            }
            if ($kits > 0) {
                $m->fill(['MARB_TIPO' => 'kit', 'MARB_KITTIPO' => $t['id'], 'MARB_KITS' => $kits])->save();

                return true;
            }
        }

        return false;
    }

    /** El administrador marca (o desmarca con $tipoId null) un marbete como kit. */
    public static function marcar(Marbete $m, ?string $tipoId, ?int $kits, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        if (in_array($m->MARB_ESTADO, ['completed', 'cancelled'], true)) {
            throw new \DomainException('El marbete ya está terminado o cancelado.');
        }
        $tipo = self::tipo($m->bodega, $tipoId);
        if ($tipoId && ! $tipo) {
            throw new \DomainException('Ese tipo de kit no existe. Créalo en Configuración › Despacho y retornos.');
        }
        $m->fill($tipo ? ['MARB_TIPO' => 'kit', 'MARB_KITTIPO' => $tipo['id'], 'MARB_KITS' => max(1, (int) $kits)]
            : ['MARB_TIPO' => 'normal', 'MARB_KITTIPO' => null, 'MARB_KITS' => null])->save();
        BitacoraServicio::registrar($m->BODE_ID, 'marbete_kit', $tipo ? "{$actor->nombre} marcó {$m->MARB_CODIGO} como kit «{$tipo['nombre']}» × {$m->MARB_KITS}"
            : "{$actor->nombre} quitó la marca de kit de {$m->MARB_CODIGO}", ['familia' => $m->familia?->FAMI_CODIGO], $actor);
        TiempoReal::avisar($m->BODE_ID, 'marbete', ['id' => $m->MARB_ID]);
    }

    /** Lo que ven las pantallas de un marbete kit (null si es normal). */
    public static function info(Marbete $m): ?array
    {
        if ($m->MARB_TIPO !== 'kit') {
            return null;
        }
        $tipos = self::$cache[$m->BODE_ID] ??= self::tipos($m->relationLoaded('bodega') ? $m->bodega : Bodega::findOrFail($m->BODE_ID));
        $t = collect($tipos)->firstWhere('id', $m->MARB_KITTIPO);

        return ['tipo' => $m->MARB_KITTIPO, 'nombre' => $t['nombre'] ?? 'Kit', 'kits' => (int) $m->MARB_KITS, 'minutos' => $t['minutos'] ?? null,
            'receta' => $t['receta'] ?? [], 'pasos' => $t['pasos'] ?? ''];
    }

    /** Minutos estándar por tipo de kit [id => minutos] (para TiempoEsperadoServicio). */
    public static function minutosPorTipo(Bodega $b): array
    {
        $out = [];
        foreach (self::tipos($b) as $t) {
            if (! empty($t['minutos'])) {
                $out[$t['id']] = (float) $t['minutos'];
            }
        }

        return $out;
    }
}

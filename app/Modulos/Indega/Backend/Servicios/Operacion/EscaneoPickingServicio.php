<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\MarbeteProducto;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;

/**
 * Escaneo del producto en el picking (función 1 del WMS). El armador escanea la caja de la línea: si es el producto
 * correcto (ReglasEscaneo) la línea queda «escaneada»; si es otro, se cuenta el error y se le dice cuál leyó.
 * Con la bodega en modo obligatorio (BODE_CONFIG.escaneoPicking), la app del armador no deja marcar listo un
 * producto que tiene EAN en el maestro sin escanearlo. Sin EAN no se puede exigir: se marca como siempre (○).
 */
class EscaneoPickingServicio
{
    public static function modo(Bodega $b): string
    {
        return ReglasEscaneo::modo($b->cfg('escaneoPicking', 'no'));
    }

    /** EAN del maestro por SKU normalizado: [sku => [ean, …]] (solo los que tienen). */
    public static function eans(int $bodeId, array $skus): array
    {
        $skus = array_values(array_unique(array_filter(array_map(fn ($s) => ReglasEscaneo::normSku((string) $s), $skus))));
        if (! $skus) {
            return [];
        }
        $out = [];
        foreach (MaestroProducto::where('BODE_ID', $bodeId)->whereIn('MAPM_SKU', $skus)->whereNotNull('MAPM_EAN')->get(['MAPM_SKU', 'MAPM_EAN']) as $m) {
            if ($m->MAPM_EAN) {
                $out[$m->MAPM_SKU] = array_values(array_map('strval', $m->MAPM_EAN));
            }
        }

        return $out;
    }

    /** ¿La app del armador debe pedir el escaneo antes de marcar este producto listo? */
    public function exige(MarbeteProducto $p): bool
    {
        $m = $p->marbete;
        $b = Bodega::find($m->BODE_ID);

        return $b && ReglasEscaneo::exige(self::modo($b), self::eans($m->BODE_ID, [$p->MAPR_CODIGO])[ReglasEscaneo::normSku($p->MAPR_CODIGO)] ?? [], (bool) $p->MAPR_ESCANEADOAT);
    }

    /**
     * Registra una lectura en la línea. Devuelve ['ok' => true] o ['ok' => false, 'mensaje' => qué se leyó].
     */
    public function escanear(MarbeteProducto $p, string $codigo, ?int $at = null): array
    {
        $m = $p->marbete;
        $leido = mb_substr(ReglasEscaneo::limpiar($codigo), 0, 40);
        $eans = self::eans($m->BODE_ID, [$p->MAPR_CODIGO])[ReglasEscaneo::normSku($p->MAPR_CODIGO)] ?? [];
        if (ReglasEscaneo::coincide($leido, $p->MAPR_CODIGO, $eans)) {
            $ahora = RelojServicio::ahoraMs();
            $cuando = $at ? min($at, $ahora) : $ahora;
            $p->fill(['MAPR_ESCANEADO' => $leido, 'MAPR_ESCANEADOAT' => $p->MAPR_ESCANEADOAT ?? RelojServicio::fecha($cuando)])->save();
            TiempoReal::avisar($m->BODE_ID, 'producto', ['marbete' => $m->MARB_ID]);

            return ['ok' => true];
        }
        $p->increment('MAPR_ESCANEOSMAL');
        BitacoraServicio::registrar($m->BODE_ID, 'membrete_escaneo_mal', "Escaneo equivocado en {$m->MARB_CODIGO}: se esperaba {$p->MAPR_CODIGO} y se leyó {$leido}",
            ['familia' => $m->familia?->FAMI_CODIGO, 'persona' => $m->PERS_ID, 'personaNombre' => $m->armador?->nombre]);

        return ['ok' => false, 'mensaje' => $this->queEs($m->BODE_ID, $leido, $p)];
    }

    /** Texto para el armador: qué leyó en vez del producto de la línea. */
    protected function queEs(int $bodeId, string $leido, MarbeteProducto $p): string
    {
        $esperado = "Esta línea es {$p->MAPR_CODIGO} · ".mb_substr((string) $p->MAPR_DESCRIPCION, 0, 40).'.';
        if (ReglasEscaneo::esUbicacion($leido)) {
            return "Escaneaste una ubicación, no la caja. {$esperado}";
        }
        $otro = null;
        if ($g = ReglasEscaneo::gtin($leido)) {
            foreach (MaestroProducto::where('BODE_ID', $bodeId)->whereNotNull('MAPM_EAN')->get(['MAPM_SKU', 'MAPM_DESCRIPCION', 'MAPM_EAN']) as $x) {
                if (ReglasEscaneo::coincide($leido, null, $x->MAPM_EAN ?? [])) {
                    $otro = $x;
                    break;
                }
            }
        }
        $otro ??= MaestroProducto::where('BODE_ID', $bodeId)->where('MAPM_SKU', ReglasEscaneo::normSku($leido))->first(['MAPM_SKU', 'MAPM_DESCRIPCION']);

        return $otro
            ? "Esa caja es {$otro->MAPM_SKU} · ".mb_substr((string) $otro->MAPM_DESCRIPCION, 0, 40).", no la de esta línea. {$esperado}"
            : "El código {$leido} no es de este producto. {$esperado}";
    }
}

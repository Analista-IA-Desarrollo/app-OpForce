<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Familia;

/**
 * A qué familia pertenece un marbete (port de productoPerteneceAFamilia / clasificarMembreteAFamilia).
 * Un producto pertenece a la familia si su SKU está en sus reglas o si su descripción contiene alguno
 * de sus patrones (sin distinguir mayúsculas). El marbete va a la familia que más productos acierta.
 */
final class ClasificadorServicio
{
    /** @param array{codigo:string,descripcion:string} $p */
    public static function perteneceA(array $p, array $skus, array $patrones): bool
    {
        $codigo = trim((string) ($p['codigo'] ?? ''));
        $desc = mb_strtolower((string) ($p['descripcion'] ?? ''));
        if ($codigo !== '' && in_array($codigo, array_filter(array_map('trim', $skus)), true)) {
            return true;
        }
        foreach ($patrones as $pat) {
            $pat = mb_strtolower(trim((string) $pat));
            if ($pat !== '' && str_contains($desc, $pat)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array{codigo:string,descripcion:string}>  $productos
     * @param  iterable<Familia>  $familias
     */
    public static function familiaDe(array $productos, iterable $familias): ?object
    {
        $mejor = null;
        $puntos = 0;
        foreach ($familias as $f) {
            $skus = $f->FAMI_REGLASSKUS ?? [];
            $pats = $f->FAMI_REGLASPATRONES ?? [];
            if (! $skus && ! $pats) {
                continue;
            }
            $n = 0;
            foreach ($productos as $p) {
                if (self::perteneceA($p, $skus, $pats)) {
                    $n++;
                }
            }
            if ($n > 0 && $n > $puntos) {
                [$mejor, $puntos] = [$f, $n];
            }
        }

        return $mejor;
    }

    /** Texto normalizado para comparar nombres de familia («Pet personal» = «PETPERSONAL»). */
    public static function norm(?string $x): string
    {
        $x = \Normalizer::normalize((string) $x, \Normalizer::FORM_D) ?: (string) $x;

        return preg_replace('/[^a-z0-9]/', '', mb_strtolower(preg_replace('/\p{Mn}/u', '', $x)));
    }
}

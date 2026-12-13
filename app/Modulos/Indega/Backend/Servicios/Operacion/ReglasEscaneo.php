<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

/**
 * Escaneo del producto en el picking (función 1 del WMS): la misma regla que Frontend/Scripts/escaneo-picking.js.
 * El celular decide al instante (también sin señal) y el servidor lo vuelve a revisar. Lógica pura.
 *
 * Un código leído es el producto de la línea si es su SKU, uno de sus EAN del maestro (EAN-8, UPC-A, EAN-13,
 * GTIN-14, sin ceros a la izquierda) o el código de la caja (DUN-14) de uno de sus EAN: indicador 1-8 + los 12
 * primeros dígitos del EAN-13 + otro dígito de control. Un QR «UBI:…» es una ubicación.
 */
class ReglasEscaneo
{
    const MODOS = ['no', 'opcional', 'obligatorio'];

    public static function limpiar(?string $c): string
    {
        return mb_strtoupper((string) preg_replace('/[\s\x00-\x1F]+/u', '', (string) $c));
    }

    public static function normSku(?string $s): string
    {
        return mb_strtoupper((string) preg_replace('/^0+(?=\d)/', '', trim((string) $s)));
    }

    public static function esUbicacion(?string $c): bool
    {
        return str_starts_with(self::limpiar($c), 'UBI:');
    }

    /** GTIN comparable: solo dígitos, de 8 a 14; sin ceros a la izquierda. */
    public static function gtin(?string $c): ?string
    {
        $d = self::limpiar($c);

        return preg_match('/^\d{8,14}$/', $d) ? (string) preg_replace('/^0+(?=\d)/', '', $d) : null;
    }

    /** ¿El código leído es este producto? */
    public static function coincide(?string $leido, ?string $sku, array $eans): bool
    {
        $c = self::limpiar($leido);
        if ($c === '' || self::esUbicacion($c)) {
            return false;
        }
        if (self::normSku($sku) !== '' && self::normSku($c) === self::normSku($sku)) {
            return true;
        }
        $g = self::gtin($c);
        if ($g === null) {
            return false;
        }
        $caja = preg_match('/^[1-8]\d{13}$/', $c) ? substr($c, 1, 12) : null;
        foreach ($eans as $e) {
            $x = self::gtin((string) $e);
            if ($x === null) {
                continue;
            }
            if ($x === $g) {
                return true;
            }
            if ($caja !== null && strlen($x) <= 13 && substr(str_pad($x, 13, '0', STR_PAD_LEFT), 0, 12) === $caja) {
                return true;
            }
        }

        return false;
    }

    public static function modo(mixed $m): string
    {
        return in_array($m, self::MODOS, true) ? $m : 'no';
    }

    /** ¿Hay que escanear antes de marcarlo? Solo en modo obligatorio y si el producto tiene EAN en el maestro. */
    public static function exige(string $modo, array $eans, bool $escaneado): bool
    {
        return self::modo($modo) === 'obligatorio' && $eans !== [] && ! $escaneado;
    }
}

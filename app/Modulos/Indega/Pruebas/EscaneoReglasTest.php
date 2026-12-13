<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Operacion\ReglasEscaneo as E;
use PHPUnit\Framework\TestCase;

/** Escaneo del producto en el picking: reglas puras (las mismas que Pruebas/js/escaneo-picking.test.cjs). */
class EscaneoReglasTest extends TestCase
{
    const EAN = '7501031311309';

    public function test_sku_sin_ceros_ni_espacios(): void
    {
        $this->assertTrue(E::coincide('0120116', '120116', []));
        $this->assertTrue(E::coincide(" 120116\n", '120116', []));
        $this->assertFalse(E::coincide('120117', '120116', []));
    }

    public function test_ean_del_maestro(): void
    {
        $this->assertTrue(E::coincide(self::EAN, '120116', [self::EAN]));
        $this->assertTrue(E::coincide('0'.self::EAN, '120116', [self::EAN]));
        $this->assertTrue(E::coincide('012345678905', '1', ['12345678905']));
        $this->assertFalse(E::coincide('7501031311316', '120116', [self::EAN]));
    }

    public function test_codigo_de_la_caja_dun14(): void
    {
        $this->assertTrue(E::coincide('17501031311306', '120116', [self::EAN]));
        $this->assertTrue(E::coincide('37501031311300', '120116', [self::EAN]));
        $this->assertFalse(E::coincide('97501031311303', '120116', [self::EAN]));
        $this->assertFalse(E::coincide('17501031311406', '120116', [self::EAN]));
    }

    public function test_ubicacion_y_vacios(): void
    {
        $this->assertTrue(E::esUbicacion('ubi:A-01-1-01'));
        $this->assertFalse(E::coincide('UBI:120116', '120116', []));
        $this->assertFalse(E::coincide('', '120116', [self::EAN]));
        $this->assertFalse(E::coincide(null, '120116', [self::EAN]));
        $this->assertFalse(E::coincide('ABC', '', []));
        $this->assertNull(E::gtin('1234567'));
    }

    public function test_modo_y_exige(): void
    {
        $this->assertSame('no', E::modo('raro'));
        $this->assertTrue(E::exige('obligatorio', [self::EAN], false));
        $this->assertFalse(E::exige('obligatorio', [self::EAN], true));
        $this->assertFalse(E::exige('obligatorio', [], false));
        $this->assertFalse(E::exige('opcional', [self::EAN], false));
    }
}

<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Apoyo\Placa;
use PHPUnit\Framework\TestCase;

/** La placa se escribe siempre igual en todo Indega (carga SAP, citas, portería, manifiesto, regresos). Pura. */
class PlacaTest extends TestCase
{
    public function test_placa_escrita_de_cualquier_forma_queda_igual(): void
    {
        foreach (['xyz 789', 'XYZ-789', ' xyz789 ', 'XYZ789', 'x.y.z 7-8-9', "xyz\t789"] as $escrita) {
            $this->assertSame('XYZ789', Placa::normalizar($escrita), "«{$escrita}»");
        }
        $this->assertSame('', Placa::normalizar(null));
        $this->assertSame('', Placa::normalizar(' - '));
        $this->assertNull(Placa::oNula('  '));
        $this->assertSame('ABC12D', Placa::oNula('abc 12d'));
        $this->assertTrue(Placa::valida(Placa::normalizar('xyz 789')));
        $this->assertFalse(Placa::valida('xyz 789'));   // sin normalizar no es una placa válida
    }

    public function test_expresion_sql_usa_la_misma_regla(): void
    {
        $this->assertSame('UPPER(REGEXP_REPLACE(COALESCE("MARB_PLACA", \'\'), \'[^A-Za-z0-9]\', \'\', \'g\'))', Placa::sql('MARB_PLACA'));
    }
}

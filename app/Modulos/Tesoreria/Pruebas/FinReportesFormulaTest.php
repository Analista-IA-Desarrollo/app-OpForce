<?php

namespace App\Modulos\Tesoreria\Pruebas;

use App\Modulos\Tesoreria\Backend\Servicios\ConstructorFormulaServicio as F;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

/** Tesorería · constructor de reportes: lenguaje de fórmulas (datos ficticios, sin base de datos). */
class FinReportesFormulaTest extends TestCase
{
    private array $v = ['1' => 1000, '3' => -800, 'total' => 50, 'ventas > norte' => 7];

    public function test_margenes(): void
    {
        $this->assertEqualsWithDelta(0.2, F::calcular('([1] + [3]) / [1]', $this->v), 1e-9);
        $this->assertEqualsWithDelta(0.05, F::calcular('TOTAL / [1]', $this->v), 1e-9);
    }

    public function test_funciones_y_numeros(): void
    {
        $this->assertSame(1.0, F::calcular('MIN(1; 2, 3)', []));
        $this->assertSame(800.0, F::calcular('ABS([3])', $this->v));
        $this->assertSame(2.6, F::calcular('REDONDEAR(2,567; 1)', []));
        $this->assertSame(100.0, F::calcular('10% * [1]', $this->v));
        $this->assertSame(1.0, F::calcular('SI([1] > 0; 1; 2)', $this->v));
        $this->assertSame(7.0, F::calcular('[Ventas>Norte]', $this->v));
    }

    public function test_division_por_cero_y_referencia_faltante_dan_null(): void
    {
        $this->assertNull(F::calcular('1 / 0', []));
        $this->assertNull(F::calcular('[x] + 1', []));
    }

    public function test_rechaza_codigo(): void
    {
        foreach (['eval("x")', 'system(1)', '1 +', '[1', '$a'] as $f) {
            try {
                F::analizar($f);
                $this->fail("Debió rechazar: $f");
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }
}

<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Modelos\Personal;
use PHPUnit\Framework\TestCase;

/** Qué puede hacer cada cargo del piso (lógica pura, sin base de datos). */
class CargosPisoTest extends TestCase
{
    private function con(string $rol): Personal
    {
        $p = new Personal;
        $p->PERS_ROL = $rol;

        return $p;
    }

    public function test_cada_cargo_tiene_nombre_y_cabe_en_la_columna(): void
    {
        foreach (Personal::ROLES as $rol) {
            $this->assertArrayHasKey($rol, Personal::CARGOS);
            $this->assertLessThanOrEqual(12, strlen($rol), "PERS_ROL es varchar(12): {$rol}");
        }
    }

    public function test_cada_funcion_la_hace_alguien_y_el_supervisor_todas(): void
    {
        foreach (Personal::FUNCIONES as $f => $roles) {
            $this->assertNotEmpty($roles, $f);
            $this->assertEmpty(array_diff($roles, Personal::ROLES), $f);
            $this->assertTrue($this->con('supervisor')->hace($f));
        }
    }

    public function test_cada_quien_lo_suyo(): void
    {
        $this->assertSame(['inventario', 'conteo'], $this->con('contador')->funciones());
        $this->assertSame(['despacho', 'cargue'], $this->con('auditor')->funciones());
        $this->assertSame(['retornos'], $this->con('retornos')->funciones());
        $this->assertSame(['cargue', 'mover'], $this->con('montacarga')->funciones());
        $this->assertSame(['cargue', 'mover'], $this->con('patinador')->funciones());
        $this->assertSame([], $this->con('armador')->funciones());
        $this->assertFalse($this->con('contador')->hace('mover'), 'el contador reporta, no lleva');
        $this->assertFalse($this->con('patinador')->hace('conteo'));
        $this->assertSame([], $this->con('')->funciones(), 'sin cargo = armador');
    }
}

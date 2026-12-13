<?php

namespace App\Modulos\{Modulo}\Pruebas;

use Tests\TestCase;

class EjemploTest extends TestCase
{
    public function test_la_ruta_existe(): void
    {
        $this->assertTrue(app('router')->has('{modulo}.inicio.ver'));
    }
}

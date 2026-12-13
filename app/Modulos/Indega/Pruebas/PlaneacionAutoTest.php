<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Planeacion\AsignacionArmadores as A;
use PHPUnit\Framework\TestCase;

/** Planeación que se ajusta sola: medición de zonas y armadores, asignación, ruta y comparación (reglas puras). */
class PlaneacionAutoTest extends TestCase
{
    private function fila(int $pers, string $fam, float $und, float $min, ?float $esp, string $dia = '2026-12-10', int $hora = 8): array
    {
        return ['pers' => $pers, 'nombre' => 'Armador '.$pers, 'fam' => $fam, 'famId' => crc32($fam) % 100, 'und' => $und, 'minReal' => $min, 'minEsp' => $esp, 'dia' => $dia, 'hora' => $hora];
    }

    public function test_factor_se_acerca_a_1_con_pocas_muestras(): void
    {
        $this->assertNull(A::factor(0, 10, 3));
        $this->assertNull(A::factor(10, 10, 0));
        $this->assertEqualsWithDelta(1.167, A::factor(20, 10, 1), 0.001);     // un marbete al doble: apenas sube
        $this->assertEqualsWithDelta(1.952, A::factor(200, 100, 100), 0.001); // muchos marbetes al doble: casi 2
        $this->assertEqualsWithDelta(2.905, A::factor(100, 1, 100), 0.001);   // tope 3
        $this->assertSame(25.0, A::cambio(125, 100));
        $this->assertSame(-50.0, A::cambio(50, 100));
        $this->assertNull(A::cambio(5, 0));
        $this->assertNull(A::cambio(null, 3));
    }

    public function test_resumir_zonas_y_armadores(): void
    {
        $f = [
            $this->fila(1, 'PET', 100, 30, 30, '2026-12-10', 7),
            $this->fila(1, 'PET', 100, 30, 30, '2026-12-11', 8),
            $this->fila(2, 'PET', 100, 60, 30, '2026-12-10', 8),
            $this->fila(2, 'AGUA', 60, 60, 60, '2026-12-11', 9),
            $this->fila(3, 'AGUA', 5, 0.5, 1),           // menos de 1 minuto: no cuenta
            $this->fila(3, 'AGUA', 0, 20, 10),           // sin unidades: no cuenta
        ];
        $r = A::resumir($f, 7);
        $this->assertSame(2, $r['dias']);
        $this->assertSame(4, $r['total']['marbetes']);
        $this->assertSame(2, $r['total']['armadores']);
        $this->assertSame(3.0, $r['total']['horas']);
        $this->assertSame(1.5, $r['total']['horasDia']);
        $this->assertSame(83, $r['total']['rendimiento']);  // 150 esperados ÷ 180 reales

        $pet = array_column($r['familias'], null, 'code')['PET'];
        $this->assertSame('PET', $r['familias'][0]['code']);       // la zona que más horas pide va primero
        $this->assertSame(2.0, $pet['horas']);
        $this->assertSame(1.0, $pet['horasDia']);
        $this->assertSame(0.1, $pet['personasDia']);
        $this->assertSame(150.0, $pet['undHora']);
        $this->assertSame(8, $pet['picoHora']);                    // a las 8 se juntan dos marbetes
        $this->assertSame(0.75, $pet['picoPersonas']);
        $this->assertSame(2, $pet['armadores']);

        $arm = array_column($r['armadores'], null, 'id');
        $this->assertSame(1, $r['armadores'][0]['id']);            // el más rápido primero
        $this->assertSame(100, $arm[1]['rendimiento']);
        $this->assertSame(50, $arm[2]['porFamilia']['PET']['rendimiento']);
        $this->assertSame(133, $arm[1]['vsZona']);                 // 200 und/h frente a 150 de la zona
        $this->assertSame('AGUA', $arm[2]['mejorFamilia']);        // en AGUA va al estándar, en PET a la mitad
    }

    public function test_sin_ritmo_configurado_compara_contra_la_zona(): void
    {
        $f = [];
        for ($i = 0; $i < 10; $i++) {
            $f[] = $this->fila(1, 'PET', 120, 30, null);  // 240 und/h
            $f[] = $this->fila(2, 'PET', 60, 30, null);   // 120 und/h
        }
        $r = A::resumir($f, 7);
        $arm = array_column($r['armadores'], null, 'id');
        $this->assertNull($arm[1]['rendimiento']);
        $this->assertSame(133, $arm[1]['vsZona']);
        $this->assertSame(67, $arm[2]['vsZona']);
        $this->assertGreaterThan(1.2, $arm[1]['factor']);
        $this->assertLessThan(0.8, $arm[2]['factor']);
    }

    public function test_asignar_cubre_todas_las_zonas_y_pone_a_cada_uno_donde_rinde(): void
    {
        $arm = [
            ['id' => 1, 'nombre' => 'A', 'actual' => 'PET', 'factor' => 1.0, 'factores' => ['PET' => 1.0, 'AGUA' => 1.6]],
            ['id' => 2, 'nombre' => 'B', 'actual' => 'PET', 'factor' => 1.0, 'factores' => ['PET' => 1.4]],
            ['id' => 3, 'nombre' => 'C', 'actual' => null, 'factor' => null, 'factores' => []],
        ];
        $r = A::asignar(['PET' => 6, 'AGUA' => 4, 'VACIA' => 0], $arm);
        $x = array_column($r['asignaciones'], null, 'id');
        $this->assertSame('AGUA', $x[1]['sugerida']);   // rinde 160 % en AGUA
        $this->assertTrue($x[1]['cambia']);
        $this->assertSame('PET', $x[2]['sugerida']);
        $this->assertFalse($x[2]['cambia']);
        $this->assertSame('PET', $x[3]['sugerida']);    // sin historial: ritmo estándar, a la zona más cargada
        $this->assertStringContainsString('sin historial', $x[3]['motivo']);
        $this->assertSame(2, $r['movimientos']);
        $zonas = array_column($r['zonas'], null, 'code');
        $this->assertArrayNotHasKey('VACIA', $zonas);
        $this->assertSame(2.5, $zonas['PET']['horasParaTerminar']);   // 6 h ÷ (1,4 + 1)
        $this->assertSame(2.5, $zonas['AGUA']['horasParaTerminar']);  // 4 h ÷ 1,6
        $this->assertSame(2.5, $r['horasParaTerminar']);
    }

    public function test_asignar_no_mueve_por_una_diferencia_minima_y_avisa_al_ocupado(): void
    {
        $arm = [['id' => 1, 'nombre' => 'A', 'actual' => 'PET', 'factor' => 1.0, 'factores' => ['PET' => 1.0, 'AGUA' => 1.0]]];
        $x = A::asignar(['PET' => 5, 'AGUA' => 5.3], $arm)['asignaciones'][0];
        $this->assertSame('PET', $x['sugerida']);       // AGUA pide 6 % más: no vale la pena moverlo

        $arm = [['id' => 1, 'nombre' => 'A', 'actual' => 'PET', 'factor' => 1.0, 'factores' => [], 'ocupado' => true]];
        $x = A::asignar(['AGUA' => 3], $arm)['asignaciones'][0];
        $this->assertSame('AGUA', $x['sugerida']);
        $this->assertStringContainsString('al terminar', $x['motivo']);

        $x = A::asignar([], $arm)['asignaciones'][0];
        $this->assertSame('PET', $x['sugerida']);
        $this->assertFalse($x['cambia']);
        $this->assertSame('no hay carga pendiente', $x['motivo']);
    }

    public function test_ruta_reparte_la_cola_al_que_se_libera_primero(): void
    {
        $cola = [];
        foreach ([1, 2, 3, 4] as $i) {
            $cola[] = ['id' => $i, 'codigo' => 'M'.$i, 'fam' => 'PET', 'minEsp' => 20];
        }
        $cola[] = ['id' => 9, 'codigo' => 'M9', 'fam' => 'AGUA', 'minEsp' => 10];
        $r = A::ruta($cola, [['id' => 10, 'fam' => 'PET', 'factor' => 2.0, 'libreEnMin' => 0], ['id' => 11, 'fam' => 'PET', 'factor' => 1.0, 'libreEnMin' => 5]]);
        $p = array_column($r['porArmador'], null, 'id');
        $this->assertSame(['M1', 'M3', 'M4'], array_column($p[10]['marbetes'], 'codigo'));  // el rápido arma 3 de 4
        $this->assertSame(['M2'], array_column($p[11]['marbetes'], 'codigo'));
        $this->assertSame(5.0, $p[11]['marbetes'][0]['inicioMin']);   // empieza cuando termina lo que tiene en curso
        $this->assertSame(30.0, $p[10]['finMin']);
        $this->assertSame(['AGUA' => 1], $r['sinArmador']);
    }

    public function test_comparar_dos_periodos(): void
    {
        $a = A::resumir([$this->fila(1, 'PET', 200, 60, 60), $this->fila(2, 'AGUA', 50, 60, 60)], 7);
        $b = A::resumir([$this->fila(1, 'PET', 100, 60, 60)], 7);
        $c = A::comparar($a, $b);
        $this->assertSame(100.0, $c['total']['undHora']['b']);
        $this->assertSame(25.0, $c['total']['undHora']['cambio']);   // 125 frente a 100
        $fam = array_column($c['familias'], null, 'code');
        $this->assertSame(100.0, $fam['PET']['undHora']['cambio']);
        $this->assertNull($fam['AGUA']['undHora']['cambio']);         // en B no hubo AGUA
        $this->assertSame('Armador 2', array_column($c['armadores'], null, 'id')[2]['nombre']);
    }
}

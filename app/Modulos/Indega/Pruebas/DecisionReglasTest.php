<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Analisis\ReglasDecision as R;
use PHPUnit\Framework\TestCase;

/** Tablero de decisiones: semáforo, metas de la bodega, puntaje SCOR y decisiones sugeridas (reglas puras). */
class DecisionReglasTest extends TestCase
{
    public function test_semaforo_mayor_menor_y_rango(): void
    {
        $c = R::catalogo();
        $this->assertSame('verde', R::semaforo($c['exactitudPicking'], 99.7));
        $this->assertSame('amarillo', R::semaforo($c['exactitudPicking'], 98.5));
        $this->assertSame('rojo', R::semaforo($c['exactitudPicking'], 96));
        $this->assertSame('verde', R::semaforo($c['dockToStock'], 1.5));
        $this->assertSame('amarillo', R::semaforo($c['dockToStock'], 3));
        $this->assertSame('rojo', R::semaforo($c['dockToStock'], 5));
        $this->assertSame('verde', R::semaforo($c['ocupacion'], 80));
        $this->assertSame('amarillo', R::semaforo($c['ocupacion'], 90));
        $this->assertSame('rojo', R::semaforo($c['ocupacion'], 97));
        $this->assertSame('rojo', R::semaforo($c['ocupacion'], 30));
        $this->assertSame('sin_dato', R::semaforo($c['exactitudPicking'], null));
        $this->assertSame('sin_meta', R::semaforo($c['costoPorUnidad'], 85));
    }

    public function test_metas_de_la_bodega_y_meta_de_unidades_por_hora(): void
    {
        $c = R::catalogo(['dockToStock' => ['verde' => 4, 'amarillo' => 8], 'exactitudPicking' => ['verde' => 98, 'amarillo' => 99]], 120);
        $this->assertSame(4, $c['dockToStock']['verde']);
        $this->assertSame('Meta de la bodega', $c['dockToStock']['fuente']);
        // Amarillo más exigente que verde: se ignora y queda la de mercado
        $this->assertSame(99.5, $c['exactitudPicking']['verde']);
        $this->assertEquals(120, $c['undHora']['verde']);
        $this->assertEquals(102, $c['undHora']['amarillo']);
        $this->assertNull(R::catalogo()['undHora']['verde']);
    }

    public function test_tendencia_segun_sentido(): void
    {
        $c = R::catalogo();
        $this->assertSame(['pct' => 50.0, 'mejora' => false], R::tendencia($c['dockToStock'], 3, 2));
        $this->assertSame(['pct' => -50.0, 'mejora' => true], R::tendencia($c['dockToStock'], 1, 2));
        $this->assertTrue(R::tendencia($c['exactitudPicking'], 99.8, 99)['mejora']);
        $this->assertNull(R::tendencia($c['exactitudPicking'], 99, null)['mejora']);
        $this->assertNull(R::tendencia($c['ocupacion'], 80, 70)['mejora']);
    }

    public function test_evaluar_puntajes_por_atributo_e_indice(): void
    {
        $ev = R::evaluar(R::catalogo(), ['exactitudPicking' => 99.8, 'errorDespacho' => 0.3, 'dockToStock' => 5]);
        $ejes = array_column($ev['ejes'], null, 'id');
        $this->assertSame(80, $ejes['confiabilidad']['puntaje']);   // (100 + 60) / 2
        $this->assertSame(1, $ejes['confiabilidad']['verde']);
        $this->assertSame(1, $ejes['confiabilidad']['amarillo']);
        $this->assertSame(20, $ejes['respuesta']['puntaje']);
        $this->assertNull($ejes['costo']['puntaje']);
        $this->assertSame(50, $ev['indice']);                        // (80 + 20) / 2, sin los atributos sin dato
        $this->assertCount(count(R::CATALOGO), $ev['kpis']);
    }

    public function test_decisiones_por_nivel_y_orden(): void
    {
        $ev = R::evaluar(R::catalogo(),
            ['exactitudPicking' => 99.8, 'errorDespacho' => 0.3, 'dockToStock' => 5, 'tiempoPatio' => 20, 'costoPorUnidad' => 130],
            ['exactitudPicking' => 99.9, 'tiempoPatio' => 10, 'costoPorUnidad' => 100]);
        $d = $ev['decisiones'];
        $this->assertSame(['dockToStock', 'errorDespacho', 'tiempoPatio', 'costoPorUnidad'], array_column($d, 'kpi'));
        $this->assertSame(['turno', 'dia', 'semana', 'semana'], array_column($d, 'nivel'));
        $this->assertSame('riesgo', $d[0]['tono']);
        $this->assertSame(R::CATALOGO['dockToStock'][8], $d[0]['accion']);
        $this->assertSame(R::CATALOGO['errorDespacho'][9], $d[1]['accion']);
        $this->assertStringContainsString('meta ≤ 2 h', $d[0]['titulo']);
        $this->assertStringContainsString('100 %', $d[2]['porque']);
        // exactitudPicking bajó poco (<15 %) y sigue en verde: no se decide nada
        $this->assertNotContains('exactitudPicking', array_column($d, 'kpi'));
    }

    public function test_catalogo_dice_la_meta_de_mercado_y_si_esta_ajustada(): void
    {
        $c = R::catalogo(['dockToStock' => ['verde' => 4, 'amarillo' => 8]]);
        $this->assertTrue($c['dockToStock']['ajustada']);
        $this->assertSame(['verde' => 2, 'amarillo' => 3.5, 'fuente' => R::CATALOGO['dockToStock'][6]], $c['dockToStock']['mercado']);
        $this->assertFalse($c['exactitudPicking']['ajustada']);
    }

    public function test_limpiar_metas(): void
    {
        $m = R::limpiarMetas([
            'dockToStock' => ['verde' => '2,5', 'amarillo' => '5'],
            'ocupacion' => ['verde' => ['65', '85'], 'amarillo' => ['50', '90']],
            'exactitudPicking' => ['verde' => '', 'amarillo' => ''],          // vacía: vuelve la de mercado
            'porVencer' => ['verde' => ['', ''], 'amarillo' => null],
        ]);
        $this->assertSame(['dockToStock' => ['verde' => 2.5, 'amarillo' => 5], 'ocupacion' => ['verde' => [65, 85], 'amarillo' => [50, 90]]], $m);

        foreach ([
            [['inventado' => ['verde' => 1, 'amarillo' => 2]], 'no existe'],
            [['exactitudPicking' => ['verde' => 98, 'amarillo' => 99]], 'menor o igual'],
            [['dockToStock' => ['verde' => 4, 'amarillo' => 2]], 'mayor o igual'],
            [['ocupacion' => ['verde' => [60, 90], 'amarillo' => [70, 85]]], 'rango'],
            [['dockToStock' => ['verde' => 'dos', 'amarillo' => 4]], 'números'],
            [['dockToStock' => ['verde' => 2, 'amarillo' => '']], 'números'],
        ] as [$entrada, $msg]) {
            try {
                R::limpiarMetas($entrada);
                $this->fail('Debió rechazar '.json_encode($entrada));
            } catch (\DomainException $e) {
                $this->assertStringContainsString($msg, $e->getMessage());
            }
        }
    }

    public function test_formato_es_co(): void
    {
        $this->assertSame('99,5 %', R::fmt(99.5, '%'));
        $this->assertSame('1.250 und/h', R::fmt(1250, 'und/h'));
        $this->assertSame('$ 85', R::fmt(85, '$'));
        $this->assertSame('—', R::fmt(null, 'h'));
        $this->assertSame('70–85 %', R::textoMeta(R::catalogo()['ocupacion']));
        $this->assertSame('≥ 99,5 %', R::textoMeta(R::catalogo()['exactitudPicking']));
    }
}

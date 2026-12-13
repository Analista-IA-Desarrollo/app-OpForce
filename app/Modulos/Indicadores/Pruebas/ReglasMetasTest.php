<?php

namespace App\Modulos\Indicadores\Pruebas;

use App\Modulos\Indicadores\Backend\Servicios\Metas\CatalogoKpi;
use App\Modulos\Indicadores\Backend\Servicios\Metas\ReglasMetas as R;
use PHPUnit\Framework\TestCase;

/** Cuadro de mando: catálogo, semáforo, metas propias, puntaje por perspectiva y decisiones sugeridas (reglas puras). */
class ReglasMetasTest extends TestCase
{
    public function test_el_catalogo_esta_completo(): void
    {
        $c = R::catalogo();
        $this->assertGreaterThanOrEqual(40, count($c));
        foreach ($c as $id => $k) {
            foreach (['nombre', 'area', 'perspectiva', 'marco', 'unidad', 'sentido', 'referencia', 'formula', 'fuente', 'responsable', 'frecuencia'] as $campo) {
                $this->assertArrayHasKey($campo, $k, "$id sin $campo");
            }
            foreach (['nombre', 'area', 'marco', 'referencia', 'formula', 'fuente', 'responsable'] as $campo) {
                $this->assertNotSame('', (string) $k[$campo], "$id sin $campo");
            }
            $this->assertArrayHasKey($k['perspectiva'], CatalogoKpi::PERSPECTIVAS, $id);
            $this->assertArrayHasKey($k['frecuencia'], CatalogoKpi::FRECUENCIAS, $id);
            if ($k['sentido'] !== 'tendencia') {
                $this->assertTrue(R::metaValida($k['sentido'], $k['verde'], $k['amarillo']), "$id: la alerta es más exigente que la meta");
                $this->assertNotSame('', $k['accionRojo'], "$id sin acción en rojo");
            }
        }
        // Los de bodega salen del catálogo de Indega.
        $this->assertSame(99.5, (float) $c['wms_exactitudInventario']['verde']);
        $this->assertSame('rango', $c['wms_ocupacion']['sentido']);
        $this->assertSame('tendencia', $c['wms_costoPorUnidad']['sentido']);
    }

    public function test_semaforo_mayor_menor_rango_y_sin_meta(): void
    {
        $c = R::catalogo();
        $this->assertSame('verde', R::semaforo($c['mesa_sla'], 92));
        $this->assertSame('amarillo', R::semaforo($c['mesa_sla'], 85));
        $this->assertSame('rojo', R::semaforo($c['mesa_sla'], 70));
        $this->assertSame('verde', R::semaforo($c['cmp_gestion'], 1.5));
        $this->assertSame('amarillo', R::semaforo($c['cmp_gestion'], 3));
        $this->assertSame('rojo', R::semaforo($c['cmp_gestion'], 3.1));
        $this->assertSame('verde', R::semaforo($c['wms_ocupacion'], 80));
        $this->assertSame('amarillo', R::semaforo($c['wms_ocupacion'], 60));
        $this->assertSame('rojo', R::semaforo($c['wms_ocupacion'], 97));
        $this->assertSame('verde', R::semaforo($c['mesa_vencidos'], 0));
        $this->assertSame('sin_dato', R::semaforo($c['mesa_sla'], null));
        $this->assertSame('sin_meta', R::semaforo($c['mesa_costo'], 85000));
    }

    public function test_metas_propias_y_dinamicas(): void
    {
        $c = R::catalogo(['mesa_sla' => ['verde' => 95, 'amarillo' => 90], 'cmp_gestion' => ['verde' => 2, 'amarillo' => 1]],
            ['log_tiempo' => ['verde' => 60, 'amarillo' => 75]]);
        $this->assertTrue($c['mesa_sla']['ajustada']);
        $this->assertSame('amarillo', R::semaforo($c['mesa_sla'], 92));
        $this->assertSame(90, $c['mesa_sla']['mercado']['verde']); // la de referencia sigue visible
        $this->assertFalse($c['cmp_gestion']['ajustada']);         // alerta más exigente: se ignora
        $this->assertSame(60, $c['log_tiempo']['verde']);

        $limpias = R::limpiarMetas(['mesa_sla' => ['verde' => '95,5', 'amarillo' => '90'], 'cmp_gestion' => ['verde' => '', 'amarillo' => ''],
            'wms_ocupacion' => ['verde' => ['65', '85'], 'amarillo' => ['50', '90']]]);
        $this->assertSame(['verde' => 95.5, 'amarillo' => 90.0], $limpias['mesa_sla']);
        $this->assertArrayNotHasKey('cmp_gestion', $limpias);
        $this->assertSame([65.0, 85.0], $limpias['wms_ocupacion']['verde']);
    }

    public function test_metas_invalidas_lanzan_error_con_el_nombre(): void
    {
        foreach ([['mesa_sla' => ['verde' => 90, 'amarillo' => 95]], ['mesa_sla' => ['verde' => 'abc', 'amarillo' => 80]],
            ['mesa_costo' => ['verde' => 1, 'amarillo' => 2]], ['inventado' => ['verde' => 1, 'amarillo' => 1]]] as $mala) {
            try {
                R::limpiarMetas($mala);
                $this->fail('Debió rechazar '.json_encode($mala));
            } catch (\DomainException $e) {
                $this->assertNotSame('', $e->getMessage());
            }
        }
    }

    public function test_evaluar_puntajes_indice_y_decisiones(): void
    {
        $c = array_intersect_key(R::catalogo(), array_flip(['mesa_sla', 'mesa_horas', 'cmp_eficiencia', 'mtto_preventivo', 'fac_aceptacion', 'mesa_costo']));
        $ev = R::evaluar($c,
            ['mesa_sla' => 95, 'mesa_horas' => 30, 'cmp_eficiencia' => 75, 'fac_aceptacion' => 95, 'mesa_costo' => 50000],
            ['mesa_sla' => 80, 'mesa_horas' => 10, 'fac_aceptacion' => 99, 'mesa_costo' => 40000]);
        $p = array_column($ev['perspectivas'], null, 'id');
        $this->assertSame(100, $p['cliente']['puntaje']);                 // SLA en meta
        $this->assertSame(20, $p['procesos']['puntaje']);                 // horas fuera de meta
        $this->assertSame(80, $p['financiera']['puntaje']);               // (60 + 100) / 2; costo sin meta no cuenta
        $this->assertNull($p['aprendizaje']['puntaje']);                  // preventivo sin dato
        $this->assertSame(67, $ev['indice']);                             // (100 + 20 + 80) / 3
        $this->assertSame(1, $ev['areas']['mesa']['rojo']);

        $niveles = array_column($ev['decisiones'], 'nivel', 'kpi');
        $this->assertSame('dia', $niveles['mesa_horas']);
        $this->assertSame('semana', $niveles['cmp_eficiencia']);
        $this->assertSame('mes', $niveles['mesa_costo']);                 // sin meta y subió 25 %
        $this->assertArrayNotHasKey('fac_aceptacion', $niveles);          // bajó 4 %: no llega al umbral
        $this->assertSame('mesa_horas', $ev['decisiones'][0]['kpi']);     // lo más urgente primero

        $k = array_column($ev['kpis'], null, 'id');
        $this->assertTrue($k['mesa_sla']['mejora']);
        $this->assertFalse($k['mesa_horas']['mejora']);
        $this->assertSame(200.0, $k['mesa_horas']['pct']);
    }

    public function test_foto_no_compara_con_el_periodo_anterior(): void
    {
        $c = array_intersect_key(R::catalogo(), array_flip(['mesa_vencidos']));
        $ev = R::evaluar($c, ['mesa_vencidos' => 5], ['mesa_vencidos' => 1]);
        $this->assertNull($ev['kpis'][0]['anterior']);
        $this->assertSame('rojo', $ev['kpis'][0]['semaforo']);
    }

    public function test_textos(): void
    {
        $c = R::catalogo();
        $this->assertSame('≥ 90 %', R::textoMeta($c['mesa_sla']));
        $this->assertSame('≤ 16 h', R::textoAlerta($c['mesa_horas']));
        $this->assertSame('70–85 %', R::textoMeta($c['wms_ocupacion']));
        $this->assertSame('≥ 4,5 / 5', R::textoMeta($c['mesa_satisf']));
        $this->assertNull(R::textoMeta($c['mesa_costo']));
        $this->assertSame('$1.250.000', R::fmt(1250000, '$'));
        $this->assertSame(2.5, R::numero('2,5'));
        $this->assertSame(1234.5, R::numero('1.234,5'));
        $this->assertNull(R::numero('abc'));
    }
}

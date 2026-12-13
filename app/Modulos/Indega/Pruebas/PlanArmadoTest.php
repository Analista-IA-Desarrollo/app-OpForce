<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Plan\FormatosServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\MaestroServicio;
use App\Modulos\Indega\Backend\Servicios\Plan\PlanArmadoServicio;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Las mismas pruebas de la app original (tests/plan-armado.test.mjs y maestro-productos.test.mjs)
 * sobre el plan por capas en PHP. Además se verificó contra el original con 400 marbetes al azar:
 * el plan sale idéntico.
 */
class PlanArmadoTest extends TestCase
{
    protected static function p(string $codigo, string $desc, int $cantidad, array $extra = []): array
    {
        return ['codigo' => $codigo, 'descripcion' => $desc, 'cantidad' => $cantidad] + $extra;
    }

    protected const HOJA = [
        [null],
        ['Material', 'Descripcion', '       Cantidad', 'Medida', 'Unidades', 'Tendido', 'Altura', 'Estiba', 'Tamaño', 'Tipo', 'Envase', 'Segmento'],
        [56706, 'QUATRO CHOICE 400ML NR (12)', 9012, 'CJ', 12, 30, 8, 240, '400 ML', 'PERSONAL', 'PET', 'GASEOSAS'],
        [56705, 'QUATRO CHOICE 350ML VIR(30)', 1970, 'CJ', 30, 9, 5, 45, '350ML', 'PERSONAL', 'VIDRIO RETORNABLE', 'GASEOSAS'],
        [56711, 'QUATRO CHOICE 3LTS PET (6)', 727, 'CJ', 6, 15, 4, 60, '3LT', 'FAMILIAR', 'PET', 'GASEOSAS'],
        [56845, 'PEDIGREE ADULTO RES 100G KIT24(1)', 3360, 'CJ', 1, null, null, null, '100G', 'PERSONAL', 'DESECHABLE', 'MULTICATEGORIAS'],
        [56845, 'PEDIGREE ADULTO RES 100G KIT24(1)', 3360, 'CJ', 1, null, null, null, '100G', 'PERSONAL', 'DESECHABLE', 'MULTICATEGORIAS'],
    ];

    public function test_lee_tamano_y_unidades_de_la_descripcion(): void
    {
        $this->assertEquals(400, FormatosServicio::mlPorUnidad('COCA-COLA 400ML PET (12)'));
        $this->assertEquals(1500, FormatosServicio::mlPorUnidad('CCSO 1.5L NR PET (12)'));
        $this->assertEquals(5 * 3785, FormatosServicio::mlPorUnidad('AGUA BRISA BOTELLON 5 GL TAPA VALVULA'));
        $this->assertSame(12, FormatosServicio::unidadesPorCaja('SCHWEPPS SODA 400ML PET X12'));
        $this->assertSame(24, FormatosServicio::unidadesPorCaja('BRISA PET 280 ml (24)SIN PRECIO'));
        $this->assertGreaterThan(FormatosServicio::pesoSugerido(FormatosServicio::formatoDe('COCA-COLA 400ML PET (12)')), FormatosServicio::pesoSugerido(FormatosServicio::formatoDe('COCA-COLA 350ML VIR(30)')));
        $this->assertLessThanOrEqual(3, abs(FormatosServicio::cajasPorCamaEstimadas(FormatosServicio::formatoDe('COCA-COLA 400ML PET (12)')) - 30));
    }

    public function test_camas_completas_abajo_y_sobras_en_capas_mixtas(): void
    {
        $prods = [
            self::p('160318', 'COCA-COLA 400ML PET  (12)', 51, ['camas' => 1, 'sobra' => 21, 'grupo' => 0]),
            self::p('56706', 'QUATRO CHOICE 400ML NR (12)', 23, ['grupo' => 0]),
            self::p('120117', 'FRESH CITRUS 400ML PET (12)NVO', 19, ['grupo' => 0]),
            self::p('160029', 'COCA-COLA 330ML LATA (12)', 1, ['grupo' => 8]),
        ];
        $plan = PlanArmadoServicio::calcular($prods);
        $this->assertSame('completa', $plan['capas'][0]['tipo']);
        $this->assertSame([['160318', 30]], array_map(fn ($i) => [$i['codigo'], $i['cajas']], $plan['capas'][0]['items']));
        $this->assertSame('marbete', $plan['porCama']['160318']['fuente']);
        foreach ($prods as $i => $p) {
            $this->assertSame($p['cantidad'], array_sum(array_column($plan['reparto'][$i], 'cajas')), $p['codigo']);
        }
        $this->assertNotEmpty(array_filter($plan['reparto'], fn ($r) => count($r) > 1));
        $this->assertSame(end($plan['capas'])['n'], end($plan['reparto'][3])['capa']);
    }

    public function test_lo_pesado_abajo(): void
    {
        $plan = PlanArmadoServicio::calcular([
            self::p('160029', 'COCA-COLA 330ML LATA (12)', 6), self::p('160048', 'AGUA BRISA BOTELLON 5 GL TAPA VALVULA', 6),
            self::p('56497', 'SCHWEPPES GINGER 10OZ VNR (12)', 3), self::p('160053', 'COCA-COLA 350ML VIR(30)', 4),
        ]);
        $primera = fn ($i) => $plan['reparto'][$i][0]['capa'];
        $this->assertTrue($primera(1) <= $primera(3) && $primera(3) <= $primera(0));
        $this->assertSame('160048', $plan['capas'][0]['items'][0]['codigo']);
    }

    public function test_usa_lo_aprendido(): void
    {
        $ap = PlanArmadoServicio::aprenderCajasPorCama([
            ['codigo' => '135664', 'cantidad' => 38, 'camas' => 2, 'sobra' => 12],
            ['codigo' => '135664', 'cantidad' => 26, 'camas' => 2, 'sobra' => 0],
            ['codigo' => '160047', 'cantidad' => 20, 'camas' => 1, 'sobra' => 8],
        ]);
        $this->assertSame(['135664' => 13, '160047' => 12], $ap);
        $plan = PlanArmadoServicio::calcular([self::p('135664', 'CCSO 1.5L NR PET (12)', 30)], ['aprendidoSku' => $ap]);
        $this->assertSame('aprendido', $plan['porCama']['135664']['fuente']);
        $this->assertSame(['completa', 'completa', 'mixta'], array_column($plan['capas'], 'tipo'));
    }

    public function test_formatos(): void
    {
        $this->assertSame(FormatosServicio::formatoDe('COCA-COLA 400ML PET  (12)')['clave'], FormatosServicio::formatoDe('QUATRO CHOICE 400ML NR (12)')['clave']);
        $this->assertSame('PET-400-12', FormatosServicio::formatoDe('PREMIOROJOFNT400MLPET(12)')['clave']);
        $this->assertSame('CANASTA', FormatosServicio::formatoDe('COCA-COLA 350ML VIR(30)')['envase']);
        $this->assertSame('VIDRIO', FormatosServicio::formatoDe('SCHWEPPES GINGER 10OZ VNR (12)')['envase']);
        $this->assertSame('LATA', FormatosServicio::formatoDe('COCA-COLA 330ML LATA (12)')['envase']);
        $this->assertSame('BOTELLON', FormatosServicio::formatoDe('AGUA BRISA BOTELLON 5 GL TAPA VALVULA')['envase']);
        $this->assertSame('PET-400-6', FormatosServicio::formatoDe('FUZE NEGRO DURAZNO PET 400 (6)')['clave']);
    }

    public function test_capas_parejas_y_carton(): void
    {
        $plan = PlanArmadoServicio::calcular([self::p('160048', 'AGUA BRISA BOTELLON 5 GL TAPA VALVULA', 4), self::p('160029', 'COCA-COLA 330ML LATA (12)', 6)]);
        foreach ($plan['capas'] as $c) {
            $this->assertTrue($c['desnivel'] <= 8 || $c['n'] === count($plan['capas']));
        }
        $p2 = PlanArmadoServicio::calcular([self::p('1', 'COCA-COLA 400ML PET (12)', 20), self::p('2', 'COCA COLA 250 ml (12)', 8)], ['formatos' => ['PET-250-12' => ['alto' => 16]]]);
        $mixta = current(array_filter($p2['capas'], fn ($c) => count($c['items']) > 1));
        $this->assertTrue($mixta && $mixta['desnivel'] > 3);
    }

    public function test_sobras_no_se_apilan_a_medias(): void
    {
        $plan = PlanArmadoServicio::calcular([
            self::p('1', 'COCA-COLA 400ML PET (12)', 40), self::p('2', 'QUATRO CHOICE 400ML NR (12)', 17),
            self::p('3', 'FRESH CITRUS 400ML PET (12)NVO', 11), self::p('4', 'SPRITE 400ML PET (12)', 9),
        ]);
        $medias = array_values(array_filter($plan['capas'], fn ($c) => $c['llenado'] < 0.9));
        $this->assertLessThanOrEqual(1, count($medias));
        if ($medias) {
            $this->assertSame(count($plan['capas']), $medias[0]['n']);
        }
    }

    public function test_carton_y_medidas_reales(): void
    {
        $plan = PlanArmadoServicio::calcular([self::p('1', 'COCA-COLA 400ML PET (12)', 75), self::p('2', 'COCA COLA 250 ml (12)', 8)]);
        $this->assertGreaterThanOrEqual(3, count($plan['capas']));
        foreach ($plan['capas'] as $i => $c) {
            $this->assertSame($i < count($plan['capas']) - 1, $c['carton']);
        }
        $plan = PlanArmadoServicio::calcular([self::p('9', 'PRODUCTO NUEVO 700ML PET (12)', 40)], ['formatos' => ['PET-700-12' => ['largo' => 30, 'ancho' => 20, 'alto' => 25]], 'estiba' => ['largo' => 120, 'ancho' => 100]]);
        $this->assertSame('medidas', $plan['porCama']['9']['fuente']);
        $this->assertSame((int) floor((120 * 100 * 0.93) / 600), $plan['porCama']['9']['cajas']);
        $this->assertEquals(25, $plan['capas'][0]['alto']);
    }

    public function test_incompletas_arriba_y_aviso_de_altura(): void
    {
        $plan = PlanArmadoServicio::calcular([self::p('1', 'CCSO 1.5L NR PET (12)', 38, ['camas' => 2, 'sobra' => 12]), self::p('2', 'COCA-COLA 330ML LATA (12)', 3)], ['estiba' => ['altoMax' => 80]]);
        $llenas = array_map(fn ($c) => $c['llenado'] >= 0.85, $plan['capas']);
        $i = array_search(false, $llenas, true);
        $this->assertTrue($i === false || ! in_array(true, array_slice($llenas, $i), true));
        $this->assertNotEmpty(preg_grep('/pasa el máximo de 80/u', $plan['avisos']));
    }

    public function test_maestro_de_productos(): void
    {
        ['maestro' => $m, 'avisos' => $avisos] = MaestroServicio::parsear(self::HOJA);
        $this->assertSame(4, $m['total']);
        $this->assertSame(3, $m['conTendido']);
        $this->assertSame([30, 8, 240], [$m['items']['56706']['t'], $m['items']['56706']['a'], $m['items']['56706']['e']]);
        $this->assertSame('VIDRIO RETORNABLE', $m['items']['56705']['env']);
        $this->assertArrayNotHasKey('t', $m['items']['56845']);
        $this->assertNotEmpty(preg_grep('/repetidos/u', $avisos));
        $this->assertSame('56845', MaestroServicio::normSku('056845'));
        $this->assertNotNull(MaestroServicio::item($m, '056706'));

        $plan = PlanArmadoServicio::calcular([self::p('56706', 'QUATRO CHOICE 400ML NR (12)', 65)], ['maestro' => $m]);
        $this->assertSame(['cajas' => 30, 'fuente' => 'maestro'], $plan['porCama']['56706']);
        $this->assertCount(2, array_filter($plan['capas'], fn ($c) => $c['tipo'] === 'completa'));
        $mbt = PlanArmadoServicio::calcular([self::p('56706', 'QUATRO CHOICE 400ML NR (12)', 51, ['camas' => 1, 'sobra' => 21])], ['maestro' => $m]);
        $this->assertSame('marbete', $mbt['porCama']['56706']['fuente']);

        $plan = PlanArmadoServicio::calcular([self::p('56711', 'QUATRO CHOICE 3LTS PET (6)', 15), self::p('56706', 'QUATRO CHOICE 400ML NR (12)', 150)], ['maestro' => $m]);
        $this->assertCount(6, $plan['capas']);
        $this->assertNotEmpty(preg_grep('/aguanta máximo 4 camas/u', $plan['avisos']));

        $this->expectException(RuntimeException::class);
        MaestroServicio::parsear([['Pos.', 'Ce.', 'Material']]);
    }

    public function test_medidas_estimadas_con_el_maestro(): void
    {
        $this->assertLessThanOrEqual(1, abs(FormatosServicio::altoEstimado(FormatosServicio::formatoDe('COCA-COLA 400ML PET (12)'), 8) - 21));
        $this->assertLessThanOrEqual(1.5, abs(FormatosServicio::altoEstimado(FormatosServicio::formatoDe('QUATRO CHOICE 2.5L PET (8)'), 5) - 34.5));
        $this->assertEquals(16, FormatosServicio::altoEstimado(FormatosServicio::formatoDe('MONSTER 473ML LAT (24)'), 8));
        $h = FormatosServicio::huellaEstimada(FormatosServicio::formatoDe('COCA-COLA 350ML VIR(30)'), 9);
        $this->assertTrue($h && abs($h['largo'] - 39) <= 2 && abs($h['ancho'] - 32.5) <= 2);
        $h2 = FormatosServicio::huellaEstimada(FormatosServicio::formatoDe('COCA-COLA 400ML PET (12)'), 30);
        $this->assertLessThanOrEqual(120 * 100, $h2['largo'] * $h2['ancho'] * 30);
    }
}

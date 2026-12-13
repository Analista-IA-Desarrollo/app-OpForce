<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Despacho\MuelleT2Servicio;
use PHPUnit\Framework\TestCase;

/** Muelle por andén según el Cargue T2 (port de tests/muelle-t2.test.mjs de la app original). Lógica pura. */
class MuelleT2Test extends TestCase
{
    private function m(string $ruta, string $estado, string $camion = '22144'): Marbete
    {
        $m = new Marbete;
        $m->setRawAttributes(['MARB_RUTA' => $ruta, 'MARB_RUTANOMBRE' => null, 'MARB_CAMION' => $camion, 'MARB_ESTADO' => $estado, 'MARB_ARCHIVADO' => false, 'MARB_PLACA' => null]);

        return $m;
    }

    public function test_muelle_cola_despachadas_y_sin_t2(): void
    {
        $plan = ['andenes' => ['ANDEN 1', 'ANDEN 2'], 'rutas' => [
            ['codigo' => 'P33', 'anden' => 'ANDEN 1', 'orden' => 1, 'estado' => 'DESPACHADA'],
            ['codigo' => 'P34', 'anden' => 'ANDEN 1', 'orden' => 2, 'estado' => 'EN_PROCESO'],
            ['codigo' => 'P35', 'anden' => 'ANDEN 1', 'orden' => 3, 'estado' => 'PENDIENTE'],
            ['codigo' => 'A01', 'anden' => 'ANDEN 2', 'orden' => 1, 'estado' => 'PENDIENTE'],
        ]];
        $ms = collect([$this->m('KA2P34/1', 'completed'), $this->m('KA2P34/1', 'active'), $this->m('KA2P35/9', 'pending', '500'), $this->m('KA2Z99/1', 'pending', '777')]);
        $r = MuelleT2Servicio::calcular($plan, $ms, ['cam:500' => ['nivel' => 'critico', 'at' => 1, 'razon' => 'Cliente']]);
        $this->assertTrue($r['hayTablero']);
        $this->assertSame(1, $r['despachados']);
        $a1 = $r['andenes'][0];
        $this->assertSame(['P34', true, 2, 1, 1], [$a1['enMuelle']['codigo'], $a1['enMuelle']['cargando'], $a1['enMuelle']['total'], $a1['enMuelle']['listos'], $a1['enMuelle']['enCurso']]);
        $this->assertSame(['P35', 'critico'], [$a1['cola'][0]['codigo'], $a1['cola'][0]['prioridad']['nivel']]);
        $this->assertSame(['A01', 0], [$r['andenes'][1]['enMuelle']['codigo'], $r['andenes'][1]['enMuelle']['total']]);
        $this->assertSame('Camión 777', $r['sinT2'][0]['label']);
        $this->assertFalse(MuelleT2Servicio::calcular(null, $ms)['hayTablero']);
    }
}

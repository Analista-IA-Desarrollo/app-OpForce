<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Modelos\MarbeteProducto;
use App\Modulos\Indega\Backend\Servicios\Analisis\EstandarTiempoServicio as E;
use App\Modulos\Indega\Backend\Servicios\Analisis\Motor;
use Illuminate\Support\Carbon;
use PHPUnit\Framework\TestCase;

/**
 * Incidencias que no completan el producto y estándar de tiempo medido (port de
 * tests/incidencias.test.mjs y tests/estandar-tiempo.test.mjs de la app original). Lógica pura.
 */
class IncidenciasTest extends TestCase
{
    private function prod(array $a): MarbeteProducto
    {
        $p = new MarbeteProducto;
        $p->setRawAttributes(['MAPR_CANTIDAD' => 10] + $a);

        return $p;
    }

    public function test_reportado_es_incidencia_sin_completar_y_abierta(): void
    {
        $p = $this->prod(['MAPR_ESTADO' => 'incident', 'MAPR_INCIDENCIAAT' => '2026-12-07 10:00:00.000']);
        $this->assertTrue($p->tieneIncidencia());
        $this->assertFalse($p->listo());
        $this->assertFalse($p->cerrado());
        $this->assertSame(0, $p->cajasPuestas());
    }

    public function test_completar_un_reportado_lo_deja_listo_con_la_incidencia(): void
    {
        $p = $this->prod(['MAPR_ESTADO' => 'incident', 'MAPR_COMPLETADOAT' => '2026-12-07 10:05:00.000']);
        $this->assertTrue($p->listo());
        $this->assertTrue($p->tieneIncidencia());
        $this->assertSame(10, $p->cajasPuestas());
    }

    public function test_incidencia_respondida_deja_cerrar_aunque_no_este_completo(): void
    {
        $p = $this->prod(['MAPR_ESTADO' => 'incident', 'MAPR_INCIDENCIARESUELTAAT' => '2026-12-07 10:10:00.000']);
        $this->assertFalse($p->listo());
        $this->assertTrue($p->cerrado());
    }

    public function test_el_motor_no_cuenta_unidades_de_una_incidencia_sin_completar(): void
    {
        $this->assertSame(0, Motor::unidadesProducto(['status' => 'incident', 'cantidad' => 5]));
        $this->assertSame(5, Motor::unidadesProducto(['status' => 'incident', 'cantidad' => 5, 'completedAt' => 1]));
        $this->assertTrue(Motor::listo(['status' => 'completed']));
    }

    public function test_bitacora_recupera_incidencias_sin_contar_dos_veces(): void
    {
        $t = Carbon::create(2026, 12, 7, 10, 0, 0, 'America/Bogota')->getTimestampMs();
        $p = ['desde' => $t - 3600000, 'hasta' => $t + 3600000];
        $enMarbetes = [['codigo' => '111', 'zonaCode' => 'AGUAS', 'reportadoAt' => $t + 60000]];
        $bit = [
            ['type' => 'membrete_product_incident', 'message' => 'Incidencia en 111: Producto dañado', 'zoneCode' => 'AGUAS', 'armadorName' => 'Ana', 'createdAt' => $t],
            ['type' => 'membrete_product_incident', 'message' => 'Incidencia en 222: sin detalle', 'zoneCode' => 'AGUAS', 'armadorName' => 'Ana', 'createdAt' => $t + 1000],
            ['type' => 'membrete_product_incident_resolved', 'message' => 'Incidencia resuelta en 222 (AGUAS): repuesto', 'actorName' => 'Sup', 'createdAt' => $t + 600000],
        ];
        $r = Motor::incidenciasDeBitacora($bit, $enMarbetes, $p);
        $this->assertCount(1, $r);
        $this->assertSame(['222', '', 'bitacora', 'Sup', 10.0], [$r[0]['codigo'], $r[0]['nota'], $r[0]['origen'], $r[0]['resueltoPor'], round($r[0]['minutosResolucion'], 1)]);
    }

    public function test_ritmo_de_un_marbete_descuenta_pausas_y_descarta_los_cortos(): void
    {
        $this->assertSame(180.0, E::ritmoMarbete(30 * 60000, 10 * 60000, 60));
        $this->assertNull(E::ritmoMarbete(30000, 0, 60));
        $this->assertSame(7200.0, E::ritmoMarbete(30000, 0, 60, 0.25));
    }

    public function test_la_mediana_no_se_deja_arrastrar_por_un_marbete_de_prueba(): void
    {
        $m = fn ($und, $min) => ['zonaCode' => 'AGUAS', 'duracionMs' => (int) ($min * 60000), 'pausaMs' => 0, 'unidades' => $und];
        $r = E::medirRitmo([$m(100, 30), $m(110, 30), $m(90, 30), $m(100, 33), $m(44, 1.1)])['AGUAS'];
        $this->assertSame(4, $r['n']);
        $this->assertSame(1, $r['excluidos']);
        $this->assertTrue($r['mediana'] >= 190 && $r['mediana'] <= 205);
        $this->assertFalse($r['confiable']);
    }

    public function test_muestras_atipicos_redondeo_y_confiable_desde_10(): void
    {
        $r = E::medirMuestras([100, 102, 98, 101, 99, 100, 103, 97, 100, 101, 900]);
        $this->assertSame([10, 1, 100, true], [$r['n'], $r['excluidos'], $r['sugerido'], $r['confiable']]);
        $this->assertSame(235, E::redondearRitmo(237));
        $this->assertSame(12, E::redondearRitmo(12.4));
    }

    public function test_desajuste(): void
    {
        $d = E::desajuste(25, 300);
        $this->assertSame('bajo', $d['nivel']);
        $this->assertSame(12, (int) round(1 / $d['factor']));
        $this->assertSame('ok', E::desajuste(280, 300)['nivel']);
        $this->assertNull(E::desajuste(null, 300));
    }
}

<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Analisis\Motor;
use App\Modulos\Indega\Backend\Servicios\Analisis\Periodo;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Placa;
use App\Modulos\Indega\Backend\Servicios\Despacho\AuditoriaServicio;
use App\Modulos\Indega\Backend\Servicios\Facturacion\ServiciosBodegaServicio;
use App\Modulos\Indega\Backend\Servicios\Muelle\CitasServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\TiempoEsperadoServicio;
use App\Modulos\Indega\Backend\Servicios\Planeacion\CapacidadServicio;
use App\Modulos\Indega\Backend\Servicios\Retornos\EnvasesServicio;
use PHPUnit\Framework\TestCase;

/**
 * Reglas del día completo (tablero «Indega completo») que no tocan la base de datos: placas de portería,
 * franjas de citas, muestra de auditoría, planeación de capacidad, saldo de envases, prefactura por tarifa
 * vigente, tiempo esperado de los kits y errores de calidad en el score del armador.
 */
class DiaCompletoTest extends TestCase
{
    public function test_placas_de_porteria(): void
    {
        $this->assertSame('ABC123', Placa::normalizar(' abc-123 '));
        $this->assertSame('ABC123', Placa::normalizar('ABC 123'));
        $this->assertTrue(Placa::valida('ABC123'));
        $this->assertTrue(Placa::valida('ABC12D'));      // moto
        $this->assertTrue(Placa::valida('R12345'));      // remolque
        $this->assertFalse(Placa::valida('AB123'));
        $this->assertFalse(Placa::valida('ABC1234'));
        $this->assertFalse(Placa::valida(''));
    }

    public function test_franjas_de_citas_sin_choques(): void
    {
        $h = 3600;
        $this->assertTrue(CitasServicio::solapa(0, 1800, 1700, 3600));
        $this->assertFalse(CitasServicio::solapa(0, 1800, 1800, 3600));   // seguidas no chocan
        // Puerta ocupada de 0 a 30 min y de 60 a 90 min: desde el minuto 10, la primera libre de 30 min es la de 30.
        $ocupadas = [[0, 1800], [$h, $h + 1800]];
        $this->assertSame(1800, CitasServicio::primeraFranjaLibre($ocupadas, 600, 1800, 0));
        // Si la de 30 también está ocupada, salta a la de 90.
        $this->assertSame($h + 1800, CitasServicio::primeraFranjaLibre([[0, 1800], [1800, $h], [$h, $h + 1800]], 600, 1800, 0));
        // Respeta la hora de «carga lista»: no antes del minuto 100 → franja de 120 (alineada a 30 min).
        $this->assertSame(7200, CitasServicio::primeraFranjaLibre([], 6000, 1800, 0));
    }

    public function test_muestra_de_auditoria(): void
    {
        // 1 de cada 10: el 1.º, el 11.º, el 21.º…
        $elegidos = array_values(array_filter(range(1, 25), fn ($n) => AuditoriaServicio::enMuestra($n, 10)));
        $this->assertSame([1, 11, 21], $elegidos);
        // Riesgo (nuevo o con errores): 1 de cada 3.
        $this->assertSame([1, 4, 7, 10], array_values(array_filter(range(1, 10), fn ($n) => AuditoriaServicio::enMuestra($n, 3))));
        $this->assertTrue(AuditoriaServicio::enMuestra(5, 1));
    }

    public function test_planeacion_de_capacidad(): void
    {
        $this->assertSame(480, CapacidadServicio::minutosTurno('06:00', '14:00'));
        $this->assertSame(480, CapacidadServicio::minutosTurno('22:00', '06:00'));   // cruza la medianoche
        $fams = [
            ['code' => 'F1', 'minutos' => 600.0, 'unidades' => 600, 'marbetes' => 10, 'asignados' => 1],   // 10 h
            ['code' => 'F2', 'minutos' => 150.0, 'unidades' => 150, 'marbetes' => 3, 'asignados' => 2],    // 2,5 h
        ];
        // 6,5 h efectivas por persona, colchón 10 %: F1 = ceil(10 × 1,1 ÷ 6,5) = 2 (falta 1); F2 = ceil(2,5 × 1,1 ÷ 6,5) = 1 (sobra 1).
        $c = CapacidadServicio::calcular($fams, 6.5, 10, 26, 20);
        $this->assertSame(12.5, $c['horasNecesarias']);
        $this->assertSame(3, $c['armadoresNecesarios']);          // ceil(12,5 × 1,1 ÷ 6,5) = ceil(2,115)
        $this->assertSame(1, $c['patinadoresNecesarios']);        // ceil(26 ÷ (20 × 6,5))
        $this->assertSame('F1', $c['familias'][0]['code']);       // primero la que tiene déficit
        $this->assertSame(2, $c['familias'][0]['necesarios']);
        $this->assertSame(1, $c['familias'][0]['deficit']);
        $this->assertSame(1, $c['familias'][1]['sobran']);
        $this->assertSame(0, CapacidadServicio::calcular([], 6.5, 10, 0, 20)['armadoresNecesarios']);
    }

    public function test_saldo_de_envases(): void
    {
        $this->assertSame(30, EnvasesServicio::saldo(100, 70, 0));
        $this->assertSame(25, EnvasesServicio::saldo(100, 70, -5));       // ajuste de conciliación
        $this->assertSame(0, EnvasesServicio::saldo(100, 98, 0, 2));       // dentro de la tolerancia
        $this->assertSame(-4, EnvasesServicio::saldo(10, 14, 0, 2));       // volvieron más de los que salieron
    }

    public function test_prefactura_con_tarifa_vigente_por_dia(): void
    {
        $tarifas = [
            ['servicio' => 'caja', 'valor' => 100, 'desde' => '2026-12-01', 'hasta' => '2026-12-09'],
            ['servicio' => 'caja', 'valor' => 120, 'desde' => '2026-12-10', 'hasta' => null],
            ['servicio' => 'kit', 'valor' => 500, 'desde' => '2026-12-01', 'hasta' => null],
        ];
        $this->assertSame(100.0, ServiciosBodegaServicio::vigente($tarifas, 'caja', '2026-12-09'));
        $this->assertSame(120.0, ServiciosBodegaServicio::vigente($tarifas, 'caja', '2026-12-10'));
        $this->assertNull(ServiciosBodegaServicio::vigente($tarifas, 'cargue', '2026-12-10'));

        $dias = ['2026-12-09' => ['caja' => 10, 'kit' => 2, 'cargue' => 1], '2026-12-10' => ['caja' => 5, 'kit' => 0, 'cargue' => 0]];
        $l = [];
        foreach (ServiciosBodegaServicio::lineas($dias, $tarifas) as $x) {
            $l[$x['servicio'].'|'.($x['tarifa'] ?? 'sin')] = $x;
        }
        $this->assertSame(1000.0, (float) $l['caja|100']['valor']);
        $this->assertSame(600.0, (float) $l['caja|120']['valor']);
        $this->assertSame(1000.0, (float) $l['kit|500']['valor']);
        $this->assertTrue($l['cargue|sin']['sinTarifa']);   // servicio contado sin tarifa: se avisa, vale 0
    }

    public function test_tiempo_esperado_de_kits(): void
    {
        $r = new TiempoEsperadoServicio(60.0, null, [], ['combo' => 1.5]);
        $this->assertSame(15.0, $r->minutosDe(600, null, 'combo', 10));    // 10 kits × 1,5 min
        $this->assertSame(10.0, $r->minutosDe(10, null, null, null));       // normal: 10 und × 60 ÷ 60 und/h
        $this->assertSame(10.0, $r->minutosDe(10, null, 'otro', 4));        // tipo sin tiempo → regla normal

        $m = ['zonaCode' => 'F1', 'totalUnits' => 600, 'products' => [], 'kitTipo' => 'combo', 'kits' => 10];
        $this->assertSame(15.0, Motor::esperado($m, Motor::regla(['metaUndHora' => 60, 'kitMinutos' => ['combo' => 1.5]], [])));
    }

    public function test_errores_de_auditoria_bajan_la_calidad_del_armador(): void
    {
        $t = fn (string $h) => (new \DateTimeImmutable('2026-12-10 '.$h, new \DateTimeZone('America/Bogota')))->getTimestamp() * 1000;
        $marbete = fn (int $id, int $errores) => ['id' => $id, 'code' => "M-{$id}", 'zonaCode' => 'F1', 'armadorId' => $id, 'armadorName' => "A{$id}", 'status' => 'completed',
            'totalUnits' => 10, 'createdAt' => $t('08:00'), 'startedAt' => $t('08:00'), 'claimedAt' => $t('08:00'), 'finishedAt' => $t('08:10'), 'durationMs' => 600000,
            'pauseMs' => 0, 'pauseCount' => 0, 'recogidoAt' => null, 'revisadoAt' => null, 'archived' => false, 'archivedAt' => null, 'erroresCalidad' => $errores,
            'products' => [['codigo' => 'A', 'descripcion' => 'A', 'cantidad' => 10, 'cantidadReal' => null, 'status' => 'completed', 'completedAt' => $t('08:09')]]];
        $a = Motor::analizar([
            'marbetes' => [$marbete(1, 0), $marbete(2, 1)],
            'armadores' => [['id' => 1, 'name' => 'A1'], ['id' => 2, 'name' => 'A2']],
            'familias' => [['code' => 'F1', 'metaUndHora' => 60]],
            'periodo' => Periodo::resolver('rango', $t('20:00'), null, [$t('00:00'), $t('20:00')]),
            'config' => ['metaUndHora' => 60],
        ]);
        $por = array_combine(array_map(fn ($f) => $f['armador']['id'], $a['porArmador']), $a['porArmador']);
        $this->assertSame(100, $por[1]['ejes']['calidad']);
        $this->assertSame(1, $por[2]['erroresCalidad']);
        $this->assertLessThan($por[1]['ejes']['calidad'], $por[2]['ejes']['calidad']);   // 1 error en 1 producto → 100 − 100 × 4 → 0
        $this->assertGreaterThan($por[2]['score'], $por[1]['score']);
    }
}

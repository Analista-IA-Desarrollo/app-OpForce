<?php

namespace App\Nucleo\Pruebas;

use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use PHPUnit\Framework\TestCase;

/**
 * Mismos casos que Indega `tests/cargue-t2-orden.test.mjs` (Cargue T2: cruce y orden de la cola).
 */
class OrdenT2Test extends TestCase
{
    private const T0 = 1792724400000; // 2026-10-23T03:00Z = 22:00 Bogotá

    /** Día pequeño: ANDEN1 [A02 despachada, P33, P91-2] · ANDEN2 [A01 en proceso, P91] · ANDEN3 [C07, A06]. */
    private function plan(?array $tablero = null): array
    {
        $tablero ??= [
            'ANDEN1' => [['A02', self::T0, self::T0 + 3600000], ['P33'], ['P91-2']],
            'ANDEN2' => [['A01', self::T0], ['P91']],
            'ANDEN3' => [['C07'], ['A06']],
        ];
        $rutas = [];
        foreach ($tablero as $anden => $lista) {
            foreach ($lista as $i => $r) {
                $n = T2::normalizarCodigo($r[0]);
                $rutas[] = ['codigo' => $n['codigo'], 'base' => $n['base'], 'viaje' => $n['viaje'], 'anden' => $anden, 'andenId' => $anden,
                    'orden' => $i + 1, 'estado' => T2::estadoRuta($r[1] ?? null, $r[2] ?? null)];
            }
        }

        return T2::conIndice(['fecha' => '2026-10-22', 'version' => 'd1', 'andenes' => array_keys($tablero),
            'rutas' => T2::conPosicionGlobal($rutas, array_keys($tablero))]);
    }

    private function cola(): array
    {
        return [
            ['codigo' => 'M-001', 'ruta' => 'KA2A02/402557862', 'rutaNombre' => '2A02/1', 'llegada' => 1],
            ['codigo' => 'M-002', 'ruta' => 'KA2P33/402507384', 'rutaNombre' => '2P33/1', 'llegada' => 2],
            ['codigo' => 'M-003', 'ruta' => 'KA2Z99/402500000', 'rutaNombre' => '2Z99/1', 'llegada' => 3],
            ['codigo' => 'M-004', 'ruta' => 'KA3C07/402557900', 'rutaNombre' => '3C07/1', 'llegada' => 4],
            ['codigo' => 'M-005', 'ruta' => 'KA2A01-1', 'rutaNombre' => '2A01/1', 'llegada' => 5],
            ['codigo' => 'M-006', 'ruta' => null, 'rutaNombre' => null, 'llegada' => 6],
            ['codigo' => 'M-007', 'ruta' => 'KA2P91/402500001', 'rutaNombre' => '2P91/2', 'llegada' => 7],
        ];
    }

    private function codigos(array $lista): array
    {
        return array_column($lista, 'codigo');
    }

    public function test_clave_del_marbete(): void
    {
        $this->assertSame(['base' => 'P33', 'viaje' => null], T2::claveDeMarbete('KA2P33/402507384', null));
        $this->assertSame(['base' => 'P33', 'viaje' => 1], T2::claveDeMarbete('KA2P33/402507384', '2P33/1'));
        $this->assertSame(['base' => 'C07', 'viaje' => 2], T2::claveDeMarbete('KA3C07/402557900', '3C07/2'));
        $this->assertSame(['base' => 'P15', 'viaje' => 1], T2::claveDeMarbete(null, '2P15/1'));
        $this->assertSame(['base' => 'P33', 'viaje' => 3], T2::claveDeMarbete(' ka2p33 / 4025 ', ' 2p33 / 3 '));
        $this->assertSame(['base' => 'A01', 'viaje' => 1], T2::claveDeMarbete('KA2A01-1', null));
        $this->assertSame(['base' => 'A06', 'viaje' => 1], T2::claveDeMarbete('KA2A06-1', null));
        $this->assertNull(T2::claveDeMarbete(null, null));
    }

    public function test_normalizacion_y_busqueda(): void
    {
        $this->assertSame('P33-1', T2::normalizarCodigo('P33-01')['codigo']);
        $this->assertSame('P33-1', T2::normalizarCodigo('P33 1')['codigo']);
        $this->assertSame('P91-2', T2::normalizarCodigo('p91 2')['codigo']);
        $this->assertSame('P33-2', T2::normalizarCodigo('P33/2')['codigo']);
        $this->assertSame('1', T2::normalizarCodigo('1')['codigo']);
        $p = $this->plan();
        $this->assertSame('P91-2', T2::buscarRuta($p, 'KA2P91/1', '2P91/2')['codigo']);
        $this->assertSame('P91', T2::buscarRuta($p, 'KA2P91/1', '2P91/1')['codigo']);
        $this->assertNull(T2::buscarRuta($p, 'KA2Z99/1', null));
        $this->assertNull(T2::buscarRuta(null, 'KA2P33/1', null));
    }

    public function test_posicion_global_del_plan(): void
    {
        $r = array_map(fn ($x) => $x['posicion_global'].':'.$x['codigo'].':'.$x['estado'][0], $this->plan()['rutas']);
        $this->assertSame(['1:A02:D', '2:A01:E', '3:C07:P', '4:P33:P', '5:P91:P', '6:A06:P', '7:P91-2:P'], $r);
    }

    public function test_cola_segun_despachadas(): void
    {
        $p = $this->plan();
        $ctx = fn ($d) => ['plan' => $p, 'opciones' => ['ordenarCola' => true, 'despachadas' => $d]];
        $this->assertSame(['M-005', 'M-004', 'M-002', 'M-007', 'M-003', 'M-006', 'M-001'], $this->codigos(T2::ordenarCola($this->cola(), [], $ctx('final'))));
        $this->assertSame(['M-005', 'M-004', 'M-002', 'M-007', 'M-003', 'M-006'], $this->codigos(T2::ordenarCola($this->cola(), [], $ctx('excluir'))));
        $this->assertSame(['M-001', 'M-005', 'M-004', 'M-002', 'M-007', 'M-003', 'M-006'], $this->codigos(T2::ordenarCola($this->cola(), [], $ctx('normal'))));
        $this->assertTrue(T2::excluido($this->cola()[0], $ctx('excluir')));
    }

    public function test_sin_t2_activo_ordena_por_codigo(): void
    {
        $todos = ['M-001', 'M-002', 'M-003', 'M-004', 'M-005', 'M-006', 'M-007'];
        $this->assertSame($todos, $this->codigos(T2::ordenarCola(array_reverse($this->cola()), [], null)));
        $this->assertSame($todos, $this->codigos(T2::ordenarCola($this->cola(), [], ['plan' => $this->plan(), 'opciones' => ['ordenarCola' => false]])));
        $this->assertSame($todos, $this->codigos(T2::ordenarCola($this->cola(), [], ['plan' => null, 'opciones' => []])));
    }

    public function test_prioridad_del_camion_va_primero(): void
    {
        $ctx = fn ($d) => ['plan' => $this->plan(), 'opciones' => ['ordenarCola' => true, 'despachadas' => $d]];
        $urg = ['ruta:KA2Z99' => ['nivel' => 'urgente', 'at' => 1]];
        $this->assertSame('M-003', T2::ordenarCola($this->cola(), $urg, $ctx('final'))[0]['codigo']);
        $cri = ['ruta:KA2A02' => ['nivel' => 'critico', 'at' => 1]];
        $this->assertSame('M-001', T2::ordenarCola($this->cola(), $cri, $ctx('excluir'))[0]['codigo']);
        $this->assertSame('cam:22183', T2::claveCamion('22183', 'KA2A01/1'));
        $this->assertSame('ruta:KA2A01-1', T2::claveCamion('', 'KA2A01-1'));
    }

    public function test_desempate_por_preferencia(): void
    {
        $a = ['codigo' => 'M-010', 'ruta' => 'KA3C07/1', 'rutaNombre' => '3C07/1', 'cajas' => 10, 'llegada' => 1];
        $b = ['codigo' => 'M-011', 'ruta' => 'KA3C07/2', 'rutaNombre' => '3C07/1', 'cajas' => 90, 'llegada' => 2];
        $ctx = ['plan' => $this->plan(), 'opciones' => []];
        $mayor = fn ($x, $y) => $y['cajas'] <=> $x['cajas'];
        $this->assertSame(['M-011', 'M-010'], $this->codigos(T2::ordenarCola([$a, $b], [], $ctx, $mayor)));
        $this->assertSame(['M-010', 'M-011'], $this->codigos(T2::ordenarCola([$b, $a], [], $ctx)));
    }

    public function test_reordenar_tablero_y_marcar_salida(): void
    {
        $t = [
            'ANDEN1' => [['P91-2'], ['A02', self::T0, self::T0 + 3600000], ['P33']],
            'ANDEN2' => [['A01', self::T0], ['P91']],
            'ANDEN3' => [['C07'], ['A06']],
        ];
        $ctx = ['plan' => $this->plan($t), 'opciones' => []];
        $this->assertSame(['M-007', 'M-005', 'M-004', 'M-002', 'M-003', 'M-006', 'M-001'], $this->codigos(T2::ordenarCola($this->cola(), [], $ctx)));

        $t = [
            'ANDEN1' => [['A02', self::T0, self::T0 + 3600000], ['P33'], ['P91-2']],
            'ANDEN2' => [['A01', self::T0], ['P91']],
            'ANDEN3' => [['C07', self::T0, self::T0 + 60000], ['A06']],
        ];
        $ctx = ['plan' => $this->plan($t), 'opciones' => []];
        $this->assertSame(2, T2::rango('KA3C07/402557900', '3C07/1', $ctx['plan'])['grupo']);
        $this->assertSame(['M-005', 'M-002', 'M-007', 'M-003', 'M-006', 'M-001', 'M-004'], $this->codigos(T2::ordenarCola($this->cola(), [], $ctx)));
    }

    public function test_chip(): void
    {
        $p = $this->plan();
        $c = T2::chip('KA2A01-1', '2A01/1', $p);
        $this->assertSame('#1 · ANDEN2', $c['texto']);
        $this->assertSame(T2::EN_PROCESO, $c['estado']);
        $this->assertSame(T2::DESPACHADA, T2::chip('KA2A02/1', null, $p)['estado']);
        $this->assertNull(T2::chip(null, null, $p));
    }

    /** Tablero real de Tools del 2026-07-07: A01 es #4 del ANDEN1 (13.ª), A02 #5 (17.ª), C06 ya salió, A06 no está. */
    public function test_ejemplo_real_2026_07_07(): void
    {
        $t = [
            'ANDEN1' => [['C06', 1, 2], ['P03'], ['A00'], ['A01'], ['A02'], ['A03']],
            'ANDEN2' => [['C07'], ['P06'], ['A22'], ['A23'], ['A24']],
            'ANDEN3' => [['C08'], ['R34'], ['R35'], ['R36'], ['R37']],
            'SUPER' => [['1'], ['2'], ['3'], ['4'], ['5']],
        ];
        $p = $this->plan($t);
        $this->assertSame(['C06', 'C07', 'C08', '1', 'P03', 'P06', 'R34', '2'], array_slice(array_column($p['rutas'], 'codigo'), 0, 8));
        $this->assertSame('#4 · ANDEN1', T2::chip('KA2A01/402557861', null, $p)['texto']);
        $this->assertSame(13, T2::buscarRuta($p, 'KA2A01/402557861', null)['posicion_global']);
        $this->assertSame(17, T2::buscarRuta($p, 'KA2A02/402557862', null)['posicion_global']);
        $cola = [
            ['codigo' => 'X-A02', 'ruta' => 'KA2A02/402557862', 'rutaNombre' => '2A02/1', 'llegada' => 1],
            ['codigo' => 'X-MBT', 'ruta' => 'KA2A06-1', 'rutaNombre' => '2A06/1', 'llegada' => 0],
            ['codigo' => 'X-A01', 'ruta' => 'KA2A01/402557861', 'rutaNombre' => '2A01/1', 'llegada' => 2],
            ['codigo' => 'X-C06', 'ruta' => 'KA2C06/402557000', 'rutaNombre' => '2C06/1', 'llegada' => 3],
        ];
        $this->assertSame(['X-A01', 'X-A02', 'X-MBT', 'X-C06'], $this->codigos(T2::ordenarCola($cola, [], ['plan' => $p, 'opciones' => []])));
    }
}

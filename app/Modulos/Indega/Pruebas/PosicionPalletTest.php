<?php

namespace App\Modulos\Indega\Pruebas;

use App\Modulos\Indega\Backend\Servicios\Despacho\PosicionPallet;
use PHPUnit\Framework\TestCase;

/** Posición del pallet en el camión (MARB_PALLET) y orden de cargue por los costados. Pura. */
class PosicionPalletTest extends TestCase
{
    /** Todos los valores reales de MARB_PALLET vistos en la base (dic-2026). */
    const REALES = ['A1', 'A2', 'A3', 'A3-I', 'A3-S', 'A4', 'A5', 'A5-I', 'A5-S', 'C1', 'C2', 'C3', 'C3-I', 'C3-S', 'C4', 'C5', 'C5-I', 'C5-S', 'SUELTOS'];

    public function test_interpreta_todos_los_valores_reales(): void
    {
        foreach (self::REALES as $c) {
            $p = PosicionPallet::leer($c);
            $this->assertTrue($p['valido'], $c);
            $this->assertSame($c, $p['codigo']);
            if ($c === 'SUELTOS') {
                $this->assertTrue($p['suelto']);
                $this->assertNull($p['bahia']);

                continue;
            }
            $this->assertFalse($p['suelto']);
            $this->assertSame($c[0], $p['lado'], $c);
            $this->assertSame((int) $c[1], $p['bahia'], $c);
            $this->assertSame(str_ends_with($c, '-I') ? 'inferior' : (str_ends_with($c, '-S') ? 'superior' : 'completo'), $p['nivel'], $c);
        }
        $this->assertSame('Bahía 3 · lado C · abajo', PosicionPallet::leer('C3-I')['etiqueta']);
        $this->assertSame('Bahía 5 · lado A · arriba', PosicionPallet::leer('A5-S')['etiqueta']);
        $this->assertSame('Bahía 1 · lado A', PosicionPallet::leer('A1')['etiqueta']);
        $this->assertSame('Sueltos (aparte)', PosicionPallet::leer('SUELTOS')['etiqueta']);
    }

    public function test_escrito_de_otra_forma_es_lo_mismo(): void
    {
        foreach (['c3-i' => 'C3-I', ' C3 I ' => 'C3-I', 'C3I' => 'C3-I', 'C3_S' => 'C3-S', 'a 1' => 'A1', 'sueltos' => 'SUELTOS', 'Suelto' => 'SUELTOS'] as $escrito => $codigo) {
            $this->assertSame($codigo, PosicionPallet::leer($escrito)['codigo'], "«{$escrito}»");
            $this->assertTrue(PosicionPallet::leer($escrito)['valido'], "«{$escrito}»");
        }
    }

    public function test_codigos_raros_son_invalidos(): void
    {
        foreach (['H12', 'B1', 'A6', 'C0', 'A3-X', '12', 'PALLET', '', null] as $c) {
            $p = PosicionPallet::leer($c);
            $this->assertFalse($p['valido'], var_export($c, true));
            $this->assertSame(PosicionPallet::GRUPO_INVALIDO, $p['grupo']);
        }
        $this->assertSame('Posición «H12» sin interpretar', PosicionPallet::leer('H12')['etiqueta']);
    }

    public function test_orden_de_cargue_por_bahia_lado_y_nivel(): void
    {
        $desorden = ['SUELTOS', 'H12', 'C5-S', 'A3-S', 'C1', 'A5-I', 'C3-I', 'A1', 'C3-S', 'A3-I', 'A2', 'C5-I', 'A5-S', 'C2', 'A4', 'C4'];
        usort($desorden, [PosicionPallet::class, 'comparar']);
        $this->assertSame(['A1', 'C1', 'A2', 'C2', 'A3-I', 'A3-S', 'C3-I', 'C3-S', 'A4', 'C4', 'A5-I', 'A5-S', 'C5-I', 'C5-S', 'SUELTOS', 'H12'], $desorden);
    }

    public function test_superior_nunca_antes_que_su_inferior(): void
    {
        foreach (['A3', 'A5', 'C3', 'C5'] as $b) {
            $this->assertLessThan(0, PosicionPallet::comparar("{$b}-I", "{$b}-S"), $b);
            $this->assertGreaterThan(0, PosicionPallet::comparar("{$b}-S", "{$b}-I"), $b);
        }
        // Sea cual sea el orden de llegada de los reales, cada -S queda después de su -I.
        $reales = self::REALES;
        shuffle($reales);
        $plano = PosicionPallet::plano(array_map(fn ($c) => ['posicion' => $c], $reales));
        $orden = array_column($plano['posiciones'], 'orden', 'codigo');
        foreach (['A3', 'A5', 'C3', 'C5'] as $b) {
            $this->assertLessThan($orden["{$b}-S"], $orden["{$b}-I"], $b);
        }
        $this->assertSame('SUELTOS', array_key_last($orden));
    }

    public function test_plano_agrupa_marbetes_del_mismo_pallet_y_dice_cual_sigue(): void
    {
        $plano = PosicionPallet::plano([
            ['posicion' => 'C3-I', 'id' => 1, 'codigo' => 'M1', 'familia' => 'F1', 'estado' => 'completed', 'cargado' => true, 'unidades' => 10],
            ['posicion' => 'C3-I', 'id' => 2, 'codigo' => 'M2', 'familia' => 'F2', 'estado' => 'completed', 'cargado' => true, 'unidades' => 5],
            ['posicion' => 'A1', 'id' => 3, 'codigo' => 'M3', 'familia' => 'F1', 'estado' => 'completed', 'cargado' => true, 'unidades' => 8],
            ['posicion' => 'C3-S', 'id' => 4, 'codigo' => 'M4', 'familia' => 'F1', 'estado' => 'completed', 'unidades' => 4],
            ['posicion' => 'A5', 'id' => 5, 'codigo' => 'M5', 'familia' => 'F3', 'estado' => 'active', 'unidades' => 7],
            ['posicion' => 'A5', 'id' => 6, 'codigo' => 'M6', 'familia' => 'F1', 'estado' => 'pending', 'unidades' => 3],
            ['posicion' => 'SUELTOS', 'id' => 7, 'codigo' => 'M7', 'estado' => 'pending', 'unidades' => 2],
            ['posicion' => 'H12', 'id' => 8, 'codigo' => 'M8', 'estado' => 'pending', 'unidades' => 1],
        ]);
        $this->assertSame(['A1', 'C3-I', 'C3-S', 'A5', 'SUELTOS', 'H12'], array_column($plano['posiciones'], 'codigo'));
        $this->assertSame([1, 2, 3, 4, 5, 6], array_column($plano['posiciones'], 'orden'));
        $c3 = $plano['posiciones'][1];
        $this->assertCount(2, $c3['marbetes']);
        $this->assertSame(15, $c3['unidades']);
        $this->assertSame(['F1', 'F2'], $c3['familias']);
        $this->assertSame(['cargado', 'cargado', 'listo', 'armando', 'cola', 'cola'], array_column($plano['posiciones'], 'estado'));
        $this->assertSame('C3-S', $plano['siguiente']['codigo']);
        $this->assertTrue($plano['siguiente']['listo']);
        $this->assertSame(6, $plano['total']);
        $this->assertSame(2, $plano['cargadas']);
        $this->assertSame(3, $plano['listas']);
        $this->assertSame(['C1', 'A2', 'C2', 'A3', 'A4', 'C4', 'C5'], $plano['vacias']);
        $this->assertCount(1, $plano['avisos']);
        $this->assertStringContainsString('H12', $plano['avisos'][0]);
    }

    public function test_crossdock_y_sin_posicion_van_al_final(): void
    {
        $plano = PosicionPallet::plano([
            ['posicion' => null, 'id' => 9, 'codigo' => 'M9'],
            ['crossdock' => true, 'id' => 20, 'codigo' => 'Pallet de otra bodega'],
            ['posicion' => 'SUELTOS', 'id' => 7],
            ['posicion' => 'C2', 'id' => 1],
        ]);
        $this->assertSame(['C2', 'SUELTOS', 'XD20', ''], array_column($plano['posiciones'], 'codigo'));
        $this->assertStringContainsString('sin posición', $plano['avisos'][0]);
    }

    public function test_superior_sin_inferior_avisa(): void
    {
        $plano = PosicionPallet::plano([['posicion' => 'A3-S'], ['posicion' => 'C5-S'], ['posicion' => 'C5-I']]);
        $this->assertSame(['A3-S', 'C5-I', 'C5-S'], array_column($plano['posiciones'], 'codigo'));
        $this->assertCount(1, $plano['avisos']);
        $this->assertStringContainsString('A3-S', $plano['avisos'][0]);
    }

    public function test_estado_del_pallet_fisico(): void
    {
        $this->assertSame('cola', PosicionPallet::estado([['estado' => 'pending']]));
        $this->assertSame('armando', PosicionPallet::estado([['estado' => 'completed'], ['estado' => 'pending']]));
        $this->assertSame('armando', PosicionPallet::estado([['estado' => 'active']]));
        $this->assertSame('listo', PosicionPallet::estado([['estado' => 'completed'], ['estado' => 'completed', 'cargado' => true]]));
        $this->assertSame('cargado', PosicionPallet::estado([['estado' => 'completed', 'cargado' => true], ['estado' => 'cancelled']]));
        $this->assertNull(PosicionPallet::plano([])['siguiente']);
    }
}

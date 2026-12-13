<?php

namespace App\Nucleo\Pruebas;

use App\Nucleo\Backend\Servicios\DatosPropios\CatalogoDatosPropios;
use App\Nucleo\Backend\Servicios\DatosPropios\ReferenciasDatosPropios as R;
use PHPUnit\Framework\TestCase;

/**
 * Traslado de datos propios de OpForce: mapeo de ids ↔ claves naturales, emparejamiento por clave natural e
 * idempotencia de la comparación. Sin base de datos.
 */
class DatosPropiosTest extends TestCase
{
    private const REFS = ['USER_ID' => 'usuario', 'TISO_ASIGNADO' => 'usuario', 'EMPL_ID' => 'empleador',
        'TIPR_ID' => '@TIC_PROYECTOS', 'TISO_RELACIONADO' => '@TIC_SOLICITUDES'];

    public function test_exportar_cambia_ids_por_claves_naturales_y_deja_las_internas(): void
    {
        $dic = ['usuario' => [304 => 'cgarcia', 12 => 'kdavila'], 'empleador' => [1 => '900123456']];
        [$fila, $avisos] = R::aClaves(
            ['TISO_ID' => 7, 'USER_ID' => 304, 'TISO_ASIGNADO' => 12, 'EMPL_ID' => 1, 'TIPR_ID' => 3, 'TISO_RELACIONADO' => 5, 'TISO_TITULO' => 'x'],
            self::REFS, $dic
        );
        $this->assertSame('cgarcia', $fila['USER_ID']);
        $this->assertSame('kdavila', $fila['TISO_ASIGNADO']);
        $this->assertSame('900123456', $fila['EMPL_ID']);
        $this->assertSame(3, $fila['TIPR_ID'], 'las referencias a otra tabla del paquete viajan con el id del origen');
        $this->assertSame([], $avisos);
    }

    public function test_exportar_avisa_ids_huerfanos(): void
    {
        [$fila, $avisos] = R::aClaves(['USER_ID' => 999, 'EMPL_ID' => null], self::REFS, ['usuario' => [], 'empleador' => []]);
        $this->assertNull($fila['USER_ID']);
        $this->assertNull($fila['EMPL_ID']);
        $this->assertSame(['USER_ID' => 999], $avisos);
    }

    public function test_importar_reasigna_ids_por_username_y_por_mapa_de_tablas(): void
    {
        // En el destino cgarcia es el 51 y kdavila el 9; el proyecto 3 del origen quedó como 40.
        $dic = ['usuario' => ['cgarcia' => 51, 'kdavila' => 9], 'empleador' => ['900123456' => 2]];
        $mapas = ['TIC_PROYECTOS' => [3 => 40]];
        $r = R::aIds(
            ['TISO_ID' => 7, 'USER_ID' => 'cgarcia', 'TISO_ASIGNADO' => 'kdavila', 'EMPL_ID' => '900123456', 'TIPR_ID' => 3, 'TISO_RELACIONADO' => 5],
            self::REFS, $dic, $mapas, 'TIC_SOLICITUDES'
        );
        $this->assertSame(51, $r['fila']['USER_ID']);
        $this->assertSame(9, $r['fila']['TISO_ASIGNADO']);
        $this->assertSame(2, $r['fila']['EMPL_ID']);
        $this->assertSame(40, $r['fila']['TIPR_ID']);
        $this->assertNull($r['fila']['TISO_RELACIONADO'], 'la referencia a la misma tabla se resuelve después');
        $this->assertSame(['TISO_RELACIONADO' => 5], $r['diferidas']);
        $this->assertSame([], $r['sinResolver']);
    }

    public function test_importar_informa_lo_que_no_existe_en_el_destino(): void
    {
        $r = R::aIds(['USER_ID' => 'nadie', 'TIPR_ID' => 99], self::REFS, ['usuario' => []], [], 'TIC_SOLICITUDES');
        $this->assertNull($r['fila']['USER_ID']);
        $this->assertNull($r['fila']['TIPR_ID']);
        $this->assertSame(['USER_ID' => 'nadie', 'TIPR_ID' => 99], $r['sinResolver']);
    }

    public function test_ida_y_vuelta_conserva_las_personas(): void
    {
        $origen = ['usuario' => [304 => 'cgarcia', 400 => 'auxiliar.ti@proservis.com.co']];
        $destino = ['usuario' => ['cgarcia' => 1, 'auxiliar.ti@proservis.com.co' => 2]];
        $refs = ['USER_ID' => 'usuario', 'TIPT_RESPONSABLE' => 'usuario'];
        [$viaje] = R::aClaves(['USER_ID' => 304, 'TIPT_RESPONSABLE' => 400], $refs, $origen);
        $r = R::aIds($viaje, $refs, $destino, [], 'TIC_PROYECTOS_TAREAS');
        $this->assertSame(['USER_ID' => 1, 'TIPT_RESPONSABLE' => 2], $r['fila']);
    }

    public function test_usuario_se_busca_por_username_luego_correo_luego_cedula(): void
    {
        $claves = CatalogoDatosPropios::tabla('users')['claves'];
        $destino = [
            304 => ['id' => 304, 'username' => 'cgarcia', 'email' => 'auxiliar.ti@proservis.com.co', 'cedula' => '1105'],
            10 => ['id' => 10, 'username' => 'otro', 'email' => 'otro@x.co', 'cedula' => 'PTI-abc'],
        ];
        $indice = R::indexar($destino, $claves, null);

        $this->assertSame(304, R::buscar(['username' => 'cgarcia', 'email' => 'nuevo@x.co', 'cedula' => '1'], $claves, $indice));
        $this->assertSame(10, R::buscar(['username' => 'no-existe', 'email' => 'otro@x.co', 'cedula' => '2'], $claves, $indice));
        $this->assertSame(10, R::buscar(['username' => 'no-existe', 'email' => 'z@x.co', 'cedula' => 'PTI-abc'], $claves, $indice));
        // El correo lo tiene cgarcia, pero cgarcia ya quedó tomado por otra fila del paquete: es un usuario nuevo.
        $this->assertNull(R::buscar(['username' => 'auxiliar.ti@proservis.com.co', 'email' => 'auxiliar.ti@proservis.com.co', 'cedula' => 'PTI-f2'],
            $claves, $indice, [304 => true]));
    }

    public function test_claves_repetidas_toman_filas_distintas_y_se_repite_igual(): void
    {
        $claves = [['TINF_FECHA', 'TINF_TIPO', 'TINF_PARA?']];
        $destino = [5 => ['TINF_FECHA' => '2026-11-27 10:00:00', 'TINF_TIPO' => 'caso', 'TINF_PARA' => null],
            8 => ['TINF_FECHA' => '2026-11-27 10:00:00', 'TINF_TIPO' => 'caso', 'TINF_PARA' => null]];
        $indice = R::indexar($destino, $claves, null);
        $fila = ['TINF_FECHA' => '2026-11-27 10:00:00', 'TINF_TIPO' => 'caso', 'TINF_PARA' => null];
        $tomadas = [];
        $a = R::buscar($fila, $claves, $indice, $tomadas);
        $tomadas[$a] = true;
        $b = R::buscar($fila, $claves, $indice, $tomadas);
        $tomadas[$b] = true;
        $this->assertSame([5, 8], [$a, $b]);
        $this->assertNull(R::buscar($fila, $claves, $indice, $tomadas), 'una tercera fila igual sería nueva');
    }

    public function test_clave_sin_valor_pasa_a_la_siguiente(): void
    {
        $claves = [['TISO_CODIGOPTI'], ['TISO_FECHACREADO', 'TISO_TITULO']];
        $indice = R::indexar([3 => ['TISO_CODIGOPTI' => null, 'TISO_FECHACREADO' => '2026-12-01 08:00:00', 'TISO_TITULO' => 'Impresora']], $claves, null);
        $this->assertSame(3, R::buscar(['TISO_CODIGOPTI' => '', 'TISO_FECHACREADO' => '2026-12-01 08:00:00', 'TISO_TITULO' => 'Impresora'], $claves, $indice));
        $this->assertNull(R::clave(['A' => null], ['A']));
        $this->assertSame('[null]', R::clave(['A' => null], ['A?']));
    }

    public function test_comparacion_ignora_formato_de_postgres(): void
    {
        $this->assertTrue(R::iguales(true, 't'));
        $this->assertTrue(R::iguales('7.330', '7.33'));
        $this->assertTrue(R::iguales(5, '5'));
        $this->assertTrue(R::iguales('{"b": 1, "a": [1, 2]}', '{"a":[1,2],"b":1}'));
        $this->assertFalse(R::iguales(null, ''));
        $this->assertFalse(R::iguales('Abierto', 'Cerrado'));
        $this->assertSame(['TISO_ESTADO'], R::diferencias(
            ['TISO_ID' => 1, 'TISO_ESTADO' => 'Abierto', 'TISO_DATOS' => '{"a": 1}', 'TISO_RELACIONADO' => 4],
            ['TISO_ESTADO' => 'Cerrado', 'TISO_DATOS' => '{"a":1}', 'TISO_RELACIONADO' => null, 'NO_EXISTE' => 1],
            ['TISO_RELACIONADO']
        ));
    }

    public function test_valor_libre_para_columnas_unicas(): void
    {
        $this->assertSame('a@x.co', R::valorLibre('a@x.co', ['b@x.co']));
        $this->assertSame('a+opforce@x.co', R::valorLibre('a@x.co', ['A@x.co']));
        $this->assertSame('a+opforce2@x.co', R::valorLibre('a@x.co', ['a@x.co', 'a+opforce@x.co']));
        $this->assertSame('PTI-1-2', R::valorLibre('PTI-1', ['PTI-1']));
        $this->assertNull(R::valorLibre(null, ['x']));
    }

    public function test_renombra_el_producto_solo_en_las_columnas_indicadas(): void
    {
        $f = R::renombrarProducto(['TICT_VALOR' => 'Soporte aplicativo SiamoTools', 'TISO_TITULO' => 'Error en Zafora'], ['TICT_VALOR']);
        $this->assertSame('Soporte aplicativo OpForce', $f['TICT_VALOR']);
        $this->assertSame('Error en Zafora', $f['TISO_TITULO']);
    }

    public function test_rutas_de_archivo_seguras(): void
    {
        $this->assertTrue(R::rutaSegura('tic/conocimiento/manuales/agricola.pdf'));
        $this->assertFalse(R::rutaSegura('../.env'));
        $this->assertFalse(R::rutaSegura('tic/../../.env'));
        $this->assertFalse(R::rutaSegura('/etc/passwd'));
        $this->assertFalse(R::rutaSegura('C:/x'));
    }

    public function test_catalogo_ordenado_las_referencias_internas_apuntan_a_tablas_anteriores(): void
    {
        $vistas = [];
        foreach (CatalogoDatosPropios::tablas() as $t) {
            foreach ($t['refs'] as $col => $tipo) {
                if (str_starts_with($tipo, '@') && substr($tipo, 1) !== $t['tabla']) {
                    $this->assertArrayHasKey(substr($tipo, 1), $vistas, "{$t['tabla']}.{$col} apunta a una tabla que se importa después");
                } elseif (! str_starts_with($tipo, '@')) {
                    $this->assertArrayHasKey($tipo, CatalogoDatosPropios::DICCIONARIOS);
                }
            }
            $vistas[$t['tabla']] = true;
        }
        $this->assertSame('users', array_keys($vistas)[1], 'los usuarios van antes que todo lo que los menciona');
    }
}

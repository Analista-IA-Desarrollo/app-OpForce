<?php

namespace App\Modulos\Tic\Pruebas;

use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Soporte\AnalisisCasosServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\CasosServicio;
use App\Modulos\Tic\Backend\Servicios\Soporte\MesaCatalogo;
use PHPUnit\Framework\TestCase;

/**
 * Mesa de ayuda (frente A), reglas puras: palabras de los casos (ejTokens_), solución de un caso (solucionDeCaso_),
 * casos parecidos (api_casosParecidos), problemas recurrentes (ejProblemas_/ejRecurrentes_), línea del técnico
 * (lineaCoincide_) y conversión de estados y prioridades.
 */
class MesaAnalisisTest extends TestCase
{
    protected function hoy(): \DateTimeImmutable
    {
        return Fecha::leer('2026-11-27 10:00');
    }

    public function test_palabras_sin_tildes_vacias_ni_plural(): void
    {
        $t = AnalisisCasosServicio::tokens('Hola, la IMPRESORA no imprime facturas desde ayer 2026');
        $this->assertSame(['impresora', 'imprime', 'factura'], $t, 'quita «hola», «desde», «ayer», números y la s final de palabras largas');
        $this->assertSame(['contrasena', 'correo'], AnalisisCasosServicio::tokens('Contraseña del correo'));
    }

    public function test_solucion_es_el_ultimo_comentario_util_del_equipo(): void
    {
        $caso = ['Solicitante' => 'Ana Pérez'];
        $com = [
            ['Autor' => 'Juan Técnico', 'Texto' => 'Se reinstaló el controlador de la impresora.', 'Fecha' => '2026-10-01T10:00:00'],
            ['Autor' => 'Ana Perez', 'Texto' => 'Gracias, ya quedó funcionando perfecto', 'Fecha' => '2026-10-02T10:00:00'],
            ['Autor' => 'Sistema', 'Texto' => 'Asignación automática a Juan (menor carga).', 'Fecha' => '2026-10-03T10:00:00'],
            ['Autor' => 'Juan Técnico', 'Texto' => 'ok', 'Fecha' => '2026-10-04T10:00:00'],
        ];
        $this->assertSame('Se reinstaló el controlador de la impresora.', AnalisisCasosServicio::solucion($caso, $com));
    }

    public function test_casos_parecidos(): void
    {
        $an = new AnalisisCasosServicio($this->hoy());
        $caso = ['ID' => 'C-0010', 'Asunto' => 'Impresora no imprime facturas', 'Descripcion' => 'La impresora del piso 2 no imprime', 'Empresa' => 'Affine'];
        $casos = [
            ['ID' => 'C-0001', 'Asunto' => 'La impresora no imprime', 'Descripcion' => 'impresora piso 2', 'Empresa' => 'Affine', 'Estado' => 'Resuelto', 'Resuelto' => '2026-09-01T10:00:00', 'Solicitante' => 'Ana', 'Responsable' => 'u1'],
            ['ID' => 'C-0002', 'Asunto' => 'Impresora atascada no imprime', 'Descripcion' => '', 'Empresa' => 'Siamo Servicios', 'Estado' => 'Cerrado', 'Resuelto' => '2026-10-01T10:00:00', 'Solicitante' => 'Luis', 'Responsable' => 'u1'],
            ['ID' => 'C-0003', 'Asunto' => 'Impresora no imprime', 'Descripcion' => '', 'Empresa' => 'Affine', 'Estado' => 'En proceso', 'Resuelto' => '', 'Solicitante' => 'Ana'],
            ['ID' => 'C-0004', 'Asunto' => 'Impresora no imprime', 'Descripcion' => '', 'Empresa' => 'Affine', 'Estado' => 'Resuelto', 'Resuelto' => '2023-01-01T10:00:00', 'Solicitante' => 'Ana'],
            ['ID' => 'C-0005', 'Asunto' => 'Correo no sincroniza', 'Descripcion' => '', 'Empresa' => 'Affine', 'Estado' => 'Resuelto', 'Resuelto' => '2026-10-01T10:00:00', 'Solicitante' => 'Ana'],
        ];
        $com = ['C-0001' => [['Autor' => 'Juan', 'Texto' => 'Se cambió el tóner y se limpió el rodillo.', 'Fecha' => '2026-09-01']],
            'C-0002' => [['Autor' => 'Juan', 'Texto' => 'Se retiró el papel atascado de la bandeja.', 'Fecha' => '2026-10-01']],
            'C-0004' => [['Autor' => 'Juan', 'Texto' => 'Solución muy vieja que no debe salir.', 'Fecha' => '2023-01-01']],
            'C-0005' => [['Autor' => 'Juan', 'Texto' => 'Se reconfiguró la cuenta de correo.', 'Fecha' => '2026-10-01']]];
        $r = $an->parecidos($caso, $casos, $com, ['u1' => 'Juan Técnico']);
        $this->assertSame(['C-0001', 'C-0002'], array_column($r, 'ID'), 'misma compañía primero; sin abiertos, sin los de hace más de 24 meses ni los que no se parecen');
        $this->assertTrue($r[0]['mismaEmpresa']);
        $this->assertSame('Juan Técnico', $r[0]['tecnico']);
        $this->assertSame([], $an->parecidos(['ID' => 'X', 'Asunto' => 'Ayuda', 'Descripcion' => ''], $casos, $com), 'con menos de 2 palabras no busca');
    }

    public function test_problemas_recurrentes_agrupa_y_clasifica(): void
    {
        $an = new AnalisisCasosServicio($this->hoy());
        $base = ['Linea' => 'Soporte aplicativo FFINE', 'Empresa' => 'Affine', 'Estado' => 'Resuelto', 'Horas' => 1.5, 'Costo' => 10000, 'Reincidente' => 'No', 'CasoRelacionado' => ''];
        $casos = [];
        foreach (['ana', 'luis', 'eva', 'raul'] as $i => $u) {
            $casos[] = $base + ['ID' => 'C-00'.($i + 1), 'Creado' => '2026-11-'.(10 + $i).'T09:00:00', 'Asunto' => 'Error al generar nómina en FFINE', 'Descripcion' => 'La liquidación de nómina falla',
                'EmailSolicitante' => $u.'@x.com', 'Solicitante' => ucfirst($u), 'EquipoID' => ''];
        }
        $casos[] = $base + ['ID' => 'C-0099', 'Creado' => '2026-11-20T09:00:00', 'Asunto' => 'Cambiar fondo de pantalla', 'Descripcion' => '', 'EmailSolicitante' => 'z@x.com', 'Solicitante' => 'Z', 'EquipoID' => ''];
        $r = $an->recurrentes($casos, [], ['recurrente_dias' => 90, 'recurrente_min_casos' => 3, 'inv_vida_util_anios' => 5, 'inv_costo_reposicion' => 0], true);
        $this->assertSame(90, $r['dias']);
        $this->assertSame(5, $r['totalCasos']);
        $this->assertCount(1, $r['problemas']);
        $p = $r['problemas'][0];
        $this->assertSame(4, $p['casos']);
        $this->assertSame('Sistema o proceso', $p['tipo'], '4 personas distintas: falla de fondo');
        $this->assertSame('nuevo', $p['tendencia'], 'todos en la segunda mitad de la ventana');
        $this->assertTrue($p['activo']);
        $this->assertEquals(40000, $p['costo']);
        $this->assertSame(80, $r['pctRepetidos']);
        $sin = $an->recurrentes($casos, [], ['recurrente_dias' => 90, 'recurrente_min_casos' => 3], false);
        $this->assertNull($sin['problemas'][0]['costo'], 'sin permiso de costos no se calculan');
    }

    public function test_equipo_que_cumplio_su_vida_util_se_recomienda_reemplazar(): void
    {
        $an = new AnalisisCasosServicio($this->hoy());
        $inv = [['ID' => 'EQ-0001', 'Estado' => 'Activo', 'Tipo' => 'Portátil', 'Usuario' => 'Ana Pérez', 'Etiqueta' => 'P-01', 'FechaFactura' => '2019-01-01', 'Empresa' => 'Affine']];
        $casos = [];
        for ($i = 1; $i <= 3; $i++) {
            $casos[] = ['ID' => 'C-000'.$i, 'Creado' => '2026-11-0'.$i.'T09:00:00', 'Asunto' => 'Tema '.$i, 'Solicitante' => 'Ana Perez', 'EquipoID' => '', 'Costo' => 1000, 'Horas' => 1, 'Estado' => 'Resuelto'];
        }
        $r = $an->recurrentes($casos, $inv, ['recurrente_dias' => 90, 'recurrente_min_casos' => 3, 'inv_vida_util_anios' => 5], true);
        $this->assertCount(1, $r['equipos'], 'se liga por el nombre: la persona tiene un solo portátil');
        $this->assertSame('Reemplazar', $r['equipos'][0]['recomendacion']);
    }

    public function test_linea_del_tecnico(): void
    {
        $this->assertTrue(CasosServicio::lineaCoincide('FFINE', 'Soporte aplicativo FFINE'));
        $this->assertTrue(CasosServicio::lineaCoincide('OpForce, infraestructura', 'Soporte a usuario final e infraestructura'));
        $this->assertFalse(CasosServicio::lineaCoincide('Soporte', 'Soporte aplicativo FFINE'), '«soporte» no cuenta');
        $this->assertFalse(CasosServicio::lineaCoincide('', 'Soporte aplicativo FFINE'));
    }

    public function test_estados_y_prioridades(): void
    {
        $this->assertSame('En proceso', MesaCatalogo::estado('en_curso'));
        $this->assertSame('resuelta', MesaCatalogo::codigoEstado('Resuelto'));
        $this->assertSame('Crítica', MesaCatalogo::prioridad('critica'));
        $this->assertSame('Media', MesaCatalogo::prioridad(null));
        $this->assertSame('Caso de prueba (2).pdf', CasosServicio::nombreSeguro('C:\\fake\\Caso de prueba (2).pdf'));
        $this->assertSame('a_b.txt', CasosServicio::nombreSeguro('../a<b.txt'));
    }
}

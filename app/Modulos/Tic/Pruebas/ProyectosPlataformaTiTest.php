<?php

namespace App\Modulos\Tic\Pruebas;

use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Proyectos\AnalisisProyectosServicio;
use App\Modulos\Tic\Backend\Servicios\Proyectos\DesarrolloServicio;
use App\Modulos\Tic\Backend\Servicios\Proyectos\RequerimientosServicio;
use Illuminate\Container\Container;
use Illuminate\Support\Facades\Facade;
use Illuminate\Translation\ArrayLoader;
use Illuminate\Translation\Translator;
use Illuminate\Validation\Factory;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\TestCase;

/**
 * Frente B (Proyectos): «Cargar requerimientos» (reqParse_, reqTareas_, reqMeta_, reqSugerido_) y la pantalla Desarrollo
 * (api_desarrollo: capacidad, fin pronosticado y riesgo). Valores esperados calculados a mano desde codigo.gs.
 */
class ProyectosPlataformaTiTest extends TestCase
{
    /* --------------------------------------------------------- requerimientos */

    public function test_separador_y_csv_con_comillas(): void
    {
        $this->assertSame("\t", RequerimientosServicio::separador("a\tb\tc"));
        $this->assertSame(';', RequerimientosServicio::separador('a;b,c;d'));
        $this->assertSame(',', RequerimientosServicio::separador('a,b,c'));
        $this->assertSame([['a', 'b;c', 'd"e'], ['1', '2', '3']], RequerimientosServicio::csv("a;\"b;c\";\"d\"\"e\"\r\n1;2;3\n\n", ';'));
    }

    public function test_parsear_aplica_las_reglas_del_original(): void
    {
        $txt = "Proyecto: Portal de novedades\nCompañía: Siamo Servicios\n"
            ."Tipo;Código;Requerimiento;Descripción;Criterio de aceptación;Prioridad;Categoría;Horas\n"
            ."Funcional;RF-01;Cargar novedades;sube archivo;500 filas;Must;;16\n"
            ."NF;;Tiempo de respuesta;;;deseable;Rendimiento;900\n"
            ."EJEMPLO: no cuenta;;;;;;;\n"
            .";RF-01;Consultar novedades;x;;;;abc\n";
        $p = RequerimientosServicio::parsear($txt);
        $this->assertSame(['Nombre' => 'Portal de novedades', 'Empresa' => 'Siamo Servicios'], $p['meta']);
        $this->assertCount(3, $p['reqs']);
        $this->assertSame(2, $p['f']);
        $this->assertSame(1, $p['nf']);
        [$a, $b, $c] = $p['reqs'];
        $this->assertSame(['RF-01', 'Funcional', 'Alta', 16.0], [$a['Codigo'], $a['Tipo'], $a['Prioridad'], (float) $a['Horas']]);
        // sin código → RNF-01; prioridad «deseable» → Baja; horas con tope 500
        $this->assertSame(['RNF-01', 'No funcional', 'Baja', 500.0], [$b['Codigo'], $b['Tipo'], $b['Prioridad'], (float) $b['Horas']]);
        // código repetido → RF-02 (contador de funcionales); sin tipo → Funcional con aviso
        $this->assertSame(['RF-02', 'Funcional', 'Media', 0.0], [$c['Codigo'], $c['Tipo'], $c['Prioridad'], (float) $c['Horas']]);
        $this->assertContains('Fila 5: el código RF-01 estaba repetido, le puse uno nuevo.', $p['avisos']);
        $this->assertContains('RNF-01 no tiene descripción ni criterio de aceptación: conviene completarlo antes de desarrollar.', $p['avisos']);
    }

    public function test_parsear_rechaza_sin_columna_o_demasiados(): void
    {
        // ValidationException::withMessages usa la fachada Validator: contenedor mínimo, sin arrancar la aplicación
        $c = new Container;
        $c->singleton('translator', fn () => new Translator(new ArrayLoader, 'es'));
        $c->singleton('validator', fn ($c) => new Factory($c['translator'], $c));
        $antes = Facade::getFacadeApplication();
        Facade::setFacadeApplication($c);
        Facade::clearResolvedInstances();
        try {
            $this->rechazos();
        } finally {
            Facade::setFacadeApplication($antes);
            Facade::clearResolvedInstances();
        }
    }

    protected function rechazos(): void
    {
        try {
            RequerimientosServicio::parsear("a;b\n1;2");
            $this->fail('Debía fallar');
        } catch (ValidationException $e) {
            $this->assertStringContainsString('No encontré la columna “Requerimiento”', $e->getMessage());
        }
        $filas = "Requerimiento\n".implode("\n", array_map(fn ($i) => 'Req '.$i, range(1, 151)));
        try {
            RequerimientosServicio::parsear($filas);
            $this->fail('Debía fallar');
        } catch (ValidationException $e) {
            $this->assertSame('Son 151 requerimientos; el máximo por carga es 150. Divídelos en dos cargas.', $e->getMessage());
        }
    }

    public function test_tareas_por_requerimiento_y_estandar(): void
    {
        $reqs = [
            ['Codigo' => 'RF-01', 'Tipo' => 'Funcional', 'Titulo' => 'Cargar', 'Descripcion' => 'd', 'Criterio' => 'c', 'Prioridad' => 'Alta', 'Categoria' => '', 'Horas' => 0],
            ['Codigo' => 'RNF-01', 'Tipo' => 'No funcional', 'Titulo' => 'Accesible', 'Descripcion' => '', 'Criterio' => '', 'Prioridad' => 'Media', 'Categoria' => 'Accesibilidad', 'Horas' => 3],
            ['Codigo' => 'RNF-02', 'Tipo' => 'No funcional', 'Titulo' => 'Otra', 'Descripcion' => '', 'Criterio' => '', 'Prioridad' => 'Media', 'Categoria' => 'Rara', 'Horas' => 0],
        ];
        $ts = RequerimientosServicio::tareas($reqs, ['estandar' => true, 'horas' => 6]);
        $this->assertCount(8, $ts);
        $this->assertSame(['Análisis', 'Diseño', 'Desarrollo', 'Diseño', 'Pruebas', 'Pruebas', 'Implementación', 'Documentación'], array_column($ts, 'Fase'));
        $this->assertSame('[RF-01] Cargar', $ts[2]['Titulo']);
        $this->assertSame('[RNF-01] Cumplir y validar: Accesible', $ts[3]['Titulo']);
        $this->assertSame("d\nCriterio de aceptación: c", $ts[2]['Descripcion']);
        $this->assertEquals(8 + 8 + 6 + 3 + 6 + 8 + 4 + 6, array_sum(array_column($ts, 'HorasEst')));
        $this->assertCount(3, RequerimientosServicio::tareas($reqs, ['estandar' => false]));
    }

    public function test_sugerido_toma_las_palabras_repetidas_y_la_compania(): void
    {
        $reqs = [['Tipo' => 'Funcional', 'Titulo' => 'Registrar novedades de nómina'], ['Tipo' => 'Funcional', 'Titulo' => 'Consultar novedades de nómina por empleado']];
        $s = RequerimientosServicio::sugerido(['Compromiso' => '15/03/2027'], $reqs, 'para affine');
        $this->assertSame('Novedades nómina', $s['Nombre']);
        $this->assertTrue($s['NombreSugerido']);
        $this->assertSame('Affine', $s['Empresa']);
        $this->assertSame('2027-03-15', $s['Compromiso']);
    }

    public function test_plantilla_csv(): void
    {
        $csv = RequerimientosServicio::plantilla();
        $this->assertStringStartsWith("\u{FEFF}Tipo;Código;Requerimiento;", $csv);
        $this->assertCount(4, explode("\r\n", $csv));
    }

    /* --------------------------------------------------------------- desarrollo */

    protected function analisis(array $proyectos, array $tareas, array $casos, array $usuarios, string $hoy): AnalisisProyectosServicio
    {
        return new class($hoy, $proyectos, $tareas, $casos, $usuarios) extends AnalisisProyectosServicio
        {
            public function __construct(?string $hoy, array $p, array $t, array $c, array $u)
            {
                parent::__construct($hoy);
                [$this->proyectos, $this->tareas, $this->casos, $this->usuarios] = [$p, $t, $c, $u];
                $this->cfg = ['horas_mes' => 182, 'pct_actividades' => 10, 'kpi_meta_14' => 12, 'kpi_meta_14_max' => 24, 'kpi_costo_hora_default' => 0];
            }
        };
    }

    public function test_desarrollo_capacidad_fin_pronosticado_y_riesgo(): void
    {
        $hoy = '2026-11-02'; // lunes
        $proyectos = [
            ['ID' => 'P-1', '_id' => 1, 'Nombre' => 'Uno', 'Empresa' => 'Affine', 'Estado' => 'En curso', 'Prioridad' => 'Alta', 'Responsable' => 'carla@x.test', 'Inicio' => '2026-11-02', 'Compromiso' => '2026-11-04', 'Cierre' => ''],
            ['ID' => 'P-2', '_id' => 2, 'Nombre' => 'Dos', 'Empresa' => 'Siamo Servicios', 'Estado' => 'Completado', 'Prioridad' => 'Media', 'Responsable' => '', 'Inicio' => '2026-10-01', 'Compromiso' => '', 'Cierre' => '2026-10-20'],
        ];
        $tareas = [
            ['ID' => 'T-1', '_id' => 1, 'ProyectoID' => 'P-1', 'Titulo' => 'a', 'Responsable' => 'carla@x.test', 'Estado' => 'Por hacer', 'Compromiso' => '', 'Fase' => 'Desarrollo', 'HorasEst' => 40, 'Inicio' => '', 'Creada' => '2026-11-02T08:00:00', 'Cierre' => ''],
            ['ID' => 'T-2', '_id' => 2, 'ProyectoID' => 'P-2', 'Titulo' => 'b', 'Responsable' => '', 'Estado' => 'Hecha', 'Compromiso' => '', 'Fase' => '', 'HorasEst' => 5, 'Inicio' => '2026-10-01', 'Creada' => '2026-10-01T08:00:00', 'Cierre' => '2026-10-20'],
        ];
        // soporte de carla en los 3 meses anteriores: 30 h → promedio 10 h
        $casos = [['Responsable' => 'carla@x.test', 'Horas' => 30, 'Inicio' => '2026-10-05T08:00:00', 'Resuelto' => '2026-10-06T10:00:00']];
        $usuarios = ['carla@x.test' => ['Nombre' => 'Carla', 'Rol' => 'Equipo', 'CostoHora' => 50000, 'Linea' => '', 'id' => 7]];
        $d = (new DesarrolloServicio($this->analisis($proyectos, $tareas, $casos, $usuarios, $hoy), new CalendarioLaboralServicio([])))->calcular(true);

        $t = $d['tecnicos'][0];
        // disponibles = 182 − 10 − 18,2 = 153,8; ritmo = 7,0876 h/día; 40 h pendientes → 5,64 → 6 días hábiles → lunes 10-nov
        $this->assertSame([10.0, 18.2, 153.8, 40.0, 0.3, 1], [$t['soportePromedio'], $t['otrasPromedio'], $t['disponibles'], $t['comprometidas'], $t['mesesParaTerminar'], $t['tareasAbiertas']]);
        $this->assertSame(50000.0, $t['costoHora']);
        $p1 = collect($d['proyectos'])->firstWhere('ID', 'P-1');
        $this->assertSame('2026-11-10', $p1['fin']);
        $this->assertSame('Atrasado', $p1['riesgo']);
        $this->assertEquals(2000000, $p1['costoEst']);
        $p2 = collect($d['proyectos'])->firstWhere('ID', 'P-2');
        $this->assertSame(['2026-10-20', '', false], [$p2['fin'], $p2['riesgo'], $p2['activo']]);
        $this->assertSame('P-1', $d['proyectos'][0]['ID'], 'los activos van primero');
        $this->assertSame(1, $d['totales']['proyectosActivos']);
        $this->assertSame([], $d['sinTarifa']);
        $this->assertSame(['Desarrollo', 'Sin fase'], array_column($d['fases'], 'fase'));
        $this->assertCount(6, $d['porMes']);
        $this->assertSame(30.0, collect($d['porMes'])->firstWhere('mes', '2026-10')['soporte']);
        // filtro por compañía: solo los proyectos
        $this->assertCount(1, (new DesarrolloServicio($this->analisis($proyectos, $tareas, $casos, $usuarios, $hoy), new CalendarioLaboralServicio([])))->calcular(false, 'Affine')['proyectos']);
    }

    public function test_desarrollo_sin_costos_no_expone_tarifas(): void
    {
        $tareas = [['ID' => 'T-1', '_id' => 1, 'ProyectoID' => '', 'Titulo' => 'a', 'Responsable' => 'x@x.test', 'Estado' => 'En curso', 'Compromiso' => '', 'Fase' => '', 'HorasEst' => 8, 'Inicio' => '2026-11-02', 'Creada' => '', 'Cierre' => '']];
        $d = (new DesarrolloServicio($this->analisis([], $tareas, [], [], '2026-11-03'), new CalendarioLaboralServicio([])))->calcular(false);
        $this->assertArrayNotHasKey('costoHora', $d['tecnicos'][0]);
        $this->assertSame([], $d['sinTarifa']);
        $this->assertGreaterThan(0, $d['tecnicos'][0]['desarrolloMes'], 'la tarea en curso suma horas automáticas');
    }
}

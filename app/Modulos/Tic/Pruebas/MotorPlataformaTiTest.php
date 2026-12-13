<?php

namespace App\Modulos\Tic\Pruebas;

use App\Modulos\Tic\Backend\Catalogos\KpiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Importacion\ConversionTi;
use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\EncuestaServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\HorasAutomaticasServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\KpiMotorServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PresupuestoServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ReincidenciaServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\RoiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use PHPUnit\Framework\TestCase;
use RuntimeException;

/**
 * Motor de la Plataforma TI: horas automáticas, ROI, presupuesto, encuesta, indicadores y conversión de la
 * importación. Cada valor esperado sale de aplicar a mano la fórmula del original (codigo.gs).
 */
class MotorPlataformaTiTest extends TestCase
{
    /* ------------------------------------------------------------ horas */

    public function test_horas_automaticas_reparten_el_dia_libre(): void
    {
        $h = new HorasAutomaticasServicio(['horas_mes' => 182, 'pct_actividades' => 10]);
        // día = 182 / 21,7 = 8,3871; sin reuniones (10 %) = 7,5484 h
        $tareas = [['ID' => 'T-1', 'ProyectoID' => 'P-1', 'Responsable' => 'Carla@ejemplo.test', 'Estado' => 'En curso', 'Inicio' => '2026-10-30', 'HorasEst' => 10]];
        $f = $h->calcular([], $tareas, ['carla@ejemplo.test' => 35000], '2026-11-03');
        $this->assertSame(['2026-10-30', '2026-11-02', '2026-11-03'], array_column($f, 'Fecha'), 'sábado y domingo no');
        $this->assertSame(7.55, $f[0]['Horas']);
        $this->assertSame(264250.0, $f[0]['Costo']);
        // soporte: 3 h de un caso resuelto el mismo lunes se descuentan ese día
        $casos = [['Responsable' => 'carla@ejemplo.test', 'Horas' => 3, 'Inicio' => '2026-11-02T08:00:00', 'Resuelto' => '2026-11-02T11:00:00']];
        $f = $h->calcular($casos, $tareas, [], '2026-11-03');
        $this->assertSame(4.55, $f[1]['Horas']);
        // dos tareas el mismo día: proporción a las horas estimadas (8 si no tiene)
        $dos = [
            ['ID' => 'T-1', 'ProyectoID' => 'P-1', 'Responsable' => 'c@e.test', 'Estado' => 'En curso', 'Inicio' => '2026-11-03', 'HorasEst' => 24],
            ['ID' => 'T-2', 'ProyectoID' => 'P-2', 'Responsable' => 'c@e.test', 'Estado' => 'En revisión', 'Inicio' => '2026-11-03', 'HorasEst' => 0],
            ['ID' => 'T-3', 'ProyectoID' => 'P-2', 'Responsable' => 'c@e.test', 'Estado' => 'Por hacer', 'Inicio' => '2026-11-03', 'HorasEst' => 50],
        ];
        $f = $h->calcular([], $dos, [], '2026-11-03');
        $this->assertSame([5.66, 1.89], array_column($f, 'Horas'), '7,5484 × 24/32 y × 8/32');
        $this->assertSame(['P-1' => 5.66, 'P-2' => 1.89], HorasAutomaticasServicio::totalPor($f, 'ProyectoID'));
    }

    /* -------------------------------------------------------------- ROI */

    public function test_roi_y_decision(): void
    {
        $roi = new RoiServicio([], []);
        $p = ['ID' => 'P-1', 'Estado' => 'En curso', 'BeneficioMensual' => 1000000, 'CostoDirecto' => 6000000, 'HorizonteMeses' => 24];
        $r = $roi->roiProyecto($p, [], []);
        $this->assertSame(6.0, $r['meses']);
        $this->assertSame('Se implementa', $r['decision']);
        $this->assertSame(100.0, $r['roi'][12], '(12 M − 6 M) / 6 M');
        $this->assertSame(300.0, $r['roiPct'], 'horizonte de 24 meses');
        $this->assertSame('No se implementa', $roi->roiProyecto($p + ['CostoMensual' => 1200000], [], [])['decision']);
        $this->assertSame('Obligatorio', $roi->roiProyecto(['Obligatorio' => 'Sí'] + $p, [], [])['decision']);
        $this->assertSame('Falta el beneficio mensual', $roi->roiProyecto(['BeneficioMensual' => 0] + $p, [], [])['decision']);
        $this->assertSame('Se evalúa', $roi->roiProyecto(['CostoDirecto' => 18000000] + $p, [], [])['decision'], '18 meses');
        $this->assertSame(12, RoiServicio::horizonte(18));
        $this->assertSame(0.0, RoiServicio::num(-5));
        // costo de horas: real si está completado, estimado si no
        $roi = new RoiServicio([], ['carla@e.test' => 40000, 'ana@e.test' => 20000]);
        $this->assertSame(30000.0, $roi->tarifaPromedio());
        $tareas = [['ProyectoID' => 'P-1', 'HorasEst' => 10, 'Responsable' => 'carla@e.test'], ['ProyectoID' => 'P-1', 'HorasEst' => 5, 'Responsable' => 'nadie@e.test']];
        $horas = [['ProyectoID' => 'P-1', 'Costo' => 300000.0]];
        $this->assertSame(['v' => 550000.0, 'base' => 'estimado'], $roi->costoProyecto($p, $horas, $tareas), '10 × 40.000 + 5 × 30.000 (promedio)');
        $this->assertSame(['v' => 300000.0, 'base' => 'real'], $roi->costoProyecto(['Estado' => 'Completado'] + $p, $horas, $tareas));
        $this->assertSame(1060000.0, $roi->beneficio(['MinutosTarea' => 30, 'VecesMes' => 4] + $p)['valor'], '1 M + 2 h × 30.000');
    }

    /* ------------------------------------------------------- presupuesto */

    protected function pestana(): array
    {
        $enc = ['Nombre', 'Cargo', 'Salario básico', 'Aux transporte', 'Salud', 'Pensión', 'ARL', 'Caja comp', 'ICBF', 'SENA', 'Cesantías', 'Int cesantías', 'Prima', 'Vacaciones', 'Total costo mensual', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];

        return [
            ['PRESUPUESTO'], $enc,
            array_merge(['Ana', 'Líder', 1000000, 100000, 1, 1, 1, 1, 1, 1, 2, 2, 2, 2, 1200000], array_fill(0, 6, 1200000), array_fill(0, 6, 0)),
            array_merge(['Sin salario', 'X', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0], array_fill(0, 12, 0)),
            ['TOTAL NÓMINA'], [],
            ['Categoría', 'Concepto', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'],
            array_merge(['Licencias', 'Office'], array_fill(0, 12, 100)),
            array_merge(['', ''], [50, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]),
            array_merge(['Vacía', 'x'], array_fill(0, 12, 0)),
            ['TOTAL GASTOS'],
        ];
    }

    public function test_presupuesto_lee_la_pestana_como_el_original(): void
    {
        $e = (new PresupuestoServicio)->leerPestana('Affine', $this->pestana());
        $this->assertCount(1, $e['colaboradores'], 'sin salario se ignora');
        $c = $e['colaboradores'][0];
        $this->assertSame([6, 7200000.0, 6.0, 8.0], [$c['mesesActivos'], $c['costoAnual'], $c['segSocial'], $c['prestaciones']]);
        $this->assertSame(1100000.0, $e['nomina']['salarios'][0] + $e['nomina']['auxilios'][0]);
        $this->assertSame(0.0, $e['nomina']['salarios'][6], 'mes sin costo no es mes activo');
        $this->assertSame([['Licencias', 'Office'], ['Otros', 'Sin concepto']], array_map(fn ($g) => [$g['categoria'], $g['concepto']], $e['gastos']), 'gastos en 0 se ignoran');
        $v = (new PresupuestoServicio)->vista([$e]);
        $this->assertSame(6 * 1100014.0 + 1250.0, $v['total']);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('La pestaña "Affine" no tiene la estructura esperada');
        (new PresupuestoServicio)->leerPestana('Affine', [['Nombre'], ['TOTAL NÓMINA']]);
    }

    public function test_presupuesto_falta_columna_obligatoria(): void
    {
        $filas = $this->pestana();
        $filas[1][2] = 'Sueldo';
        $this->expectExceptionMessage('No encontré la columna "Salario básico" en la tabla de nómina.');
        (new PresupuestoServicio)->leerPestana('Affine', $filas);
    }

    public function test_facturas_por_posicion(): void
    {
        $f = (new PresupuestoServicio)->leerFacturas([
            ['Fecha', 'Mes', 'Compañía'],
            ['05/11/2026', '', 'Affine', 'Nube', '900.123.456-7', 'FE-1', 'Licencias', 'x', 100, 19, 119, '', 'origen', 'msg'],
            ['', '', '', '', '', '', '', '', 0, 0, 0],
        ]);
        $this->assertCount(1, $f);
        $this->assertSame(['2026-11-05', '900123456', 'Procesada', 119.0], [$f[0]['Fecha'], $f[0]['NIT'], $f[0]['Estado'], $f[0]['Total']]);
    }

    /* ---------------------------------------------------------- encuesta */

    public function test_encuesta_sistemas_y_resumen(): void
    {
        $this->assertSame(['SAP', 'ffine', 'Tri'], EncuestaServicio::sistemas("SAP; ffine\nFFINE,Tri;sap"));
        $this->assertSame(['Sorttime', 'Tri', 'SAP', 'FFINE', 'OpForce'], EncuestaServicio::sistemas(''));
        $r = EncuestaServicio::resumen([
            ['Respondio' => '2026-11-04', 'Calificaciones' => '{"SAP":5,"Tri":4,"FFINE":"NA"}'],
            ['Respondio' => '2026-11-05', 'Calificaciones' => ['SAP' => 3, 'Tri' => 'NA']],
            ['Respondio' => '2026-11-05', 'Calificaciones' => ['SAP' => 'NA']],
            ['Respondio' => '', 'Calificaciones' => ['SAP' => 1]],
        ], ['SAP', 'Tri', 'FFINE']);
        $this->assertSame([4, 2, 50, 3, 12.0, 4.0], [$r['invitados'], $r['respondieron'], $r['participacion'], $r['calificaciones'], $r['suma'], $r['promedio']]);
        $this->assertSame([2, 4.0, 1], [$r['sistemas'][0]['n'], $r['sistemas'][0]['promedio'], $r['sistemas'][0]['na']]);
        $this->assertSame(['periodo' => 'T4 2026', 'ym' => '2026-10'], EncuestaServicio::periodo('2026-11-27'));
    }

    /* -------------------------------------------------------- indicadores */

    protected function motor(array $datos, array $cfg = []): KpiMotorServicio
    {
        return new KpiMotorServicio(new CalendarioLaboralServicio($cfg), $cfg, $datos + ['ahora' => Fecha::leer('2026-11-27 10:00'), 'hoy' => '2026-11-27']);
    }

    public function test_periodos(): void
    {
        $p = KpiMotorServicio::periodo('2026-11', 3);
        $this->assertSame(['2026-10-01', '2026-12-31', 'T4 2026', '2026-10'], [$p['desde'], $p['hasta'], $p['etiqueta'], $p['ym']]);
        $this->assertSame('S2 2026', KpiMotorServicio::periodo('2026-07', 6)['etiqueta']);
        $this->assertSame('febrero 2026', KpiMotorServicio::periodo('2026-02', 1)['etiqueta']);
        $this->assertSame('2026-02-28', KpiMotorServicio::periodo('2026-02', 1)['hasta']);
        $this->assertSame('T4 2025', KpiMotorServicio::periodoAntes($p, 4)['etiqueta']);
        $this->assertSame('2025-12', Fecha::sumarMesesYm('2026-01', -1));
    }

    public function test_kpi_de_soporte(): void
    {
        $casos = [
            ['ID' => 'C-1', 'Empresa' => 'Affine', 'Creado' => '2026-10-05T08:10:00', 'PrimeraRespuesta' => '2026-10-05T08:30:00', 'LimiteRespuesta' => '2026-10-05T10:10:00',
                'Inicio' => '2026-10-05T08:30:00', 'Resuelto' => '2026-10-05T09:10:00', 'Estado' => 'Cerrado', 'Cerrado' => '2026-10-06T08:00:00', 'Calificacion' => 5, 'Responsable' => 'ana@e.test'],
            ['ID' => 'C-2', 'Empresa' => 'Affine', 'Creado' => '2026-10-06T08:00:00', 'PrimeraRespuesta' => '2026-10-06T11:00:00', 'LimiteRespuesta' => '2026-10-06T10:00:00',
                'Inicio' => '2026-10-06T08:00:00', 'Resuelto' => '2026-10-06T08:05:00', 'Estado' => 'Resuelto', 'Reaperturas' => 0, 'CasoRelacionado' => 'C-1'],
            ['ID' => 'C-3', 'Empresa' => 'Siamo Servicios', 'Creado' => '2026-10-07T08:00:00', 'PrimeraRespuesta' => '2026-10-07T08:00:00', 'LimiteRespuesta' => '',
                'Resuelto' => '2026-10-07T12:00:00', 'Estado' => 'Cerrado', 'Cerrado' => '2026-10-08T08:00:00', 'Reincidente' => 'Sí', 'Reaperturas' => 2],
            ['ID' => 'C-4', 'Empresa' => 'Affine', 'Creado' => '2026-10-08T08:00:00', 'Estado' => 'Nuevo'],
        ];
        $m = $this->motor(['casos' => $casos, 'usuarios' => ['ana@e.test' => ['Nombre' => 'Ana', 'Rol' => 'Admin', 'CostoHora' => 1]], 'reabiertos' => ['C-1' => 1]]);
        $r = $m->calcular('respuesta', '2026-10');
        $this->assertSame([66.67, 2, 3], [$r['valor'], $r['num'], $r['den']], 'C-2 tarde; C-3 sin límite cuenta a tiempo; C-4 sin respuesta no entra');
        $this->assertSame('bad', $r['estado'], 'meta 90, tolerancia 5');
        // solución: C-1 0,67 h → 2/0,67 = 298,51 %; C-2 5 min → piso 15 min → 800 %; C-3 4 h → 50 %
        $s = $m->calcular('solucion', '2026-10');
        $this->assertSame(382.84, $s['valor'], '(298,51 + 800 + 50) / 3');
        $this->assertEqualsCanonicalizing(['Ana', 'Sin técnico asignado'], array_column($s['extra']['tecnicos'], 'tecnico'));
        $this->assertSame([5.0, 1], [$m->calcular('satisfaccion', '2026-10')['valor'], $m->calcular('satisfaccion', '2026-10')['den']]);
        $this->assertSame([66.67, 2], [$m->calcular('reincidencia', '2026-10')['valor'], $m->calcular('reincidencia', '2026-10')['num']], 'C-3 marcado; C-2 ligado a C-1 resuelto 0 días antes');
        $this->assertSame(66.67, $m->calcular('reapertura', '2026-10')['valor'], 'C-1 por comentario «Reabierto:», C-3 por columna');
        $this->assertSame(100.0, $m->calcular('respuesta', '2026-10', 'Siamo Servicios')['valor']);
        $this->assertNull($m->calcular('respuesta', '2026-11')['valor']);
    }

    public function test_kpi_de_proyectos_tareas_y_ahorro(): void
    {
        $proy = [
            ['ID' => 'P-1', 'Empresa' => 'Affine', 'Estado' => 'Completado', 'Cierre' => '2026-10-20', 'Compromiso' => '2026-10-25', 'CompromisoOrig' => '2026-10-15', 'MinutosTarea' => 30, 'VecesMes' => 120],
            ['ID' => 'P-2', 'Empresa' => 'Affine', 'Estado' => 'Completado', 'Cierre' => '2026-11-02', 'Compromiso' => '2026-11-30', 'MinutosTarea' => 60, 'VecesMes' => 3],
        ];
        $tareas = [
            ['ID' => 'T-1', 'ProyectoID' => 'P-1', 'Empresa' => 'Affine', 'Estado' => 'Hecha', 'Cierre' => '2026-10-10', 'Compromiso' => '2026-10-12', 'HorasEst' => 10],
            ['ID' => 'T-2', 'ProyectoID' => 'P-1', 'Empresa' => 'Affine', 'Estado' => 'Hecha', 'Cierre' => '2026-10-15', 'Compromiso' => '2026-10-12', 'HorasEst' => 10],
            ['ID' => 'T-3', 'ProyectoID' => '', 'Empresa' => 'Affine', 'Estado' => 'Hecha', 'Cierre' => '2026-10-15', 'Compromiso' => ''],
        ];
        $m = $this->motor(['proyectos' => $proy, 'tareas' => $tareas]);
        $p = $m->calcular('proyectos_fecha', '2026-11');
        $this->assertSame([50.0, 1, 2], [$p['valor'], $p['num'], $p['den']], 'P-1 contra la fecha ORIGINAL (tarde); P-2 a tiempo');
        $t = $m->calcular('tareas', '2026-10');
        $this->assertSame([50.0, 1, 2, 3], [$t['valor'], $t['num'], $t['den'], $t['extra']['hechas']]);
        $this->assertSame(60.0, $m->calcular('horas_ahorradas', '2026-10')['valor'], 'acumulado: solo P-1 al 31/10');
        $this->assertSame(63.0, $m->calcular('horas_ahorradas', '2026-11')['valor'], '60 + 3');
        $this->assertSame('ok', $m->calcular('horas_ahorradas', '2026-11')['estado'], '> 0 estricto');
    }

    public function test_kpi_de_infraestructura_encuesta_y_presupuesto(): void
    {
        $datos = [
            'mant' => [
                ['ID' => 'MT-1', 'EquipoID' => 'EQ-1', 'Empresa' => 'Affine', 'Programada' => '2026-11-10', 'Hecha' => '2026-11-10'],
                ['ID' => 'MT-2', 'EquipoID' => 'EQ-2', 'Empresa' => 'Affine', 'Programada' => '2026-11-18', 'Hecha' => ''],
            ],
            'inv' => [
                ['ID' => 'EQ-1', 'Empresa' => 'Affine', 'Tipo' => 'Portátil', 'Estado' => 'Activo', 'FechaFactura' => '2019-03-10'],
                ['ID' => 'EQ-2', 'Empresa' => 'Affine', 'Tipo' => 'Equipo de mesa', 'Estado' => 'Activo', 'FechaFactura' => '', 'FechaIngreso' => '2023-05-10'],
                ['ID' => 'EQ-3', 'Empresa' => 'Affine', 'Tipo' => 'Portátil', 'Estado' => 'Activo'],
                ['ID' => 'EQ-4', 'Empresa' => 'Affine', 'Tipo' => 'Servidor', 'Estado' => 'Activo', 'FechaFactura' => '2010-01-01'],
            ],
            'rondas' => [['ID' => 'ER-1', 'Tipo' => 'Normal', 'Ym' => '2026-11', 'Sistemas' => 'SAP;Tri'], ['ID' => 'ER-2', 'Tipo' => 'Prueba', 'Ym' => '2026-10', 'Sistemas' => 'SAP']],
            'respuestas' => [
                ['Ronda' => 'ER-1', 'Empresa' => 'Affine', 'Respondio' => '2026-11-04', 'Calificaciones' => ['SAP' => 5, 'Tri' => 4]],
                ['Ronda' => 'ER-2', 'Empresa' => 'Affine', 'Respondio' => '2026-11-04', 'Calificaciones' => ['SAP' => 1]],
            ],
            'presupuesto' => ['anio' => 2026, 'facturas' => [
                ['Fecha' => '2026-03-10', 'Compania' => 'Affine', 'Categoria' => 'licencias', 'Total' => 500.0, 'Estado' => 'Procesada'],
                ['Fecha' => '2026-03-11', 'Compania' => 'Affine', 'Categoria' => 'Otra', 'Total' => 70.0, 'Estado' => 'Procesada'],
                ['Fecha' => '2026-03-12', 'Compania' => 'Affine', 'Categoria' => '', 'Total' => 999.0, 'Estado' => 'Por revisar'],
            ], 'empresas' => [[
                'empresa' => 'Affine', 'nomina' => ['salarios' => array_fill(0, 12, 1000.0)] + array_fill_keys(['auxilios', 'bonifPrest', 'bonifNoPrest', 'segSocial', 'prestaciones'], PresupuestoServicio::ceros()),
                'gastos' => [['categoria' => 'Licencias', 'meses' => array_fill(0, 12, 100.0)]],
            ]]],
        ];
        $m = $this->motor($datos);
        $this->assertSame([50.0, 1, 2], array_values(array_intersect_key($m->calcular('mantenimiento', '2026-11'), array_flip(['valor', 'num', 'den']))));
        $v = $m->calcular('vida_util', '2026-11');
        $this->assertSame([50.0, 1, 2], [$v['valor'], $v['num'], $v['den']], 'EQ-1 de 7,7 años; EQ-3 sin fecha; el servidor no cuenta');
        $s = $m->calcular('sistemas', '2026-12');
        $this->assertSame(4.5, $s['valor'], 'la ronda con Ym en el 2.º mes del trimestre también cuenta (corrección); la de prueba no');
        // presupuesto: ene-feb gastos presupuestados (antes de la 1.ª factura), mar con facturas: 500 + 70 fuera de presupuesto
        $p = $m->calcular('presupuesto', '2026-03');
        $this->assertSame(3000.0 + 200.0 + 570.0, $p['num']);
        $this->assertSame(13200.0, $p['den']);
        $this->assertSame(28.56, $p['valor']);
        $this->assertSame('warn', $p['estado'], 'avance del año 25 %: hasta 5 puntos por encima');
        $this->assertNull($m->calcular('presupuesto', '2025-12')['valor'], 'otro año');
        $na = $this->motor($datos, ['kpi_noaplica' => 'sistemas:Affine'])->calcular('sistemas', '2026-11', 'Affine');
        $this->assertSame('na', $na['estado']);
    }

    public function test_semaforo_y_metas(): void
    {
        $m = $this->motor([]);
        $def = fn ($id) => KpiCatalogo::def($id);
        $this->assertSame(['ok', 'warn', 'bad'], [$m->estado($def('respuesta'), 90), $m->estado($def('respuesta'), 85), $m->estado($def('respuesta'), 84.9)]);
        $this->assertSame(['ok', 'warn', 'bad'], [$m->estado($def('reincidencia'), 8), $m->estado($def('reincidencia'), 11), $m->estado($def('reincidencia'), 11.1)]);
        $this->assertSame(['ok', 'warn', 'bad'], [$m->estado($def('desviacion'), -15), $m->estado($def('desviacion'), 20), $m->estado($def('desviacion'), -20.5)]);
        $this->assertSame(['ok', 'warn', 'bad'], [$m->estado($def('retorno'), 12), $m->estado($def('retorno'), 24), $m->estado($def('retorno'), 25)]);
        $this->assertSame(['ok', 'bad'], [$m->estado($def('horas_ahorradas'), 0.1), $m->estado($def('horas_ahorradas'), 0)]);
        $this->assertSame('warn', $m->estado($def('presupuesto'), 30, ['avance' => 25]));
        $this->assertSame('none', $m->estado($def('respuesta'), null));
        $this->assertSame('≥ 4,20', $m->meta($def('satisfaccion'))['texto']);
        $this->assertSame('Entre −15 % y +15 %', $m->meta($def('desviacion'))['texto']);
    }

    /* ---------------------------------------------- reglas sueltas e importación */

    public function test_reincidencia_y_eventos(): void
    {
        $r = new ReincidenciaServicio(30);
        $this->assertSame('', $r->motivo(['Creado' => '2026-12-10T08:00:00'], ['ID' => 'C-1', 'Resuelto' => '2026-10-05T09:00:00']), 'más de 30 días');
        $this->assertSame('Ligado al caso C-1 (resuelto 2 días antes)', $r->motivo(['Creado' => '2026-10-07T09:00:00'], ['ID' => 'C-1', 'Resuelto' => '2026-10-05T09:00:00']));
        $this->assertSame(3, ReincidenciaServicio::reaperturas(1, 3));
        $this->assertSame('reapertura', ReincidenciaServicio::eventoDeTexto('Reabierto: sigue fallando'));
        $this->assertSame('asignacion-auto', ReincidenciaServicio::eventoDeTexto('Asignación automática a Ana (menor carga).'));
        $this->assertNull(ReincidenciaServicio::eventoDeTexto('Hola'));
        $g = ReincidenciaServicio::gruposRepetidos(array_fill(0, 3, ['Creado' => '2026-11-20T08:00:00', 'EmailSolicitante' => 'X@e.test', 'Solicitante' => 'X', 'Empresa' => 'Affine', 'Tipo' => 'Soporte']), Fecha::leer('2026-11-27 10:00'), 3);
        $this->assertSame(['Solicitante X', 'Tipo «Soporte» en Affine'], array_column($g, 'etiqueta'));
    }

    public function test_conversion_de_la_importacion(): void
    {
        $cv = new ConversionTi;
        $this->assertSame('2026-10-28 09:15:00', $cv->ts('28/10/2026 09:15'));
        $this->assertSame('2026-10-20 14:00:00', $cv->ts('2026-10-20T14:00:00'));
        $this->assertSame('2019-03-10', $cv->dia(43534.0), 'serial de Excel, época 1899-12-30');
        $this->assertSame('2022-01-01', $cv->dia(2022, true), 'año suelto en el inventario');
        $this->assertNull($cv->ts('mañana'));
        $this->assertSame(['mañana'], $cv->fechasRaras);
        $this->assertSame(1234.5, Texto::numero('1.234,5'));
        $this->assertSame(35000.0, Texto::numero('35.000'));
        $this->assertSame(12.5, Texto::numero('12.5'));
        $this->assertSame(1000.0, ConversionTi::invGb('1 TB'));
        $this->assertSame('Mecánico', ConversionTi::invTipoDisco('500 GB - MECANICO'));
        $this->assertSame(2800000.0, ConversionTi::invDinero('$ 2.380.000 + IVA 420.000'));
        $this->assertSame('Windows 10 Pro', ConversionTi::invSO('MICROSOFT WINDOWS 10 PRO (64 bits)'));
        $this->assertSame('Office 2019', ConversionTi::invOffice('OFFICE HOME 2019'));
        $this->assertSame('1AbcDEFghij_KL', ConversionTi::driveId('https://drive.google.com/file/d/1AbcDEFghij_KL/view?usp=sharing'));
        $this->assertSame('1AbcDEFghij_KL', ConversionTi::driveId('https://drive.google.com/open?id=1AbcDEFghij_KL'));
        $this->assertSame([['nombre' => 'a|b.png', 'url' => 'https://x'], ['nombre' => 'c.txt', 'url' => null]], ConversionTi::adjuntos("a|b.png|https://x\nc.txt\n"));
        $f = $cv->filaForTi004(['Empresa' => 'SIAMO', 'Tipo' => 'PORTATIL', 'Estado' => 'EN REPARACION', 'Marca' => 'hp', 'Usuario' => 'JORGE PEREZ', 'Antivirus' => 'si', 'DiscoGB' => '256 GB - SOLIDO']);
        $this->assertSame(['Siamo Servicios', 'Portátil', 'En reparación', 'HP', 'Jorge Perez', 'Sí', 256.0, 'Sólido'], [$f['Empresa'], $f['Tipo'], $f['Estado'], $f['Marca'], $f['Usuario'], $f['Antivirus'], $f['DiscoGB'], $f['TipoDisco']]);
    }
}

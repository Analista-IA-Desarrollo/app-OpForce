<?php

namespace App\Modulos\Tesoreria\Pruebas;

use App\Modulos\Tesoreria\Backend\Modelos\Carga;
use App\Modulos\Tesoreria\Backend\Modelos\Cuenta;
use App\Modulos\Tesoreria\Backend\Modelos\Fuente;
use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\AuxiliarSap;
use App\Modulos\Tesoreria\Backend\Servicios\ImportadorServicio;
use App\Modulos\Tesoreria\Backend\Servicios\MovimientosServicio;
use App\Modulos\Tesoreria\Backend\Servicios\TableroServicio;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Cálculos del tablero de Tesorería (port de Dataservice.gs) con datos FICTICIOS pequeños.
 * Usa la base local (PostgreSQL) dentro de una transacción que se deshace al terminar.
 */
class TableroTest extends TestCase
{
    use DatabaseTransactions;

    protected function cargaCsv(string $csv, int $anio = 2099, ?string $compania = 'PRUEBA'): Carga
    {
        $ruta = 'financiera/cargas/pruebas/'.uniqid().'.csv';
        Storage::disk('local')->put($ruta, $csv);
        $fuente = Fuente::porClave(AuxiliarSap::CLAVE);
        $carga = Carga::create(['FIFU_ID' => $fuente->FIFU_ID, 'FICA_ANIO' => $anio, 'FICA_COMPANIA' => $compania, 'FICA_ARCHIVO' => $ruta,
            'FICA_NOMBREORIGINAL' => 'prueba.csv', 'FICA_HASH' => hash('sha256', $csv), 'FICA_ESTADO' => 'borrador', 'FICA_CREADOPOR' => 'TEST']);
        $imp = app(ImportadorServicio::class);
        $a = $imp->analizar($carga);
        $carga->forceFill(['FICA_HOJA' => $a['hoja'], 'FICA_FILAENCABEZADO' => $a['fila'], 'FICA_MAPEO' => $a['mapeo']])->save();
        $imp->importar($carga);
        Storage::disk('local')->delete($ruta);

        return $carga->refresh();
    }

    /** Auxiliar ficticio: 2 meses, 2 clientes, 1 fila #N/A y 1 fila sin mes. */
    protected function csv(): string
    {
        $f = [
            ['Cuenta contable', 'Nombre cuenta contable', 'ProyectoSAP', 'Nombre CLIENTE', 'Nombre CONTRATOS', 'Nombre UNIDADES DE NEGOCIO', 'Grupo 1', 'SALDO', 'mes', 'Referencia 1'],
            ['4155', 'Ingreso', 'SIAMO', 'CLIENTE A', 'CONTRATO A1', 'SERVICIOS AGRICOLAS', 'INGRESOS OPERACIONALES', '1000', 'enero', 'R1'],
            ['4155', 'Ingreso', 'SIAMO', 'CLIENTE B', 'CONTRATO B1', 'GENERALES', 'INGRESOS OPERACIONALES', '500', 'enero', 'R2'],
            ['7205', 'Costo', 'SIAMO', 'CLIENTE A', 'CONTRATO A1', 'SERVICIOS AGRICOLAS', 'COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS', '-600', 'enero', ''],
            ['7205', 'Costo', 'GESTION HUMANA', 'CLIENTE B', 'CONTRATO B1', 'GENERALES', 'COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS', '-700', 'enero', ''],
            ['5105', 'Admin', 'SIAMO', '', '', '', 'OPERACIONALES DE ADMINISTRACION', '-100', 'enero', ''],
            ['5205', 'Ventas', 'SIAMO', '', '', '', 'OPERACIONALES DE VENTAS', '-50', 'febrero', ''],
            ['4210', 'Intereses', 'SIAMO', '', '', '', 'INGRESOS NO OPERACIONALES', '30', 'enero', ''],
            ['5305', 'Bancarios', 'SIAMO', '', '', '', 'GASTOS NO OPERACIONALES', '-10', 'enero', ''],
            ['4155', 'Ingreso', 'SIAMO', 'CLIENTE A', 'CONTRATO A1', 'SERVICIOS AGRICOLAS', 'INGRESOS OPERACIONALES', '2.000', 'febrero', ''],
            ['7205', 'Costo', 'SIAMO', 'CLIENTE A', 'CONTRATO A1', 'SERVICIOS AGRICOLAS', 'COSTO DE VENTAS Y DE PRESTACION DE SERVICIOS', '-1.500', 'Febrero ', ''],
            ['9999', 'Cuenta nueva', 'SIAMO', 'CLIENTE A', '', '', '#N/A', '-77', 'febrero', ''],
            ['4155', 'Ingreso sin mes', 'SIAMO', 'CLIENTE B', 'CONTRATO B1', '', 'INGRESOS OPERACIONALES', '40', '', ''],
            ['1105', 'Caja (balance)', '', '', '', '', '', '999', 'enero', ''],
        ];

        return implode("\n", array_map(fn ($r) => implode(';', $r), $f))."\n";
    }

    public function test_importa_y_calcula_el_pyg_mensual_como_el_apps_script(): void
    {
        $carga = $this->cargaCsv($this->csv());
        $this->assertSame('activa', $carga->FICA_ESTADO);
        $this->assertSame(13, $carga->FICA_FILAS);
        $this->assertSame(12, $carga->FICA_FILASUTILES); // la cuenta de caja (sin Grupo 1) no entra
        $this->assertSame([1, 2], $carga->FICA_MESES);
        $adv = implode(' ', $carga->FICA_ADVERTENCIAS);
        $this->assertStringContainsString('sin clasificar', $adv);
        $this->assertStringContainsString('9999', $adv);
        $this->assertStringContainsString('sin mes', $adv);

        $d = app(TableroServicio::class)->calcular($carga);
        [$ene, $feb] = $d['mensual'];
        // enero: ingresos 1500, costo |−1300|, gastos op 100, no op 30−10
        $this->assertEquals([1500, 1300, 200, 100, 120], [$ene['ingresos'], $ene['costo'], $ene['margenBruto'], $ene['gastosOp'], $ene['utilidadNeta']]);
        // febrero: «Febrero » se reconoce; #N/A no suma
        $this->assertEquals([2000, 1500, 500, 50, 450], [$feb['ingresos'], $feb['costo'], $feb['margenBruto'], $feb['gastosOp'], $feb['utilidadNeta']]);
        $this->assertEqualsWithDelta(120 / 1500, $ene['mnPct'], 1e-12);
        $this->assertEquals(3500, $d['total']['ingresos']);

        // Clientes: suman todos los meses (incluida la fila sin mes), costo = costo + admin + ventas del cliente
        $cli = collect($d['clientes'])->keyBy('cliente');
        $this->assertEquals(3000, $cli['CLIENTE A']['ingresos']);
        $this->assertEquals(2100, $cli['CLIENTE A']['costo']);
        $this->assertEquals(540, $cli['CLIENTE B']['ingresos']);
        $this->assertSame('CLIENTE A', $d['clientes'][0]['cliente']);

        // Proyectos: el no operacional (+20) va completo a SIAMO
        $this->assertEquals(3000 + 500 - 600 - 1500 - 100 - 50 + 20, $d['proyectos']['SIAMO']['utilidadNeta']);
        $this->assertEquals(-700, $d['proyectos']['GESTION HUMANA']['margenBruto']);
        $this->assertEquals(0, $d['proyectos']['GESTION HUMANA']['ingresos']);

        // Unidad Servicios Agrícolas
        $this->assertEquals(3000, $d['servAgri']['ingresos']);
        $this->assertEquals(2100, $d['servAgri']['costo']);

        // Proyección: 10 meses faltantes, escenario meta al 10 %
        $this->assertCount(10, $d['proyeccion']['meses']);
        $this->assertEqualsWithDelta(0.10, $d['proyeccion']['meses'][0]['meta']['mn'], 1e-12);
        $this->assertEquals(2500, round($d['proyeccion']['meses'][0]['ingresos'])); // 1500, 2000 → 2500 en marzo

        // Filtro de meses
        $soloEne = app(TableroServicio::class)->calcular($carga, ['desde' => 1, 'hasta' => 1]);
        $this->assertSame(['Enero'], $soloEne['meses']);
        $this->assertEquals(1500, $soloEne['total']['ingresos']);
    }

    public function test_el_plan_de_cuentas_clasifica_el_na_y_reemplaza_la_carga_anterior(): void
    {
        $primera = $this->cargaCsv($this->csv());
        Cuenta::create(['FICU_CUENTA' => '9999', 'FICU_NOMBRE' => 'Cuenta nueva', 'FICU_GRUPO1' => 'OPERACIONALES DE ADMINISTRACION', 'FICU_ACTIVO' => true, 'FICU_CREADOPOR' => 'TEST']);
        $n = app(ImportadorServicio::class)->reclasificar($primera);
        $this->assertSame(1, $n);
        $d = app(TableroServicio::class)->calcular($primera->refresh());
        $this->assertEquals(50 + 77, $d['mensual'][1]['gastosOp']);

        $segunda = $this->cargaCsv($this->csv());
        $this->assertSame('reemplazada', $primera->refresh()->FICA_ESTADO);
        $this->assertSame($segunda->FICA_ID, app(MovimientosServicio::class)->cargaActiva(AuxiliarSap::CLAVE, 2099, 'PRUEBA')->FICA_ID);
        $this->assertSame($primera->FICA_ID, $segunda->anterior()->FICA_ID);
        $this->assertStringContainsString('ya se había cargado', implode(' ', $segunda->FICA_ADVERTENCIAS));
    }

    public function test_conversion_de_numeros_meses_y_regresion(): void
    {
        $this->assertSame(1234567.0, ImportadorServicio::numero('1.234.567'));
        $this->assertSame(-1234.5, ImportadorServicio::numero('-1.234,50'));
        $this->assertSame(0.0, ImportadorServicio::numero('#N/A'));
        $this->assertSame(2.0, ImportadorServicio::numero(2));
        $this->assertSame(9, MovimientosServicio::mesNumero(' Septiembre'));
        $this->assertNull(MovimientosServicio::mesNumero('(Sin dato)'));
        $r = TableroServicio::linreg([10, 20, 30]);
        $this->assertEqualsWithDelta(10, $r['slope'], 1e-9);
        $this->assertEqualsWithDelta(10, $r['intercept'], 1e-9);
        $this->assertArrayHasKey('cliente', app(MovimientosServicio::class)->campos());
    }
}

<?php

namespace Database\Seeders;

use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvial;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;

class TiemposFluvialTableSeeder extends Seeder
{
    use SeederTrait;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Permisos
        $perm = $this->createPermissions(TiempoFluvial::class, 'Tiempos de Fluvial', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ]);

        // Menus
        $menuTop = $this->findMenu('Gestión Operativa');

        $menuFather = $this->createMenu([
            'MENU_LABEL' => 'Transporte Fluvial',
            'MENU_ICON' => 'fas fa-ship',
            'MENU_ORDER' => 1,
        ], $menuTop);

        $this->createMenu([
            'MENU_LABEL' => 'Toma TF',
            'MENU_URL' => 'gestion-operativa/tiemposfluviales/create',
            'MENU_ICON' => 'fas fa-list',
            'MENU_ORDER' => 0,
        ], $menuFather, $perm['create']);

        $this->createMenu([
            'MENU_LABEL' => 'Gestión TF',
            'MENU_URL' => 'gestion-operativa/tiemposfluviales',
            'MENU_ICON' => 'far fa-edit',
            'MENU_ORDER' => 1,
        ], $menuFather, $perm['index']);

        // Selectores
        $this->createSelector('TIFL_EMBARCACION', 'Embarcación', [
            ['E001', 'BUENOS AIRES'],
            ['E002', 'BRISAS'],
            ['E003', 'SAN JOSE'],
            ['E004', 'ARENAL'],
            ['E005', 'SIRENA'],
            ['E006', 'ISABELLA'],
            ['E007', 'BELLA VISTA'],
        ]);
        $this->createSelector('TIFL_RUTA', 'Ruta', [
            ['R001', 'CASA DE TEJAS A INGUITO'],
            ['R002', 'INGUITO A CASA DE TEJA'],
            ['R003', 'CASA DE TEJA A INGUITO'],
            ['R004', 'CASA DE TEJA A SANTA BARBARA - INGUITO'],
            ['R005', 'PASO ARENAL S/BARBARA Y SAN JOSE'],
            ['R006', 'PASO SAN VICENTE Y MINDALA'],
            ['R007', 'PASO INGUITO'],
            ['R008', 'INGUITO-SANTA BARBARA-CASA DE TEJA'],
            ['R009', 'CASA DE TEJA-SANTA BARBARA-INGUITO'],
            ['R010', 'SAN JOSE-SANTA BARBARA-INGUITO'],
            ['R011', 'INGUITO SANTA BARBARA-SAN JOSE'],
            ['R012', 'SAN JOSE-SANTA BARBARA-SAN JOSE'],
        ]);
        $this->createSelector('TIFL_CAUSAL_INDISPONIBILIDAD', 'Causal Indisponibilidad', [
            ['MTTO_CORR', 'MANTENIMIENTO CORRECTIVO'],
            ['MTTO_PREV', 'MANTENIMIENTO PREVENTIVO'],
            ['ORDEN_PUB', 'ORDEN PÚBLICO'],
        ]);

        $this->createSelector('TIFL_CAUSAL_MANTENIMIENTO', 'Causal Mantenimiento', [
            ['C001', 'Mala calidad del combustible'],
            ['C002', 'Deterioro filtro combustible'],
            ['C003', 'Deterioro mangueras de combustible'],
            ['C004', 'Deterioro mangueras de refrigeración'],
            ['C005', 'Deterioro tubería de refrigeración'],
            ['C006', 'Mala lubricación'],
            ['C007', 'Solenoides averiados'],
            ['C008', 'Corto circuito en el sistema eléctrico'],
            ['C009', 'Baja presión de compresión'],
            ['C010', 'Tiempo prematuro de la inyección del combustible'],
            ['C011', 'Baja presión en la inyección y excesiva inyección de combustible'],
            ['C012', 'Fugas en el exterior del motor'],
            ['C013', 'Filtración de agua'],
            ['C014', 'El lubricante se escapa de las cámaras de combustión'],
            ['C015', 'Pérdida de presión de lubricación'],
            ['C016', 'Fuga de refrigerante en el cárter del motor'],
            ['C017', 'Desalineación de las válvulas'],
            ['C018', 'Golpeteo del motor'],
            ['C019', 'Sobrecalentamiento del refrigerante'],
            ['C020', 'Pérdida de potencia'],
            ['C021', 'Sensor de posición del cigüeñal defectuoso'],
            ['C022', 'Bomba de combustible en mal estado'],
            ['C023', 'Depósito de combustible vacío'],
            ['C024', 'Problemas del alternador'],
            ['C025', 'Unidad de control de motor (ECU) defectuosa'],
            ['C026', 'Problemas con el sistema de encendido motor de arranque'],
            ['C027', 'Falla de sensor(es) electrónico(s)'],
            ['C028', 'Control de calibración de relación de combustible (Fuel ratio set)'],
            ['C029', 'Restricción de la entrada de aire de admisión o escape'],
            ['C030', 'Incorrecta operación del equipo'],
            ['C031', 'Exceso de combustible o sobrecarga'],
            ['C032', 'Ajuste de válvulas'],
            ['C033', 'Turbocargador defectuoso'],
            ['C034', 'Fugas de aceite'],
            ['C035', 'Alto nivel de aceite resultado de otros problemas'],
            ['C036', 'Desgaste general del motor debido a horas de operación'],
            ['C037', 'Desgaste de anillos y camisas'],
            ['C038', 'Desgaste de componentes de tren de válvulas'],
            ['C039', 'Temperatura de aire ambiente frío'],
            ['C040', 'Fugas por empaque de culata'],
            ['C041', 'Grietas en culata y/o camisas'],
            ['C042', 'Falla en inyector(es)'],
            ['C043', 'Incorrecto procedimiento de arranque'],
            ['C045', 'Calidad y/o tipo de aceite'],
            ['C046', 'Desgaste de los sellos del turbocargador'],
            ['C047', 'Desgaste de guías de válvula'],
            ['C048', 'Excesiva operación en marcha mínima'],
            ['C049', 'Malfuncionamiento de toberas /inyectores'],
            ['C050', 'Excesiva holgura de válvulas'],
            ['C051', 'Obstrucción en tuberías de agua'],
            ['C052', 'Obstruccion en tuberias de combustible'],
            ['P053', 'No enciende motor'],
            ['P054', 'No da marcha el motor'],
            ['P055', 'Se apaga el motor'],
            ['P056', 'No da propulsion la embarcacion'],
            ['P057', 'Pierde fuerza el motor'],
            ['P059', 'Fugas de combustible'],
            ['P060', 'Fugas de agua'],
            ['P061', 'No carga motor de arranque'],
            ['P062', 'Eje propela en malas condiciones'],
            ['P063', 'Bujes en malas condiciones'],
            ['P064', 'Vibracion en eje'],
            ['P065', 'Vibracion en timon'],
            ['P066', 'Fusible quemado'],
            ['P067', 'Resistencia quemada'],
            ['P068', 'Cables quemados'],
            ['P069', 'Manometros no marcan'],
        ]);

        // Datos de prueba
        if (config('app.env') != 'production') {
            TiempoFluvial::factory()->count(600)
                ->afterMaking(function (TiempoFluvial $tf) {
                    $tf->TIFL_METRICA_ANTERIOR = TiempoFluvial::metricaLast($tf->TIFL_EMBARCACION) ?? 0;
                    $tf->TIFL_METRICA_ACTUAL += $tf->TIFL_METRICA_ANTERIOR;
                    $tf->save();
                })->create();
            $this->command->info(' ...100 TiempoFluvial creados');
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\ParametroGeneral;
use App\Models\Role;
use App\Models\User;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Activos\Backend\Modelos\ActivoGrupo;
use App\Modulos\Activos\Backend\Modelos\ActivoLocacion;
use App\Modulos\Activos\Backend\Modelos\ActivoTraslado;
use App\Modulos\Activos\Backend\Modelos\MantenimientoInsumo;
use App\Modulos\Activos\Backend\Modelos\OrdenCompra;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajo;
use App\Nucleo\Concerns\SeederTrait;
use Illuminate\Database\Seeder;
use Illuminate\Database\UniqueConstraintViolationException;
use Spatie\Permission\Exceptions\RoleAlreadyExists;

class ActivosFijosTableSeeder extends Seeder
{
    use SeederTrait;

    private $rolCompras;

    private $rolAdminCompras;

    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Roles
        try {
            $this->rolCompras = Role::create([
                'name' => 'compras',
                'display_name' => 'Compras',
                'description' => 'Rol para el personal de Compras que tiene una restricción de autorización por tope',
            ]);

            $this->rolAdminCompras = Role::create([
                'name' => 'compras-admin',
                'display_name' => 'Administrador de Compras',
                'description' => 'Rol para el personal de Compras que puede autorizar cualquier compra',
            ]);

            User::where('username', 'admin')->first()->assignRole($this->rolCompras);
            // User::where('username', 'gesthum1')->first()->assignRole($this->rolAdminCompras);
        } catch (RoleAlreadyExists $e) {
            $this->command->warn(' ...'.$e->getMessage());
        }

        // Permisos y menus
        // //TOP
        $orderMenuTop = 0;
        $menuFather = $this->createMenu([
            'MENU_LABEL' => 'Activos Fijos',
            'MENU_ICON' => 'far fa-building',
            'MENU_ORDER' => $orderMenuTop++,
            'MENU_POSITION' => 'TOP',
        ]);

        $orderItem = 0;
        $perm = $this->createPermissions(ActivoGrupo::class, 'Activos Grupos')['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Grupos de Activos',
            'MENU_URL' => 'cnfg-activosfijos/activosgrupos',
            'MENU_ICON' => 'fas fa-layer-group',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $perm);

        $perm = $this->createPermissions(ActivoLocacion::class, 'Activos Locaciones')['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Ubicaciones',
            'MENU_URL' => 'cnfg-activosfijos/activoslocaciones',
            'MENU_ICON' => 'fas fa-globe-americas',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $perm);

        $perm = $this->createPermissions(ActivoFicha::class, 'Activos Fichas')['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Activos',
            'MENU_URL' => 'cnfg-activosfijos/activosfichas',
            'MENU_ICON' => 'fas fa-file-alt',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $perm);

        $perm = $this->createPermissions(OrdenCompra::class, 'Órdenes Compras')['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Órdenes de Compra',
            'MENU_URL' => 'cnfg-activosfijos/ordenescompras',
            'MENU_ICON' => 'far fa-money-bill-alt',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $perm);

        $perm = $this->createPermissions(ActivoTraslado::class, 'Activos Traslados')['index'];
        $this->createMenu([
            'MENU_LABEL' => 'Traslados',
            'MENU_URL' => 'cnfg-activosfijos/activostraslados',
            'MENU_ICON' => 'fas fa-people-carry',
            'MENU_ORDER' => $orderItem++,
        ], $menuFather, $perm);

        $perm = $this->createPermissions(OrdenTrabajo::class, 'Órdenes Trabajos')['index'];
        $perm = $this->createPermissions(MantenimientoInsumo::class, 'Mantenimientos Insumos')['index'];

        // Parámetros
        $params = [
            ['PAGE_DESCRIPCION' => 'ACTIVOS_TIPOENERGIA', 'PAGE_VALOR' => 'ELECTRICA,COMBUSTION,MANUAL,NO APLICA', 'PAGE_OBSERVACIONES' => 'DEFINE LOS TIPOS DE ENERGÍA DE LOS ACTIVOS FIJOS'],
            ['PAGE_DESCRIPCION' => 'ACTIVOS_LINEAS', 'PAGE_VALOR' => 'BODEGA,OFICINAS,RETROEXCAVADORA,MINICARGADOR,VIBROCOMPACTADOR,SALTARIN,NO APLICA', 'PAGE_OBSERVACIONES' => 'DEFINE LAS LÍNEAS DE LOS ACTIVOS FIJOS'],
            ['PAGE_DESCRIPCION' => 'ORDENESCOMPRAS_TOPE', 'PAGE_VALOR' => '2000000', 'PAGE_OBSERVACIONES' => 'DEFINE EL TOPE QUE PUEDE AUTORIZAR UNA PERSONA CON ROL BÁSICO DE COMPRAS'],
        ];
        foreach ($params as $param) {
            try {
                ParametroGeneral::create($param + ['PAGE_CREADOPOR' => 'seed']);
            } catch (UniqueConstraintViolationException $e) {
                $this->command->warn(' ...'.$e->getMessage());
            }
        }

        // Datos de prueba
        if (config('app.env') != 'production') {

            // Grupos
            $activos = [
                ['ACGR_CODIGO' => '01', 'ACGR_DESCRIPCION' => 'INMUEBLES'],
                ['ACGR_CODIGO' => '02', 'ACGR_DESCRIPCION' => 'VEHICULOS'],
                ['ACGR_CODIGO' => '03', 'ACGR_DESCRIPCION' => 'MAQUINARIA AMARILLA'],
                ['ACGR_CODIGO' => '04', 'ACGR_DESCRIPCION' => 'EQUIPOS DE SOLDADURA'],
                ['ACGR_CODIGO' => '05', 'ACGR_DESCRIPCION' => 'EQUIPOS DE TOPOGRAFIA'],
                ['ACGR_CODIGO' => '06', 'ACGR_DESCRIPCION' => 'EQUIPOS DE OBRA CIVIL'],
            ];
            foreach ($activos as $activo) {
                try {
                    ActivoGrupo::create($activo + ['ACGR_CREADOPOR' => 'seeder']);
                } catch (UniqueConstraintViolationException $e) {
                    $this->command->warn(' ...'.$e->getMessage());
                }
            }

            // Localizaciones
            $ubicaciones = [
                ['ACLO_CODIGO' => '01', 'ACLO_DESCRIPCION' => 'OBRA TEST 1', 'CIUD_ID' => 1004],
                ['ACLO_CODIGO' => '22', 'ACLO_DESCRIPCION' => 'OBRA TEST 2', 'CIUD_ID' => 104],
            ];
            foreach ($ubicaciones as $ubicacion) {
                try {
                    ActivoLocacion::create($ubicacion + ['ACLO_CREADOPOR' => 'seeder']);
                } catch (UniqueConstraintViolationException $e) {
                    $this->command->warn(' ...'.$e->getMessage());
                }
            }

            // Activos
            $fichas = [
                [
                    'ACFI_CODIGO' => 'GRU01-0101',
                    'ACFI_SERIAL' => 'ARHS718839847H',
                    'ACFI_DESCRIPCION' => 'ACTIVO DE PRUEBA',
                    'ACFI_MARCA' => 'MARCA TEST',
                    'ACFI_MODELO' => 'GWT 01',
                    'ACFI_FECHACOMPRA' => '2023-10-01',
                    'ACFI_FECHAULTIMOMTTO' => '2023-09-01',
                    'ACFI_FECHASIGUIENTEMTTO' => '2023-12-01',
                    'ACFI_VIDAUTIL' => 5,
                    'ACFI_PESO' => 150,
                    'ACFI_ALTO' => '2M',
                    'ACFI_ANCHO' => '3M',
                    'ACFI_LARGO' => '5M',
                    'ACFI_PRECIOCOMPRA' => 2000000,
                    'ACFI_FECHAGARANTIA' => '2025-01-01',
                    'ACFI_TIEMPOGARANTIA' => 10,
                    'ACFI_FOTO' => null,
                    'ACFI_OBSERVACIONES' => null,
                    'EMPL_ID' => 1,
                    'ACGR_ID' => 1,
                    'PROV_ID' => 1,
                    'ACLO_ID' => 1,
                    'TERC_ID' => 2,
                ],
            ];
            foreach ($fichas as $ficha) {
                ActivoFicha::create($ficha + ['ACFI_CREADOPOR' => 'seeder']);
            }

            // Activo Traslado
            $activosTraslados = [
                [
                    'ACTR_FECHADESDE' => '2023-10-01',
                    'ACTR_FECHAHASTA' => '2023-09-01',
                    'ACTR_FECHADECISION' => null,
                    'ACTR_ESTADO' => null,
                    'ACFI_ID' => 1,
                    'ACLO_ID' => 1,
                    'USER_ID' => 6,
                    'ACTR_ESTADO' => 'EN PROCESO',
                    'ACTR_OBSERVACIONES' => null,
                ],
            ];
            foreach ($activosTraslados as $at) {
                ActivoTraslado::create($at + ['ACTR_CREADOPOR' => 'seeder']);
            }

            // Órdenes
            $ordenTrabajo = [
                [
                    'ORTR_DESCRIPCION' => 'MANTENIMIENTO GENERAL',
                    'ORTR_FECHAESTIMADA' => '2023-12-24',
                    'ORTR_FECHAEJECUCION' => '2023-12-30',
                    'ORTR_ESTADO' => 'CONFIRMADA',
                    'ORTR_ACTA' => null,
                    'ORTR_OBSERVACIONES' => 'REGISTRO DE PRUEBA',
                    'ACFI_ID' => 1,
                    'ORTR_INSUMOSCHECK' => true,
                    'ORTR_FECHARECIBIDO' => '2024-02-08',
                    'ORTR_EXTERNOCHECK' => true,
                    'PROV_ID' => 1,
                    'ORTR_FECHATENTATIVA' => '2024-02-20',
                    'ORTR_NOMBRERECIBE' => 'JUANITO PEREZ',
                    'ORTR_CORREORECIBE' => 'JUANREZ@HOTMAIL.COM',
                ], [
                    'ORTR_DESCRIPCION' => 'MANTENIMIENTO GENERAL 2',
                    'ORTR_FECHAESTIMADA' => '2023-12-24',
                    'ORTR_FECHAEJECUCION' => '2023-12-30',
                    'ORTR_ESTADO' => 'CONFIRMADA',
                    'ORTR_ACTA' => null,
                    'ORTR_OBSERVACIONES' => 'REGISTRO DE PRUEBA',
                    'ACFI_ID' => 1,
                    'ORTR_INSUMOSCHECK' => false,
                    'ORTR_FECHARECIBIDO' => null,
                    'ORTR_EXTERNOCHECK' => false,
                    'PROV_ID' => null,
                    'ORTR_FECHATENTATIVA' => null,
                    'ORTR_NOMBRERECIBE' => null,
                    'ORTR_CORREORECIBE' => null,
                ],
            ];
            foreach ($ordenTrabajo as $orden) {
                OrdenTrabajo::create($orden + ['ORTR_CREADOPOR' => 'seeder']);
            }

            // Órdenes Compra
            $ordenCompra = [
                [
                    'EMPL_ID' => 1,
                    'PROV_ID' => 1,
                    'USER_ID' => 6,
                    'ORTR_ID' => null,
                    'ORCO_VALOR' => 10000,
                    // 'ORCO_FECHAAUTORIZADO' => '2023-12-24',
                ],
            ];
            foreach ($ordenCompra as $orden) {
                OrdenCompra::create($orden + ['ORCO_CREADOPOR' => 'seeder']);
            }

            // Insumos para el Mantenimiento
            $mttoInsumos = [
                [
                    'MAIN_DESCRIPCION' => 'TORNILLOS',
                    'MAIN_MARCA' => 'DATECSA',
                    'MAIN_CANTIDAD' => 50,
                    'MAIN_UNIDADMEDIDA' => 'UND',
                    'ORTR_ID' => 1,
                    'PROV_ID' => 1,
                    'MAIN_VALORUNITARIO' => 200,
                    'MAIN_CANTIDADCOMPRA' => 100,
                    'MAIN_VALORIVA' => 3800,
                    'MAIN_VALORTOTAL' => 23800000,
                    'MAIN_OBSERVACIONES' => 'REGISTRO DE PRUEBA',
                ], [
                    'MAIN_DESCRIPCION' => 'TUERCAS',
                    'MAIN_MARCA' => 'LA PAVA',
                    'MAIN_CANTIDAD' => 100,
                    'MAIN_UNIDADMEDIDA' => 'UND',
                    'ORTR_ID' => 1,
                    'PROV_ID' => 2,
                    'MAIN_VALORUNITARIO' => 400,
                    'MAIN_CANTIDADCOMPRA' => 300,
                    'MAIN_VALORIVA' => 22800,
                    'MAIN_VALORTOTAL' => 142800,
                    'MAIN_OBSERVACIONES' => 'REGISTRO DE PRUEBA',
                ],
            ];
            foreach ($mttoInsumos as $insumo) {
                MantenimientoInsumo::create($insumo + ['MAIN_CREADOPOR' => 'seeder']);
            }
        }

    }
}

<?php

namespace Database\Seeders;

use App\Models\ParametroGeneral;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Agricola\Backend\Modelos\OrdenRecurso;
use App\Modulos\Agricola\Backend\Modelos\OrdenServicio;
use App\Modulos\Agricola\Backend\Modelos\Recurso;
use App\Modulos\Agricola\Backend\Modelos\Servicio;
use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;
use App\Modulos\Facturacion\Backend\Modelos\Tarifa;
use App\Modulos\Personal\Backend\Modelos\Cargo;
use App\Modulos\Personal\Backend\Modelos\TarifaTercero;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\UnidadMedida;
use App\Nucleo\Backend\Modelos\UnidadNegocio;
use App\Nucleo\Backend\Modelos\Zona;
use App\Nucleo\Concerns\SeederTrait;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class AgroSeeder extends Seeder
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
        $permZona = $this->createPermissions(Zona::class, 'zonas', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permUnidad = $this->createPermissions(UnidadMedida::class, 'unidades de medida', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permCargo = $this->createPermissions(Cargo::class, 'cargos', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permUnidadNeg = $this->createPermissions(UnidadNegocio::class, 'unidadesnegocios', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permServicio = $this->createPermissions(Servicio::class, 'servicios', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permRecurso = $this->createPermissions(Recurso::class, 'recursos', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create'],
        ])['index'];
        $permOrdenServicio = $this->createPermissions(OrdenServicio::class, 'ordenesservicios', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create'],
        ])['index'];
        $permOrdenRecurso = $this->createPermissions(OrdenRecurso::class, 'ordenesrecursos', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create'],
        ])['index'];
        $permOrdenAnotacion = $this->createPermissions(OrdenAnotacion::class, 'ordenesanotaciones', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create', 'edit'],
        ])['index'];
        $permTarifa = $this->createPermissions(Tarifa::class, 'tarifas', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create'],
        ])['index'];
        $permApuntamiento = $this->createPermissions(Apuntamiento::class, 'apuntamientos', null, true, [
            'coordlogistico' => 'all',
            'superlogistico' => ['index', 'create'],
        ])['index'];

        // Menus
        $orderMenuLeft = 7;
        $orderItem = 1;

        //  Organizacionales
        $menuFatherOrga = $this->findMenu('Organizacionales');
        $this->createMenu([
            'MENU_LABEL' => 'Cargos',
            'MENU_URL' => 'cnfg-organizacionales/cargos',
            'MENU_ICON' => 'fas fa-id-card',
            'MENU_ORDER' => $orderItem++,
        ], $menuFatherOrga, $permCargo);
        $this->createMenu([
            'MENU_LABEL' => 'Unidades Negocio',
            'MENU_URL' => 'cnfg-organizacionales/unidadesnegocios',
            'MENU_ICON' => 'fas fa-list-ol',
            'MENU_ORDER' => $orderItem++,
        ], $menuFatherOrga, $permUnidadNeg);

        //  Parametrización
        $menuFatherPara = $this->createMenu([
            'MENU_LABEL' => 'Parametrización',
            'MENU_ICON' => 'fas fa-gear',
            'MENU_ORDER' => $orderMenuLeft++,
        ]);
        $this->createMenu([
            'MENU_LABEL' => 'Zonas',
            'MENU_URL' => 'cnfg-parametrizaciones/zonas',
            'MENU_ICON' => 'fas fa-building-wheat',
            'MENU_ORDER' => $orderItem++,
        ], $menuFatherPara, $permZona);
        $this->createMenu([
            'MENU_LABEL' => 'Unidades de Medida',
            'MENU_URL' => 'cnfg-parametrizaciones/unidadesmedida',
            'MENU_ICON' => 'fas fa-ruler',
            'MENU_ORDER' => $orderItem++,
        ], $menuFatherPara, $permUnidad);
        $this->createMenu([
            'MENU_LABEL' => 'Servicios',
            'MENU_URL' => 'cnfg-parametrizaciones/servicios',
            'MENU_ICON' => 'fas fa-users-cog',
            'MENU_ORDER' => $orderItem++,
        ], $menuFatherPara, $permServicio);
        $this->createMenu([
            'MENU_LABEL' => 'Recursos',
            'MENU_URL' => 'cnfg-parametrizaciones/recursos',
            'MENU_ICON' => 'fas fa-people-carry',
            'MENU_ORDER' => $orderItem++,
        ], $menuFatherPara, $permRecurso);
        $this->createMenu([
            'MENU_LABEL' => 'Tarifas',
            'MENU_URL' => 'cnfg-organizacionales/tarifas',
            'MENU_ICON' => 'fas fa-money-check-dollar',
            'MENU_ORDER' => $orderItem++,
        ], $menuFatherPara, $permTarifa);

        //  Negocio
        $menuFatherNego = $this->createMenu([
            'MENU_LABEL' => 'Negocio',
            'MENU_ICON' => 'fas fa-hand-holding-usd',
            'MENU_ORDER' => $orderMenuLeft++,
        ]);
        $this->createMenu([
            'MENU_LABEL' => 'Ordenes de Servicio',
            'MENU_URL' => 'gestion-negocio/ordenesservicios',
            'MENU_ICON' => 'fas fa-briefcase',
            'MENU_ORDER' => $orderItem++,
        ], $menuFatherNego, $permOrdenServicio);
        $this->createMenu([
            'MENU_LABEL' => 'Apuntamientos',
            'MENU_URL' => 'gestion-negocio/apuntamientos',
            'MENU_ICON' => 'fas fa-money-check',
            'MENU_ORDER' => $orderItem++,
        ], $menuFatherNego, $permApuntamiento);

        // Datos para producción

        $this->command->info(' ... Creando parámetros generales...');
        $params = [
            [
                'PAGE_DESCRIPCION' => 'TIPOS_ZONAS',
                'PAGE_VALOR' => 'HACIENDA,FINCA,LOTE,SUERTE',
                'PAGE_OBSERVACIONES' => 'DEFINE EL LISTADO DE POSIBLES TIPOS DE ZONAS',
            ], [
                'PAGE_DESCRIPCION' => 'TIPOS_UNIDADES',
                'PAGE_VALOR' => 'PESO,VOLUMEN,ÁREA,CANTIDAD,HORA,DÍA',
                'PAGE_OBSERVACIONES' => 'DEFINE EL LISTADO DE POSIBLES TIPOS DE ZONAS',
            ],
        ];
        foreach ($params as $param) {
            try {
                ParametroGeneral::create($param + ['PAGE_CREADOPOR' => 'seeder']);
            } catch (\Exception $e) {
                $this->command->warn(' ...'.$e->getMessage());
            }
        }

        if (! UnidadMedida::exists()) {
            $this->command->info(' ... Creando UnidadMedida...');
            $unidades = [
                [
                    'UNME_DESCRIPCION' => 'KILOGRAMO',
                    'UNME_SIGLA' => 'kg',
                    'UNME_TIPO' => 'PESO',
                    'UNME_COLOR' => '#FF5733',
                ], [
                    'UNME_DESCRIPCION' => 'METRO CÚBICO',
                    'UNME_SIGLA' => 'm³',
                    'UNME_TIPO' => 'VOLUMEN',
                    'UNME_COLOR' => '#33FF77',
                ], [
                    'UNME_DESCRIPCION' => 'LITRO',
                    'UNME_SIGLA' => 'L',
                    'UNME_TIPO' => 'VOLUMEN',
                    'UNME_COLOR' => '#3375FF',
                ], [
                    'UNME_DESCRIPCION' => 'METRO CUADRADO',
                    'UNME_SIGLA' => 'm²',
                    'UNME_TIPO' => 'ÁREA',
                    'UNME_COLOR' => '#FF77AA',
                ], [
                    'UNME_DESCRIPCION' => 'UNIDAD',
                    'UNME_SIGLA' => 'u',
                    'UNME_TIPO' => 'CANTIDAD',
                    'UNME_COLOR' => null,
                ], [
                    'UNME_DESCRIPCION' => 'HORA',
                    'UNME_SIGLA' => 'H',
                    'UNME_TIPO' => 'HORA',
                    'UNME_COLOR' => null,
                ], [
                    'UNME_DESCRIPCION' => 'DÍA',
                    'UNME_SIGLA' => 'D',
                    'UNME_TIPO' => 'DÍA',
                    'UNME_COLOR' => null,
                ],
            ];
            foreach ($unidades as $un) {
                UnidadMedida::create($un + ['UNME_CREADOPOR' => 'seeder']);
            }
        }

        if (! UnidadNegocio::exists()) {
            $this->command->info(' ... Creando UnidadNegocio...');
            $unidadesNegocios = [
                [
                    'UNNE_DESCRIPCION' => 'OPERACIÓN LOGÍSTICA',
                    'UNNE_OBSERVACIONES' => 'REGISTRO DE PRUEBA',
                ], [
                    'UNNE_DESCRIPCION' => 'AGRÍCOLA',
                    'UNNE_OBSERVACIONES' => 'REGISTRO DE PRUEBA',
                ], [
                    'UNNE_DESCRIPCION' => 'SERVICIOS GENERALES',
                ],
            ];
            foreach ($unidadesNegocios as $und) {
                try {
                    UnidadNegocio::create($und + ['UNNE_CREADOPOR' => 'seeder']);
                } catch (\Exception $e) {
                    $this->command->warn(' ...'.$e->getMessage());
                }
            }
        }

        // Datos de prueba
        if (config('app.env') != 'production') {

            $this->command->info(' ... Creando zonas de prueba...');
            Zona::factory()->count(500)->create();

            $this->command->info(' ... Creando cargos de prueba...');
            $cargos = [
                [
                    'CARG_DESCRIPCION' => 'GERENTE GENERAL',
                    'CARG_MANEJAPERSONAL' => true,
                    'CARG_COLOR' => '#FF5733',
                    'CARG_OBSERVACIONES' => 'RESPONSABLE DE LA DIRECCIÓN GENERAL DE LA EMPRESA.',
                ], [
                    'CARG_DESCRIPCION' => 'SUPERVISOR DE OPERACIONES',
                    'CARG_MANEJAPERSONAL' => true,
                    'CARG_COLOR' => '#33FF77',
                    'CARG_OBSERVACIONES' => 'ENCARGADO DE SUPERVISAR LAS OPERACIONES DIARIAS Y GESTIONAR EL EQUIPO OPERATIVO.',
                ], [
                    'CARG_DESCRIPCION' => 'ASISTENTE ADMINISTRATIVO',
                    'CARG_MANEJAPERSONAL' => false,
                    'CARG_COLOR' => '#3375FF',
                    'CARG_OBSERVACIONES' => 'REALIZA TAREAS ADMINISTRATIVAS Y DE APOYO A LA GERENCIA.',
                ], [
                    'CARG_DESCRIPCION' => 'JEFE DE PROYECTOS',
                    'CARG_MANEJAPERSONAL' => true,
                    'CARG_COLOR' => '#FF77AA',
                    'CARG_OBSERVACIONES' => 'LIDERA Y COORDINA LOS PROYECTOS EN CURSO.',
                ], [
                    'CARG_DESCRIPCION' => 'TÉCNICO DE SOPORTE',
                    'CARG_MANEJAPERSONAL' => false,
                    'CARG_COLOR' => null,
                    'CARG_OBSERVACIONES' => 'PROVEE SOPORTE TÉCNICO A LOS EMPLEADOS Y SISTEMAS.',
                ], [
                    'CARG_DESCRIPCION' => 'PROVEEDOR XYZ',
                    'CARG_MANEJAPERSONAL' => false,
                    'CARG_COLOR' => null,
                    'CARG_OBSERVACIONES' => 'PROVEEDOR CARGO PRUEBA.',
                ],
            ];
            foreach ($cargos as $crg) {
                try {
                    Cargo::create($crg + ['CARG_CREADOPOR' => 'seeder']);
                } catch (\Exception $e) {
                    $this->command->warn(' ...'.$e->getMessage());
                }
            }

            $this->command->info(' ... Creando terceros de prueba...');
            $terceros = [
                [
                    'TERC_IDENTIFICACION' => '94365213',
                    'TERC_NOMBRE' => 'CAMILO ROJAS',
                    'UNNE_ID' => 1,
                    'CARG_ID' => 2,
                    'email' => 'shinseiki86@gmail.com',
                ],
                [
                    'TERC_IDENTIFICACION' => '1223344',
                    'TERC_NOMBRE' => 'PEPE PEREZ',
                    'CARG_ID' => 2,
                    'UNNE_ID' => 2,
                    'TERC_ACTIVO' => false,
                    'email' => 'shinseiki86@hotmail.com',
                ],
                [
                    'TERC_IDENTIFICACION' => '31254622',
                    'TERC_NOMBRE' => 'DIANA DIAZ',
                    'CARG_ID' => 2,
                    'email' => 'shinseiki86@yahoo.com',
                ],
                [
                    'TERC_IDENTIFICACION' => '31645123',
                    'TERC_NOMBRE' => 'CAROLINA RAMIREZ',
                    'CARG_ID' => 2,
                    'JEFE_ID' => 1,
                    'email' => 'diegoarmandocortes@hotmail.com',
                ],
            ];
            foreach ($terceros as $tercero) {
                try {
                    Tercero::create($tercero + ['TERC_CREADOPOR' => 'seeder']);
                } catch (\Exception $e) {
                    $this->command->warn(' ...'.$e->getMessage());
                }
            }
            Tercero::factory()->count(100)->create();

            $this->command->info(' ... Creando servicios de prueba...');
            $servicios = [
                [
                    'SERV_DESCRIPCION' => 'CORTE DE CAÑA',
                    'SERV_NOMBRECORTO' => 'CORCA',
                    'SERV_COLOR' => 'rgb(0, 0, 255)',
                    'UNNE_ID' => 2,
                    'SERV_OBSERVACIONES' => 'REGISTRO DE PRUEBA',
                ], [
                    'SERV_DESCRIPCION' => 'PINTURA DE FACHADAS',
                    'SERV_NOMBRECORTO' => 'PINFA',
                    'SERV_COLOR' => 'rgb(0, 0, 255)',
                    'UNNE_ID' => 3,
                    'SERV_OBSERVACIONES' => 'REGISTRO DE PRUEBA',
                ], [
                    'SERV_DESCRIPCION' => 'PODA DE ÁRBOL',
                    'SERV_NOMBRECORTO' => 'PODAR',
                    'SERV_COLOR' => 'rgb(0, 0, 255)',
                    'UNNE_ID' => 3,
                    'SERV_OBSERVACIONES' => 'REGISTRO DE PRUEBA',
                ],
            ];
            foreach ($servicios as $srv) {
                try {
                    Servicio::create($srv + ['SERV_CREADOPOR' => 'seeder']);
                } catch (\Exception $e) {
                    $this->command->warn(' ...'.$e->getMessage());
                }
            }

            $this->command->info(' ... Creando recursos de prueba...');
            $recursos = [
                [
                    'RECU_CODIGO' => 'ABC123',
                    'RECU_DESCRIPCION' => 'MANO DE OBRA (HORAS EJECUTADAS)',
                    'RECU_TIPO' => Recurso::TIPOS['MANOOBRA'],
                    'RECU_RENDIMIENTO' => 1,
                    'RECU_TIPOPROPIETARIO' => 'PROPIO',
                    'PROV_ID' => null,
                    'RECU_OBSERVACIONES' => null,
                ], [
                    'RECU_CODIGO' => 'ABC321',
                    'RECU_DESCRIPCION' => 'MANO DE OBRA (CANTIDAD DE PERSONAS)',
                    'RECU_TIPO' => Recurso::TIPOS['MANOOBRA'],
                    'RECU_RENDIMIENTO' => 1.9,
                    'RECU_TIPOPROPIETARIO' => 'PROPIO',
                    'PROV_ID' => null,
                    'RECU_TRANSACCIONAL' => false,
                    'RECU_OBSERVACIONES' => null,
                ], [
                    'RECU_CODIGO' => 'ABC456',
                    'RECU_DESCRIPCION' => 'TRACTOR MEDIANO',
                    'RECU_TIPO' => Recurso::TIPOS['MAQUINARIA'],
                    'RECU_RENDIMIENTO' => 1.25,
                    'RECU_TIPOPROPIETARIO' => 'PROPIO',
                    'PROV_ID' => null,
                    'RECU_OBSERVACIONES' => null,
                ], [
                    'RECU_CODIGO' => 'ABC789',
                    'RECU_DESCRIPCION' => 'TRACTOR GRANDE',
                    'RECU_TIPO' => Recurso::TIPOS['MAQUINARIA'],
                    'RECU_RENDIMIENTO' => 1.55,
                    'RECU_TIPOPROPIETARIO' => 'PROPIO',
                    'PROV_ID' => null,
                    'RECU_OBSERVACIONES' => null,
                ], [
                    'RECU_CODIGO' => 'ABC035',
                    'RECU_DESCRIPCION' => 'GUADAÑA',
                    'RECU_TIPO' => Recurso::TIPOS['MAQUINARIA'],
                    'RECU_RENDIMIENTO' => 2.70,
                    'RECU_TIPOPROPIETARIO' => 'TERCERO',
                    'PROV_ID' => 1,
                    'RECU_OBSERVACIONES' => null,
                ],
            ];
            foreach ($recursos as $rec) {
                try {
                    Recurso::create($rec + ['RECU_CREADOPOR' => 'seeder']);
                } catch (\Exception $e) {
                    $this->command->warn(' ...'.$e->getMessage());
                }
            }

            $this->command->info(' ... Creando tarifas de prueba...');
            $tarifas = [[
                'CARG_ID' => 2,
                'RECU_ID' => 1,
                'UNME_ID' => 4,
                'CLIE_ID' => 1,
                'TARI_UNIDAD' => 1,
                'TARI_VALOREMPLEADO' => 20000,
                'TARI_VALORCOSTO' => 45000,
                'TARI_VALORVENTA' => 85000,
                'TARI_VALORPROVEEDOR' => null,
                'TARI_OBSERVACIONES' => 'TARIFA DE PRUEBA No. 1',
                'ZONA_ID' => Zona::where('CLIE_ID', 1)->inRandomOrder()->first()->getKey(),
                'SERV_ID' => 1,
            ], [
                'CARG_ID' => 2,
                'RECU_ID' => 1,
                'UNME_ID' => 5,
                'CLIE_ID' => 2,
                'TARI_UNIDAD' => 1,
                'TARI_VALOREMPLEADO' => 30000,
                'TARI_VALORCOSTO' => 60000,
                'TARI_VALORVENTA' => 110000,
                'TARI_VALORPROVEEDOR' => null,
                'TARI_OBSERVACIONES' => 'TARIFA DE PRUEBA No. 2',
                'ZONA_ID' => null,
                'SERV_ID' => 1,
            ], [
                'CARG_ID' => null,
                'RECU_ID' => 1,
                'UNME_ID' => 5,
                'CLIE_ID' => 1,
                'TARI_UNIDAD' => 1,
                'TARI_VALOREMPLEADO' => 30000,
                'TARI_VALORCOSTO' => 60000,
                'TARI_VALORVENTA' => 110000,
                'TARI_VALORPROVEEDOR' => 0,
                'TARI_OBSERVACIONES' => 'TARIFA DE PRUEBA No. 3',
                'ZONA_ID' => null,
                'SERV_ID' => 1,
            ], [
                'CARG_ID' => null,
                'RECU_ID' => 5,
                'UNME_ID' => 5,
                'CLIE_ID' => 2,
                'TARI_UNIDAD' => 1,
                'TARI_VALOREMPLEADO' => 0,
                'TARI_VALORCOSTO' => 60000,
                'TARI_VALORVENTA' => 110000,
                'TARI_VALORPROVEEDOR' => 30000,
                'ZONA_ID' => Zona::where('CLIE_ID', 2)->inRandomOrder()->first()->getKey(),
                'SERV_ID' => 1,
            ], [
                'CARG_ID' => null,
                'RECU_ID' => 3,
                'UNME_ID' => 6,
                'CLIE_ID' => 1,
                'TARI_UNIDAD' => 1,
                'TARI_VALOREMPLEADO' => 0,
                'TARI_VALORCOSTO' => 100000,
                'TARI_VALORVENTA' => 110000,
                'TARI_VALORPROVEEDOR' => 10000,
                'ZONA_ID' => null,
                'SERV_ID' => 1,
            ], [
                'CARG_ID' => null,
                'RECU_ID' => 4,
                'UNME_ID' => 6,
                'CLIE_ID' => 1,
                'ZONA_ID' => Zona::where('CLIE_ID', 1)->inRandomOrder()->first()->getKey(),
                'TARI_UNIDAD' => 1,
                'TARI_VALOREMPLEADO' => 0,
                'TARI_VALORCOSTO' => 120000,
                'TARI_VALORVENTA' => 110000,
                'TARI_VALORPROVEEDOR' => 20000,
                'ZONA_ID' => 1,
                'SERV_ID' => 1,
            ], [
                'CARG_ID' => null,
                'RECU_ID' => 4,
                'UNME_ID' => 6,
                'CLIE_ID' => 1,
                'TARI_UNIDAD' => 1,
                'TARI_VALOREMPLEADO' => 0,
                'TARI_VALORCOSTO' => 60000,
                'TARI_VALORVENTA' => 11000,
                'TARI_VALORPROVEEDOR' => 30000,
                'ZONA_ID' => null,
                'SERV_ID' => 1,
            ],
            ];
            foreach ($tarifas as $t) {
                Tarifa::create($t + ['TARI_CREADOPOR' => 'seeder']);
            }

            $this->command->info(' ... Creando Ordenes servicio de prueba...');
            $ordenesServicios = [
                [
                    'ORSE_DESCRIPCION' => 'ORDEN DE SERVICIO DE PRUEBA PARA EL CLIENTE 1',
                    'CLIE_ID' => 1,
                    'CLCO_ID' => ClienteContrato::where('CLIE_ID', 1)->inRandomOrder()->first()->getKey(),
                    'ZONA_ID' => Zona::where('CLIE_ID', 1)->inRandomOrder()->first()->getKey(),
                    'SERV_ID' => 1,
                    'TERC_ID' => 2,
                    'ORSE_FECHASOLICITUD' => Carbon::now(),
                    'ORSE_FECHACUMPLIMIENTO' => Carbon::now()->addDays(10),
                    'ORSE_FECHACIERRE' => null,
                ], [
                    'ORSE_DESCRIPCION' => 'ORDEN DE SERVICIO DE PRUEBA PARA EL CLIENTE 1',
                    'CLIE_ID' => 1,
                    'CLCO_ID' => ClienteContrato::where('CLIE_ID', 1)->inRandomOrder()->first()->getKey(),
                    'ZONA_ID' => Zona::where('CLIE_ID', 1)->inRandomOrder()->first()->getKey(),
                    'SERV_ID' => 1,
                    'TERC_ID' => 3,
                    'ORSE_FECHASOLICITUD' => Carbon::now()->subDays(1),
                    'ORSE_FECHACUMPLIMIENTO' => Carbon::now()->addDays(15),
                    'ORSE_FECHACIERRE' => null,
                ], [
                    'ORSE_DESCRIPCION' => 'ORDEN DE SERVICIO DE PRUEBA PARA EL CLIENTE 1',
                    'CLIE_ID' => 1,
                    'CLCO_ID' => null,
                    'ZONA_ID' => Zona::where('CLIE_ID', 1)->inRandomOrder()->first()->getKey(),
                    'SERV_ID' => 2,
                    'TERC_ID' => 1,
                    'ORSE_FECHASOLICITUD' => Carbon::now()->subDays(1),
                    'ORSE_FECHACUMPLIMIENTO' => Carbon::now()->addDays(15),
                    'ORSE_FECHACIERRE' => null,
                ], [
                    'ORSE_DESCRIPCION' => 'ORDEN DE SERVICIO DE PRUEBA PARA EL CLIENTE 2',
                    'CLIE_ID' => 2,
                    'CLCO_ID' => ClienteContrato::where('CLIE_ID', 2)->inRandomOrder()->first()->getKey(),
                    'ZONA_ID' => Zona::where('CLIE_ID', 2)->inRandomOrder()->first()->getKey(),
                    'SERV_ID' => 1,
                    'TERC_ID' => 3,
                    'ORSE_FECHASOLICITUD' => Carbon::now()->subDays(1),
                    'ORSE_FECHACUMPLIMIENTO' => Carbon::now()->addDays(15),
                    'ORSE_FECHACIERRE' => null,
                ],
            ];
            foreach ($ordenesServicios as $ors) {
                try {
                    OrdenServicio::create($ors + ['ORSE_CREADOPOR' => 'seeder']);
                } catch (\Exception $e) {
                    $this->command->warn(' ...'.$e->getMessage());
                }
            }

            $this->command->info(' ... Creando Ordenes recurso de prueba...');
            $ordenesRecursos = [
                [
                    'ORSE_ID' => 1,
                    'TARI_ID' => 1,
                    'UNME_ID' => 5,
                    'ORRE_CANTIDAD' => 2,
                ], [
                    'ORSE_ID' => 1,
                    'TARI_ID' => 5,
                    'UNME_ID' => 6,
                    'ORRE_CANTIDAD' => 300,
                ], [
                    'ORSE_ID' => 1,
                    'TARI_ID' => 3,
                    'UNME_ID' => 5,
                    'ORRE_CANTIDAD' => 20,
                ], [
                    'ORSE_ID' => 1,
                    'TARI_ID' => 6,
                    'UNME_ID' => 7,
                    'ORRE_CANTIDAD' => 200,
                ], [
                    'ORSE_ID' => 2,
                    'TARI_ID' => 6,
                    'UNME_ID' => 6,
                    'ORRE_CANTIDAD' => 200,
                ], [
                    'ORSE_ID' => 2,
                    'TARI_ID' => 1,
                    'UNME_ID' => 5,
                    'ORRE_CANTIDAD' => 2,
                ], [
                    'ORSE_ID' => 3,
                    'TARI_ID' => 2,
                    'UNME_ID' => 6,
                    'ORRE_CANTIDAD' => 10,
                ], [
                    'ORSE_ID' => 3,
                    'TARI_ID' => 4,
                    'UNME_ID' => 5,
                    'ORRE_CANTIDAD' => 200,
                ], [
                    'ORSE_ID' => 4,
                    'TARI_ID' => 3,
                    'UNME_ID' => 5,
                    'ORRE_CANTIDAD' => 20,
                ], [
                    'ORSE_ID' => 4,
                    'TARI_ID' => 6,
                    'UNME_ID' => 7,
                    'ORRE_CANTIDAD' => 100,
                ],
            ];
            foreach ($ordenesRecursos as $orr) {
                try {
                    OrdenRecurso::create($orr + ['ORRE_CREADOPOR' => 'seeder']);
                } catch (\Exception $e) {
                    $this->command->warn(' ...'.$e->getMessage());
                }
            }

            $this->command->info(' ... Creando 400 Apuntamientos de prueba');
            Apuntamiento::factory()->count(500)
                ->afterMaking(function (Apuntamiento $apunt) {
                    $ordenRecurso = OrdenRecurso::with('ordenservicio', 'apuntamientos', 'tarifa')->inRandomOrder()->first();
                    $tarifa = $ordenRecurso->tarifa;
                    $esMaquina = $tarifa->recurso->RECU_TIPO === 'MAQUINARIA';
                    $esHora = $ordenRecurso->unidadmedida->UNME_SIGLA === 'H';

                    $apunt->ZONA_ID = $ordenRecurso->ordenservicio->ZONA_ID;
                    $apunt->ORRE_ID = $ordenRecurso->getKey();

                    if ($esMaquina) {
                        $metricaAnterior = (int) $ordenRecurso->apuntamientos->max('APUN_METRICAACTUAL') ?? 0;
                        $metricaActual = $metricaAnterior + $apunt->APUN_METRICAACTUAL;
                        $apunt->APUN_METRICAANTERIOR = $metricaAnterior;
                        $apunt->APUN_METRICAACTUAL = $metricaActual;
                    }

                    $apunt->APUN_VALORUNIEMPLEADO = round((int) $tarifa->TARI_VALOREMPLEADO, 0);
                    $apunt->APUN_VALORUNICOSTO = round((int) $tarifa->TARI_VALORCOSTO, 0);
                    $apunt->APUN_VALORUNIVENTA = round((int) $tarifa->TARI_VALORVENTA, 0);

                    if ($esHora) {
                        $apunt->TATE_ID = TarifaTercero::inRandomOrder()->first()->TATE_ID;
                        $apunt->APUN_VALOREMPLEADO = $apunt->tarifatercero->TATE_VALORTOTAL;
                    } else {
                        $apunt->APUN_VALOREMPLEADO = round((int) $apunt->APUN_CANTIDAD * $tarifa->TARI_VALOREMPLEADO, 0);
                    }

                    $apunt->APUN_VALORCOSTO = round((int) $apunt->APUN_CANTIDAD * $tarifa->TARI_VALORCOSTO, 0);
                    $apunt->APUN_VALORVENTA = round((int) $apunt->APUN_CANTIDAD * $tarifa->TARI_VALORVENTA, 0);

                    $apunt->APUN_CREADOPOR = 'seeder';
                    $apunt->save();
                })->create();
        }
    }
}

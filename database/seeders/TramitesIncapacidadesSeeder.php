<?php

namespace Database\Seeders;

use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteCampo;
use App\Modulos\Tramites\Backend\Modelos\TramiteDato;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TramitesIncapacidadesSeeder extends Seeder
{
    public function run()
    {
        DB::transaction(function () {
            $this->command->info(' ... Creando Trámites RADICACIÓN DE INCAPACIDADES...');

            // 1. Creación de trámites principales

            $tramites = [
                [
                    'nombre' => 'RADICACIÓN DE INCAPACIDADES (E.G)',
                    'descripcion' => 'TRÁMITE PARA RADICACIÓN DE INCAPACIDADES POR ENFERMEDAD GENERAL',
                    'area' => 'NÓMINA',
                    'roles' => [1, 2, 4, 6],
                ], [
                    'nombre' => 'RADICACIÓN DE INCAPACIDADES (A.L)',
                    'descripcion' => 'TRÁMITE PARA RADICACIÓN DE INCAPACIDADES POR ACCIDENTES LABORALES',
                    'area' => 'NÓMINA',
                    'roles' => [4, 6],
                ],
            ];

            $tramitesCreados = [];

            foreach ($tramites as $tramiteData) {
                $tramite = Tramite::create([
                    'TRAM_NOMBRE' => $tramiteData['nombre'],
                    'TRAM_DESCRIPCION' => $tramiteData['descripcion'],
                    'TRAM_AREA' => $tramiteData['area'],
                    'TRAM_CREADOPOR' => 'admin',
                ]);

                $tramite->roles()->sync($tramiteData['roles']);
                $tramitesCreados[$tramiteData['nombre']] = $tramite;
            }

            // 2. Creación de fases para cada trámite

            $fasesTramites = [
                // Fases para RADICACIÓN DE INCAPACIDADES (E.G)
                [
                    'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID,
                    'TRFA_ORDEN' => 1,
                    'TRFA_NOMBRE' => 'REPORTE DE INCAPACIDAD',
                    'TRFA_DESCRIPCION' => 'EN ESTA FASE SE DEBE REALIZAR EL REPORTE DE DATOS Y CARGUE DE DOCUMENTOS',
                    'TRFA_REQPREREQUISITO' => 'NO',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE REALIZAR EL DILIGENCIAMIENTO DE DATOS Y LA CARGA DE DOCUMENTOS QUE LO SOPORTAN',
                    'FAPR_ID' => null,
                    'ROLE_ID' => 2,
                    'TRFA_CREADOPOR' => 'admin',
                ], [
                    'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID,
                    'TRFA_ORDEN' => 2,
                    'TRFA_NOMBRE' => 'REVISIÓN Y AUTORIZACIÓN',
                    'TRFA_DESCRIPCION' => 'EN ESTA FASE SE DEBE REALIZAR LA REVISIÓN Y AUTORIZACIÓN PARA PAGO EN NÓMINA',
                    'TRFA_REQPREREQUISITO' => 'SI',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE REALIZAR LA REVISIÓN Y AUTORIZACIÓN PARA PAGO DE LA INCAPACIDAD EN EL PROCESO DE NÓMINA',
                    'FAPR_ID' => 1,
                    'ROLE_ID' => 2,
                    'TRFA_CREADOPOR' => 'admin',
                ], [
                    'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID,
                    'TRFA_ORDEN' => 3,
                    'TRFA_NOMBRE' => 'FASE 3',
                    'TRFA_DESCRIPCION' => 'FASE DE PRUEBA 3',
                    'TRFA_REQPREREQUISITO' => 'SI',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE....',
                    'FAPR_ID' => 1,
                    'ROLE_ID' => null,
                    'TRFA_CREADOPOR' => 'admin',
                ], [
                    'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID,
                    'TRFA_ORDEN' => 4,
                    'TRFA_NOMBRE' => 'FASE 4',
                    'TRFA_DESCRIPCION' => 'FASE DE PRUEBA 4',
                    'TRFA_REQPREREQUISITO' => 'SI',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE....',
                    'FAPR_ID' => 1,
                    'ROLE_ID' => 4,
                    'TRFA_CREADOPOR' => 'admin',
                ], [
                    'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID,
                    'TRFA_ORDEN' => 5,
                    'TRFA_NOMBRE' => 'FASE 5',
                    'TRFA_DESCRIPCION' => 'FASE DE PRUEBA 5',
                    'TRFA_REQPREREQUISITO' => 'SI',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE....',
                    'FAPR_ID' => 1,
                    'ROLE_ID' => null,
                    'TRFA_CREADOPOR' => 'admin',
                ], [
                    'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID,
                    'TRFA_ORDEN' => 6,
                    'TRFA_NOMBRE' => 'FASE 6',
                    'TRFA_DESCRIPCION' => 'FASE DE PRUEBA 6',
                    'TRFA_REQPREREQUISITO' => 'SI',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE....',
                    'FAPR_ID' => 1,
                    'ROLE_ID' => null,
                    'TRFA_CREADOPOR' => 'admin',
                ], [
                    'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID,
                    'TRFA_ORDEN' => 7,
                    'TRFA_NOMBRE' => 'FASE 7',
                    'TRFA_DESCRIPCION' => 'FASE DE PRUEBA 7',
                    'TRFA_REQPREREQUISITO' => 'SI',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE....',
                    'FAPR_ID' => 1,
                    'ROLE_ID' => null,
                    'TRFA_CREADOPOR' => 'admin',
                ], [
                    'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID,
                    'TRFA_ORDEN' => 8,
                    'TRFA_NOMBRE' => 'FASE 8',
                    'TRFA_DESCRIPCION' => 'FASE DE PRUEBA 8',
                    'TRFA_REQPREREQUISITO' => 'SI',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE xxx  xxxx   xxxxxxx....',
                    'FAPR_ID' => 1,
                    'ROLE_ID' => null,
                    'TRFA_CREADOPOR' => 'admin',
                ], [
                    'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID,
                    'TRFA_ORDEN' => 9,
                    'TRFA_NOMBRE' => 'FASE 9',
                    'TRFA_DESCRIPCION' => 'FASE DE PRUEBA 9',
                    'TRFA_REQPREREQUISITO' => 'SI',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE xxx  xxxx   xxxxxxx....',
                    'FAPR_ID' => 1,
                    'ROLE_ID' => null,
                    'TRFA_CREADOPOR' => 'admin',
                ],
                // Fases para RADICACIÓN DE INCAPACIDADES (A.L)
                [
                    'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (A.L)']->TRAM_ID,
                    'TRFA_ORDEN' => 1,
                    'TRFA_NOMBRE' => 'REPORTE DE INCAPACIDAD',
                    'TRFA_DESCRIPCION' => 'EN ESTA FASE SE DEBE REALIZAR EL REPORTE DE DATOS Y CARGUE DE DOCUMENTOS',
                    'TRFA_REQPREREQUISITO' => 'NO',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE REALIZAR EL DILIGENCIAMIENTO DE DATOS Y LA CARGA DE DOCUMENTOS QUE LO SOPORTAN',
                    'FAPR_ID' => null,
                    'ROLE_ID' => null,
                    'TRFA_CREADOPOR' => 'admin',
                ], [
                    'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (A.L)']->TRAM_ID,
                    'TRFA_ORDEN' => 2,
                    'TRFA_NOMBRE' => 'REVISIÓN Y AUTORIZACIÓN',
                    'TRFA_DESCRIPCION' => 'EN ESTA FASE SE DEBE REALIZAR LA REVISIÓN Y AUTORIZACIÓN PARA PAGO EN NÓMINA',
                    'TRFA_REQPREREQUISITO' => 'SI',
                    'TRFA_REQAUTORIZACION' => 'SI',
                    'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE REALIZAR LA REVISIÓN Y AUTORIZACIÓN PARA PAGO DE LA INCAPACIDAD EN EL PROCESO DE NÓMINA',
                    'FAPR_ID' => 1,
                    'ROLE_ID' => null,
                    'TRFA_CREADOPOR' => 'admin',
                ],
            ];

            $fasesCreadas = [];

            foreach ($fasesTramites as $fase) {
                try {
                    $faseCreada = TramiteFase::create($fase);
                    $fasesCreadas[$fase['TRAM_ID']][$fase['TRFA_ORDEN']] = $faseCreada->TRFA_ID;
                } catch (\Exception $e) {
                    $this->command->error('Error creando fase: '.$e->getMessage());
                }
            }

            // 3. Creación de campos para cada fase

            $camposTramites = [
                // Campos para Fase 1 (EG)
                [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][1],
                    'TRCA_NAME' => 'NOMB_EMPLEADO',
                    'TRCA_LABEL' => 'Nombre',
                    'TRCA_DESCRIPTION' => 'Nombre del Empleado',
                    'TRCA_TYPE' => 'text',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 50,
                    'TRCA_ORDER' => 1,
                    'TRCA_ISDATASTATIC' => null,
                    'TRCA_DATASTATIC' => null,
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ], [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][1],
                    'TRCA_NAME' => 'CEDU_EMPLEADO',
                    'TRCA_LABEL' => 'Cédula',
                    'TRCA_DESCRIPTION' => 'Cédula del Empleado',
                    'TRCA_TYPE' => 'number',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 15,
                    'TRCA_ORDER' => 2,
                    'TRCA_ISDATASTATIC' => null,
                    'TRCA_DATASTATIC' => null,
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ], [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][1],
                    'TRCA_NAME' => 'INCA_EMPLEADO',
                    'TRCA_LABEL' => 'Soporte de Incapacidad',
                    'TRCA_DESCRIPTION' => 'Soporte de Incapacidad del Empleado en PDF',
                    'TRCA_TYPE' => 'file',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 0,
                    'TRCA_ORDER' => 3,
                    'TRCA_ISDATASTATIC' => null,
                    'TRCA_DATASTATIC' => null,
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ], [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][1],
                    'TRCA_NAME' => 'CONF_TRANSCRIPCION',
                    'TRCA_LABEL' => '¿Necesita Transcripción?',
                    'TRCA_DESCRIPTION' => 'Indique sí la incapacidad requiere ser transcrita por la entidad',
                    'TRCA_TYPE' => 'select',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 2,
                    'TRCA_ORDER' => 4,
                    'TRCA_ISDATASTATIC' => 'SI',
                    'TRCA_DATASTATIC' => 'NO,SI',
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ],
                // Campos para Fase 2 (EG)
                [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][2],
                    'TRCA_NAME' => 'CONF_AUTORIZACION',
                    'TRCA_LABEL' => '¿Autorizada para pago?',
                    'TRCA_DESCRIPTION' => 'Indique sí la incapacidad fue autorizada para pago en la nómina',
                    'TRCA_TYPE' => 'select',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 2,
                    'TRCA_ORDER' => 1,
                    'TRCA_ISDATASTATIC' => 'SI',
                    'TRCA_DATASTATIC' => 'NO,SI',
                    'TRCA_ISDECISIVE' => 'SI',
                    'TRCA_DECISIVEVALUE' => 'SI',
                    'TRCA_CREADOPOR' => 'admin',
                ], [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][2],
                    'TRCA_NAME' => 'CONF_MOTIVORECHAZO',
                    'TRCA_LABEL' => 'Observaciones',
                    'TRCA_DESCRIPTION' => 'TestArea',
                    'TRCA_TYPE' => 'textarea',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 1000,
                    'TRCA_ORDER' => 2,
                    'TRCA_ISDATASTATIC' => null,
                    'TRCA_DATASTATIC' => null,
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ],
                // Campos para Fase 3 (EG)
                [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][3],
                    'TRCA_NAME' => 'CONF_TEST3',
                    'TRCA_LABEL' => '¿Campo de prueba 3?',
                    'TRCA_DESCRIPTION' => 'Test',
                    'TRCA_TYPE' => 'select',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 2,
                    'TRCA_ORDER' => 4,
                    'TRCA_ISDATASTATIC' => 'SI',
                    'TRCA_DATASTATIC' => 'NO,SI',
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ],
                // Campos para Fase 4 (EG)
                [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][4],
                    'TRCA_NAME' => 'CONF_TEST4',
                    'TRCA_LABEL' => '¿Campo de prueba 4?',
                    'TRCA_DESCRIPTION' => 'Test',
                    'TRCA_TYPE' => 'select',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 2,
                    'TRCA_ORDER' => 4,
                    'TRCA_ISDATASTATIC' => 'SI',
                    'TRCA_DATASTATIC' => 'NO,SI',
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ],
                // Campos para Fase 5 (EG)
                [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][5],
                    'TRCA_NAME' => 'CONF_TEST5',
                    'TRCA_LABEL' => '¿Campo de prueba 5?',
                    'TRCA_DESCRIPTION' => 'Test',
                    'TRCA_TYPE' => 'select',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 2,
                    'TRCA_ORDER' => 4,
                    'TRCA_ISDATASTATIC' => 'SI',
                    'TRCA_DATASTATIC' => 'NO,SI',
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ],
                // Campos para Fase 6 (EG)
                [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][6],
                    'TRCA_NAME' => 'CONF_TEST6',
                    'TRCA_LABEL' => '¿Campo de prueba 6?',
                    'TRCA_DESCRIPTION' => 'Test',
                    'TRCA_TYPE' => 'select',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 2,
                    'TRCA_ORDER' => 1,
                    'TRCA_ISDATASTATIC' => 'SI',
                    'TRCA_DATASTATIC' => 'NO,SI',
                    'TRCA_ISDECISIVE' => 'SI',
                    'TRCA_DECISIVEVALUE' => 'SI',
                    'TRCA_CREADOPOR' => 'admin',
                ], [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][6],
                    'TRCA_NAME' => 'CONF_MOTIVORECHAZO',
                    'TRCA_LABEL' => 'Observaciones',
                    'TRCA_DESCRIPTION' => 'TestArea',
                    'TRCA_TYPE' => 'textarea',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 1000,
                    'TRCA_ORDER' => 2,
                    'TRCA_ISDATASTATIC' => null,
                    'TRCA_DATASTATIC' => null,
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ],
                // Campos para Fase 7 (EG)
                [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][7],
                    'TRCA_NAME' => 'CONF_TEST7',
                    'TRCA_LABEL' => '¿Campo de prueba 7?',
                    'TRCA_DESCRIPTION' => 'Test',
                    'TRCA_TYPE' => 'select',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 6,
                    'TRCA_LENGTH' => 2,
                    'TRCA_ORDER' => 4,
                    'TRCA_ISDATASTATIC' => 'SI',
                    'TRCA_DATASTATIC' => 'NO,SI',
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ],
                // Campos para Fase 8 (EG)
                [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][8],
                    'TRCA_NAME' => 'CONF_TEST81',
                    'TRCA_LABEL' => '¿Campo de prueba 8.1?',
                    'TRCA_DESCRIPTION' => 'Test',
                    'TRCA_TYPE' => 'select',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 4,
                    'TRCA_LENGTH' => 10,
                    'TRCA_ORDER' => 1,
                    'TRCA_ISDATASTATIC' => 'SI',
                    'TRCA_DATASTATIC' => 'TEST 1,TEST 2,TEST 3',
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ], [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][8],
                    'TRCA_NAME' => 'CONF_TEST82',
                    'TRCA_LABEL' => '¿Campo de prueba 8.2?',
                    'TRCA_DESCRIPTION' => 'Test',
                    'TRCA_TYPE' => 'select',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 4,
                    'TRCA_LENGTH' => 10,
                    'TRCA_ORDER' => 2,
                    'TRCA_ISDATASTATIC' => 'SI',
                    'TRCA_DATASTATIC' => 'TEST 1,TEST 2,TEST 3',
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ], [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][8],
                    'TRCA_NAME' => 'CONF_TEST83',
                    'TRCA_LABEL' => '¿Campo de prueba 8.3?',
                    'TRCA_DESCRIPTION' => 'Test',
                    'TRCA_TYPE' => 'select',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 4,
                    'TRCA_LENGTH' => 10,
                    'TRCA_ORDER' => 3,
                    'TRCA_ISDATASTATIC' => 'SI',
                    'TRCA_DATASTATIC' => 'TEST 1,TEST 2,TEST 3',
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ],
                // Campos para Fase 9 (EG)
                [
                    'TRFA_ID' => $fasesCreadas[$tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID][9],
                    'TRCA_NAME' => 'CONF_TEST9',
                    'TRCA_LABEL' => '¿Campo de prueba 9?',
                    'TRCA_DESCRIPTION' => 'Test',
                    'TRCA_TYPE' => 'select',
                    'TRCA_REQUIRED' => 'SI',
                    'TRCA_SIZE' => 4,
                    'TRCA_LENGTH' => 10,
                    'TRCA_ORDER' => 1,
                    'TRCA_ISDATASTATIC' => 'SI',
                    'TRCA_DATASTATIC' => 'TEST 1,TEST 2,TEST 3',
                    'TRCA_ISDECISIVE' => null,
                    'TRCA_DECISIVEVALUE' => null,
                    'TRCA_CREADOPOR' => 'admin',
                ],
            ];

            $camposCreados = [];

            foreach ($camposTramites as $campo) {
                try {
                    $campoCreado = TramiteCampo::create($campo);
                    $camposCreados[$campo['TRFA_ID']][$campo['TRCA_NAME']] = $campoCreado->TRCA_ID;
                } catch (\Exception $e) {
                    $this->command->error('Error creando campo: '.$e->getMessage());
                }
            }

            // 4. Creación de trámites radicados y datos

            $tramiteRadicado = TramiteRadicado::create([
                'TRAM_ID' => $tramitesCreados['RADICACIÓN DE INCAPACIDADES (E.G)']->TRAM_ID,
                'TERC_ID' => 1,
                'TRRA_CREADOPOR' => 'admin',
            ]);

            $datosTramites = [
                [
                    'TRAM_ID' => $tramiteRadicado->TRAM_ID,
                    'TRRA_ID' => $tramiteRadicado->TRRA_ID,
                    'TRFA_ID' => $fasesCreadas[$tramiteRadicado->TRAM_ID][1],
                    'TRCA_ID' => $camposCreados[$fasesCreadas[$tramiteRadicado->TRAM_ID][1]]['NOMB_EMPLEADO'],
                    'TRDA_VALOR' => 'Pepe Perez',
                ], [
                    'TRAM_ID' => $tramiteRadicado->TRAM_ID,
                    'TRRA_ID' => $tramiteRadicado->TRRA_ID,
                    'TRFA_ID' => $fasesCreadas[$tramiteRadicado->TRAM_ID][1],
                    'TRCA_ID' => $camposCreados[$fasesCreadas[$tramiteRadicado->TRAM_ID][1]]['CEDU_EMPLEADO'],
                    'TRDA_VALOR' => '123',
                ], [
                    'TRAM_ID' => $tramiteRadicado->TRAM_ID,
                    'TRRA_ID' => $tramiteRadicado->TRRA_ID,
                    'TRFA_ID' => $fasesCreadas[$tramiteRadicado->TRAM_ID][1],
                    'TRCA_ID' => $camposCreados[$fasesCreadas[$tramiteRadicado->TRAM_ID][1]]['CONF_TRANSCRIPCION'],
                    'TRDA_VALOR' => 'NO',
                ], [
                    'TRAM_ID' => $tramiteRadicado->TRAM_ID,
                    'TRRA_ID' => $tramiteRadicado->TRRA_ID,
                    'TRFA_ID' => $fasesCreadas[$tramiteRadicado->TRAM_ID][1],
                    'TRCA_ID' => $camposCreados[$fasesCreadas[$tramiteRadicado->TRAM_ID][1]]['INCA_EMPLEADO'],
                    'TRDA_VALOR' => 'TramiteR_1_Fase_1_Campo_3.pdf',
                ],
            ];

            foreach ($datosTramites as $dato) {
                try {
                    TramiteDato::create($dato);
                } catch (\Exception $e) {
                    $this->command->error('Error creando dato: '.$e->getMessage());
                }
            }

            // Reporte final
            $this->command->info("\nResumen de la operación:");
            $this->command->table(
                ['Elemento', 'Cantidad'],
                [
                    ['Trámites creados', count($tramitesCreados)],
                    ['Fases creadas', array_sum(array_map('count', $fasesCreadas))],
                    ['Campos creados', array_sum(array_map('count', $camposCreados))],
                    ['Trámites radicados', isset($tramiteRadicado) ? 1 : 0],
                    ['Datos de trámite creados', count($datosTramites)],
                ]
            );

            $this->command->info("\nProceso completado exitosamente!");
        });
    }
}

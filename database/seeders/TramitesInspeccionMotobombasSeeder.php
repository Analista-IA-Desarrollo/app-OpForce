<?php

namespace Database\Seeders;

use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteCampo;
use App\Modulos\Tramites\Backend\Modelos\TramiteDato;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TramitesInspeccionMotobombasSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('Trámite de inspección de motobombas...');

        DB::transaction(function () {
            // 1. Creación del trámite principal
            $tramite = Tramite::create([
                'TRAM_NOMBRE' => 'INSPECCIÓN PREOPERACIONAL MOTOBOMBAS',
                'TRAM_DESCRIPCION' => 'TRÁMITE PARA REGISTRAR LOS CHECKLIST PREOPERACIONALES EN MOTOBOMBAS',
                'TRAM_AREA' => 'SGI',
                'TRAM_CORREOSNOTIFICACION' => 'lider.desarrollo1@siamoservicios.com, diegoarmandocortes@outlook.com, coordinador.sgi@siamoservicios.com',
                'TRAM_CREADOPOR' => 'admin',
            ]);

            $tramite->roles()->sync([1, 2, 4, 6]);

            // 2. Creación de fases
            $fases = [
                [
                    'TRAM_ID' => $tramite->TRAM_ID,
                    'TRFA_ORDEN' => 1,
                    'TRFA_NOMBRE' => 'CHECKLIST PREOPERACIONAL MOTOBOMBAS',
                    'TRFA_DESCRIPCION' => 'REALIZAR EL REPORTE DE DATOS DEL PREOPERACIONAL PARA MOTOBOMBAS',
                    'TRFA_REQPREREQUISITO' => 'NO',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => null,
                    'FAPR_ID' => null,
                    'ROLE_ID' => null,
                    'TRFA_CREADOPOR' => 'admin',
                ],
            ];

            $fasesCreadas = [];
            foreach ($fases as $fase) {
                try {
                    $faseCreada = TramiteFase::create($fase);
                    $fasesCreadas[$fase['TRFA_ORDEN']] = $faseCreada->TRFA_ID;
                } catch (\Exception $e) {
                    $this->command->error('Error creando fase: '.$e->getMessage());
                }
            }

            // 3. Creación de campos
            $camposFases = [
                // Campos de inspección fase 1
                1 => [
                    ['Fecha', 'PRMO_FECHA', 'date', '12 col-md-4 col-lg-3', true, null, null],
                    ['Equipo', 'PRMO_MARCA', 'select', '12 col-md-4 col-lg-3', true, 'MARCA 1,MARCA 2,MARCA N', 'Marca de la motobomba'],
                    ['Equipo', 'PRMO_MODELO', 'select', '12 col-md-4 col-lg-3', true, 'MODELO 1,MODELO 2,MODELO N', 'Modelo de la motobomba'],
                    ['Motor', 'PRMO_MOTOR', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas del motor'],
                    ['Fugas de Aceite', 'PRMO_FUGAS', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', '¿Presenta fugas de aceite?'],
                    ['Sistema Eléctrico', 'PRMO_ELECTRICO', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas del sistema eléctrico'],
                    ['Sistema de Admisión', 'PRMO_ADMISION', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas del sistema de admisión'],
                    ['Sistema de Escape', 'PRMO_ESCAPE', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas del sistema de escape'],
                    ['Nivel de Aceite', 'PRMO_ESCAPE', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Es correcto el nivel de aceite'],
                    ['Exhosto', 'PRMO_EXHOSTO', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Exhosto'],
                    ['Sistema de Inyección', 'PRMO_INYECCION', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas del sistema de inyección'],
                    ['Indicadores (H y T)', 'PRMO_INDICADORES', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Horómetro y Temperatura'],
                    ['Yoyo de Encendido', 'PRMO_INYECCION', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Yoyo de encendido del motor'],
                    ['Bomba', 'PRMO_BOMBA', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas de bomba'],
                    ['Carcasa', 'PRMO_CARCASA', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas de carcasa'],
                    ['Guardas', 'PRMO_GUARDAS', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas de guardas'],
                    ['Acople', 'PRMO_ACOPLE', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas de acoples'],
                    ['Impeller', 'PRMO_IMPELLER', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas de impeller'],
                    ['Manguera de Admisión', 'PRMO_MANGUERAADMI', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas de manguera de admisión'],
                    ['Cheque', 'PRMO_CHEQUE', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas de cheque'],
                    ['Abrazaderas', 'PRMO_ABRAZADERAS', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas de abrazaderas'],
                    ['Manguera de Escape', 'PRMO_MANGUERAESCA', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Condiciones optimas de manguera de escape'],
                    ['Estado General', 'PRMO_GENERAL', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple, NA', 'Estado general de la maquina'],

                    ['Observaciones', 'PRMO_OBSERVACIONES', 'textarea', '12 col-md-12 col-lg-12', false, null, 'Otras observaciones o notas importantes'],
                ],
            ];

            $camposCreados = [];
            foreach ($camposFases as $fase => $campos) {
                foreach ($campos as $index => $campo) {
                    try {
                        $campoCreado = TramiteCampo::create([
                            'TRFA_ID' => $fasesCreadas[$fase],
                            'TRCA_NAME' => $campo[1],
                            'TRCA_LABEL' => $campo[0],
                            'TRCA_DESCRIPTION' => $campo[6],
                            'TRCA_TYPE' => $campo[2],
                            'TRCA_REQUIRED' => $campo[4] ? 'SI' : 'NO',
                            'TRCA_SIZE' => $campo[3],
                            'TRCA_LENGTH' => 50,
                            'TRCA_ORDER' => $index + 1,
                            'TRCA_ISDATASTATIC' => isset($campo[5]) ? 'SI' : null,
                            'TRCA_DATASTATIC' => $campo[5] ?? null,
                            'TRCA_ISDECISIVE' => null,
                            'TRCA_DECISIVEVALUE' => null,
                            'TRCA_CREADOPOR' => 'admin',
                        ]);

                        $camposCreados[$campo[1]] = $campoCreado->TRCA_ID;
                        // $this->command->info("\nCampo detalle: " . print_r($campo));
                    } catch (\Exception $e) {
                        $this->command->error("Error creando campo {$campo[0]}: ".$e->getMessage());
                    }
                }
            }

            // 4. Creación de trámite radicado y datos
            // Pendiente mejorar la creación de datos para tramites radicados, ya que se manejan dos fases.
            $tramRadicados = TramiteRadicado::factory()->count(10)
                ->afterCreating(function (TramiteRadicado $tramRad) use ($camposFases, $tramite, $fasesCreadas, $camposCreados) {
                    if ($tramRad->tramite_finalizado) {
                        // $datos = $this->buildDatos();

                        $camposFase1 = $camposFases[1];

                        foreach ($datos as $index => $valor) {
                            $campoName = $camposFase1[$index][1];
                            try {
                                TramiteDato::create([
                                    'TRAM_ID' => $tramite->TRAM_ID,
                                    'TRRA_ID' => $tramRad->TRRA_ID,
                                    'TRFA_ID' => $fasesCreadas[1],
                                    'TRCA_ID' => $camposCreados[$campoName],
                                    'TRDA_VALOR' => $valor,
                                ]);
                            } catch (\Exception $e) {
                                $this->command->error("Error creando dato para {$campoName}: ".$e->getMessage());
                            }

                            // 'TRRA_FINALIZADO' => $this->faker->boolean(75), // 75% de probabilidad de true
                        }
                    }
                })
                ->create([
                    'TRAM_ID' => $tramite->TRAM_ID,
                ]);

            // Reporte final en tabla
            $this->command->info("\nResumen de la operación:");
            $this->command->table(
                ['Elemento', 'Cantidad'],
                [
                    ['Trámites creados', 1],
                    ['Fases creadas', count($fasesCreadas)],
                    ['Campos creados', count($camposCreados)],
                    ['Trámites radicados', count($tramRadicados)],
                    ['Datos de ejemplo creados', count($tramRadicados) * count($campos)],
                ]
            );

            $this->command->info("\nProceso completado exitosamente!");
        });
    }

    private function buildDatos()
    {
        // Generar datos aleatorios según especificaciones
        $datos = [
            now()->subDays(rand(0, 30))->format('Y-m-d'), // Fecha aleatoria de los últimos 30 días
            'T'.rand(1, 3), // T1, T2 o T3
            rand(1, 10000), // Entero entre 1 y 10000
        ];

        // Generar los 17 campos restantes con 90% de probabilidad de 'OK'
        for ($i = 3; $i < 19; $i++) {
            $random = rand(1, 100);
            $datos[] = ($random <= 70) ? 'OK' : ($random <= 85 ? 'X' : '*');
        }

        return $datos;
    }
}

<?php

namespace Database\Seeders;

use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteCampo;
use App\Modulos\Tramites\Backend\Modelos\TramiteDato;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TramitesInspeccionTractoresSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('Trámite de inspección de tractores...');

        DB::transaction(function () {
            // 1. Creación del trámite principal
            $tramite = Tramite::create([
                'TRAM_NOMBRE' => 'INSPECCIÓN PREOPERACIONAL TRACTORES',
                'TRAM_DESCRIPCION' => 'TRÁMITE PARA REGISTRAR LOS CHECKLIST PREOPERACIONALES EN TRACTORES',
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
                    'TRFA_NOMBRE' => 'CHECKLIST PREOPERACIONAL TRACTORES',
                    'TRFA_DESCRIPCION' => 'REALIZAR EL REPORTE DE DATOS DEL PREOPERACIONAL PARA TRACTORES',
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
                    ['Fecha', 'PRTR_FECHA', 'date', '12 col-md-4 col-lg-3', true, null, null],
                    ['Equipo', 'PRTR_EQUIPO', 'select', '12 col-md-4 col-lg-3', true, 'MASSEY FERGUSON 2640,CASE FARMALL 130A,MASSEY FERGUSON 7180,TRACTOR 6,JOHN DEERE 5705,TRACTOR 5', null],
                    ['Horómetro', 'PRTR_HOROMETRO', 'text', '12 col-md-4 col-lg-3', true, null, null],
                    ['Zona Geográfica', 'PRTR_ZONA', 'select', '12 col-md-4 col-lg-3', true, 'CAUCA', null],
                    ['Condiciones de Salud', 'PRTR_SALUD', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', '¿Esta en condiciones de salud y descanso para usar el vehículo (sin malestar, mareos, fiebre, sueño u otros síntomas)?'],
                    ['Documentos', 'PRTR_DOCUMENTOS', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', '¿Cuenta con todos los documentos del equipo?'],
                    ['Luces', 'PRTR_LUCES', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', '¿Es bueno el estado general de las luces?'],
                    ['Espejos', 'PRTR_LUCES', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', '¿Es bueno el estado general de los espejos centrales y laterales?'],
                    ['Pito y Alarma', 'PRTR_PITOALARMA', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', '¿Funciona el pito y la alarma?'],
                    ['Frenos', 'PRTR_FRENOS', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', '¿Funciona el freno de servicio y el freno de emergencia?'],
                    ['Silla', 'PRTR_SILLA', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', '¿La silla está en buenas condiciones?'],
                    ['Limpieza', 'PRTR_LIMPIEZA', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', 'Condiciones de limpieza general'],
                    ['Botiquín', 'PRTR_BOTIQUIN', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', 'Condiciones correctas del botiquín'],
                    ['Botiquín Vencido', 'PRTR_BOTIQUINVEN', 'select', '12 col-md-4 col-lg-3', true, 'Cumple, No Cumple', '¿El botiquín está vencido?'],
                    ['Sistema Hidráulico', 'PRTR_HIDRAULICO', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', 'Condiciones correctas del sistema hidráulico'],
                    ['Sistema Mecánico', 'PRTR_MECANICO', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', 'Condiciones correctas del sistema mecánico'],
                    ['Llantes y Rines', 'PRTR_LLANTAS', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', 'Condiciones correctas de llantas y rines'],
                    ['Fugas', 'PRTR_FUGAS', 'select', '12 col-md-4 col-lg-3', true, 'Cumple,No Cumple', 'Tiene fugas de refrigerante y/o en el motor'],
                    ['Enganche', 'PRTR_ENGANCHE', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', 'Condiciones correctas del sistema de enganche'],
                    ['Carrocería', 'PRTR_CAROCERIA', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', 'Condiciones correctas de la carrocería'],
                    ['Herramienta', 'PRTR_HERAMIENTA', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', '¿Tiene caja de herramienta básica?'],
                    ['Señalización (Conos)', 'PRTR_SENALIZACION', 'select', '12 col-md-4 col-lg-3', true, 'OK,X', '¿Tiene conos?'],

                    ['Observaciones', 'PRTR_OBSERVACIONES', 'textarea', '12 col-md-12 col-lg-12', false, null, 'Otras observaciones o notas importantes'],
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

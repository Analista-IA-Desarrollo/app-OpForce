<?php

namespace Database\Seeders;

use App\Modulos\Tramites\Backend\Modelos\Tramite;
use App\Modulos\Tramites\Backend\Modelos\TramiteCampo;
use App\Modulos\Tramites\Backend\Modelos\TramiteDato;
use App\Modulos\Tramites\Backend\Modelos\TramiteFase;
use App\Modulos\Tramites\Backend\Modelos\TramiteRadicado;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class TramitesInspeccionMontacargasSeeder extends Seeder
{
    public function run()
    {
        $this->command->info('Trámite de inspección de montacargas...');

        DB::transaction(function () {
            // 1. Creación del trámite principal
            $tramite = Tramite::create([
                'TRAM_NOMBRE' => 'PROCESO DE INSPECCIÓN PREOPERACIONAL MONTACARGAS',
                'TRAM_DESCRIPCION' => 'TRÁMITE PARA REGISTRAR LOS CHECKLIST PREOPERACIONALES EN MONTACARGAS',
                'TRAM_AREA' => 'SGI',
                'TRAM_CORREOSNOTIFICACION' => 'lider.desarrollo1@siamoservicios.com, diegoarmandocortes@outlook.com',
                'TRAM_CREADOPOR' => 'admin',
            ]);

            $tramite->roles()->sync([1, 2, 4, 6]);

            // 2. Creación de fases
            $fases = [
                [
                    'TRAM_ID' => $tramite->TRAM_ID,
                    'TRFA_ORDEN' => 1,
                    'TRFA_NOMBRE' => 'CHECKLIST PREOPERACIONAL MONTACARGAS',
                    'TRFA_DESCRIPCION' => 'EN ESTA FASE SE DEBE REALIZAR EL REPORTE DE DATOS DEL PREOPERACIONAL PARA MONTACARGAS',
                    'TRFA_REQPREREQUISITO' => 'NO',
                    'TRFA_REQAUTORIZACION' => 'NO',
                    'TRFA_OBSERVACIONES' => null,
                    'FAPR_ID' => null,
                    'ROLE_ID' => null,
                    'TRFA_CREADOPOR' => 'admin',
                ], [
                    'TRAM_ID' => $tramite->TRAM_ID,
                    'TRFA_ORDEN' => 2,
                    'TRFA_NOMBRE' => 'REVISIÓN AL FINALIZAR TURNO',
                    'TRFA_DESCRIPCION' => 'FASE DE CIERRE DE TURNO',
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
                    ['Fecha', 'PREO_FECHA', 'date', '12 col-md-4 col-lg-3', true, null],
                    ['Montacarga', 'MONTACARGA', 'select', '12 col-md-4 col-lg-3', true, 'KVZ380,VBT689,YMU520,VCN450'],
                    ['Turno', 'TURN_EMPLEADO', 'select', '12 col-md-4 col-lg-3', true, 'T1,T2,T3'],
                    ['Horómetro Inicial', 'HOROMETROINICIO', 'number', '12 col-md-4 col-lg-3', true, null],
                    ['Acrílico Superior', 'PREO_ACRILICO', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Extintor contra incendios', 'PREO_EXTINTOR', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Pito / Claxon', 'PREO_PITO', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Luces', 'PREO_LUCES', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Freno de pie y de mano', 'PREO_FRENO', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Interruptor de seguridad', 'PREO_INTERRUPTOR', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Ruedas', 'PREO_RUEDAS', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Alarma de reversa', 'PREO_ALARMAREV', 'select', '12 col-md-4 col-lg-3', true,  'OK,X'],
                    ['Mástil y extensión', 'PREO_MASTIL', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Estado de Horquillas', 'PREO_HORQUILLAS', 'select', '12 col-md-4 col-lg-3', true,  'OK,X'],
                    ['Nivel de combustible', 'PREO_FUENTECOMBUS', 'select', '12 col-md-4 col-lg-3', true,  'OK,X'],
                    ['Sistema de dirección', 'PREO_SISTEMADIR', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Fugas de Fluidos', 'PREO_FUGAGAS', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Fuga de Gas', 'PREO_FUGAGAS', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Cinturón de seguridad', 'PREO_CINTURONSEG', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Espejos Retrovisores', 'PREO_ESPEJOS', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Estado de Limpieza y pintura', 'PREO_LIMPIEZAPINTU', 'select', '12 col-md-4 col-lg-3', true, 'OK,X'],
                    ['Observaciones', 'PREO_OBSERVACIONESINICIO', 'textarea', '12 col-md-12 col-lg-12', false, null],
                ],
                // Campos de cierre fase 2
                2 => [
                    ['Horómetro Final', 'PREO_HOROMETROFIN', 'number', '12 col-md-4 col-lg-3', true, null],
                    ['Observaciones Técnicas de MTTO', 'PREO_OBSERVACIONESFIN', 'textarea', '12 col-md-8 col-lg-9', false, null],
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
                            'TRCA_DESCRIPTION' => null,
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
                        $datos = $this->buildDatos();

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

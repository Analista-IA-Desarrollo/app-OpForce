<?php

namespace Database\Seeders;

use App\Modulos\Tramites\Backend\Modelos\Tramite;

class TramitesSeederIncapacidadAccLab extends TramitesSeederBase
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Trámite
        $tram = Tramite::create([
            'TRAM_NOMBRE' => 'INCAPACIDAD POR ACCIDENTE LABORAL',
            'TRAM_DESCRIPCION' => 'RADICAR INCAPACIDADES QUE TIENEN COMO CONTINGENCIA LOS ACCIDENTES LABORALES',
            'TRAM_AREA' => 'SEGURIDAD SOCIAL',
            'TRAM_CREADOPOR' => 'admin',
        ]);
        $tram->roles()->sync([3, 4]);
        $this->tramite = $tram;

        $this->fases = [
            [
                'ROLE_ID' => 4,
                'TRFA_NOMBRE' => 'ENVÍO DE INFORMACIÓN',
                'TRFA_DESCRIPCION' => 'SE APORTAN TODOS LOS DATOS DE LA INCAPACIDAD Y LOS SOPORTES REQUERIDOS',
                'TRFA_REQPREREQUISITO' => 'NO',
                'FAPR_ID' => null,
                'TRFA_REQAUTORIZACION' => 'NO',
                'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE DEBE APORTAR TODA LA DOCUMENTACIÓN REQUERIDA Y LOS DATOS DE LA INCAPACIDAD POR ACCIDENTE LABORAL',
                'campos' => [
                    [
                        'TRCA_LABEL' => 'Cédula',
                        'TRCA_NAME' => 'CEDU_EMPLEADO',
                        'TRCA_DESCRIPTION' => 'Cédula del Empleado',
                        'TRCA_TYPE' => 'number',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 15,
                    ], [
                        'TRCA_LABEL' => 'Nombre Completo',
                        'TRCA_NAME' => 'NOMB_EMPLEADO',
                        'TRCA_DESCRIPTION' => 'Nombre del Empleado',
                        'TRCA_TYPE' => 'text',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 50,
                    ], [
                        'TRCA_LABEL' => 'Contingencia',
                        'TRCA_NAME' => 'INCA_CONTINGENCIA',
                        'TRCA_DESCRIPTION' => 'Contingencia de la Incapacidad',
                        'TRCA_TYPE' => 'select',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 30,
                        'TRCA_ISDATASTATIC' => 'SI',
                        'TRCA_DATASTATIC' => 'ACCIDENTE LABORAL',
                    ],
                    // Agrega aquí más campos si es necesario
                ],
            ], [
                'ROLE_ID' => 3,
                'TRFA_NOMBRE' => 'REVISIÓN DE DOCUMENTOS',
                'TRFA_DESCRIPCION' => 'SE APORTAN TODOS LOS DATOS DE LA INCAPACIDAD Y LOS SOPORTES REQUERIDOS, SE EMITE AUTORIZACIÓN O RECHAZO PARA PAGO',
                'TRFA_REQPREREQUISITO' => 'SI',
                'FAPR_ID' => 'ENVÍO DE INFORMACIÓN',
                'TRFA_REQAUTORIZACION' => 'SI',
                'autorizador' => ['TERC_ID' => 1],
                'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE REVISAN LOS DATOS Y SOPORTES DE LA INCAPACIDAD, PARA EMITIR UNA APROBACIÓN O RECHAZO DE LA MISMA',
                'campos' => [
                    [
                        'TRCA_LABEL' => '¿Autorizada para pago?',
                        'TRCA_NAME' => 'INCA_AUTORIZACION',
                        'TRCA_DESCRIPTION' => 'Indique sí la incapacidad fue autorizada para pago en la nómina',
                        'TRCA_TYPE' => 'select',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 2,
                        'TRCA_ISDECISIVE' => 'SI',
                        'TRCA_DECISIVEVALUE' => 'SI',
                        'TRCA_ISDATASTATIC' => 'SI',
                        'TRCA_DATASTATIC' => 'NO,SI',
                    ], [
                        'TRCA_LABEL' => 'Notas de la Revisión',
                        'TRCA_NAME' => 'INCA_NOTAS',
                        'TRCA_DESCRIPTION' => 'Notas de la revisión realizada para el proceso de pago de la incapacidad',
                        'TRCA_TYPE' => 'textarea',
                        'TRCA_REQUIRED' => 'NO',
                        'TRCA_SIZE' => 12,
                        'TRCA_LENGTH' => 30,
                    ],
                    // Agrega aquí más campos si es necesario
                ],
            ], [
                'ROLE_ID' => 3,
                'TRFA_NOMBRE' => 'RADICACIÓN DE COBRO A ENTIDAD',
                'TRFA_DESCRIPCION' => 'SE APORTAN TODOS LOS DATOS Y SOPORTES NECESARIOS PARA LA RADICACIÓN DE COBRO ANTE LA ENTIDAD',
                'TRFA_REQPREREQUISITO' => 'SI',
                'FAPR_ID' => 'REVISIÓN DE DOCUMENTOS',
                'TRFA_REQAUTORIZACION' => 'SI',
                'autorizador' => ['TERC_ID' => 1],
                'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE REVISAN LOS DATOS Y SOPORTES DE LA INCAPACIDAD, PARA EMITIR UNA APROBACIÓN O RECHAZO DE LA MISMA',
                'campos' => [
                    [
                        'TRCA_LABEL' => 'Número de Carga',
                        'TRCA_NAME' => 'INCA_NUMEROCARGA',
                        'TRCA_DESCRIPTION' => 'Número de carga ante la entidad (número de radicado)',
                        'TRCA_TYPE' => 'text',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 50,
                    ], [
                        'TRCA_LABEL' => '¿Radicada para Pago?',
                        'TRCA_NAME' => 'INCA_RADICADAARL',
                        'TRCA_DESCRIPTION' => 'Indique sí la incapacidad se encuentra radicada ante la ARL para pago',
                        'TRCA_TYPE' => 'select',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 2,
                        'TRCA_ISDECISIVE' => 'SI',
                        'TRCA_DECISIVEVALUE' => 'SI',
                        'TRCA_ISDATASTATIC' => 'SI',
                        'TRCA_DATASTATIC' => 'NO,SI',
                    ],
                    // Agrega aquí más campos si es necesario
                ],
            ], [
                'ROLE_ID' => 3,
                'TRFA_NOMBRE' => 'CONCILIACIÓN DE RECOBRO',
                'TRFA_DESCRIPCION' => 'SE APORTAN TODOS LOS DATOS Y SOPORTES PARA DEJAR TRAZABILIDAD DEL PAGO REALIZADO POR LA ENTIDAD A NOMBRE DEL EMPLEADO POR LA INCAPACIDAD GENERADA ANTERIORMENTE',
                'TRFA_REQPREREQUISITO' => 'SI',
                'FAPR_ID' => 'RADICACIÓN DE COBRO A ENTIDAD',
                'TRFA_REQAUTORIZACION' => 'SI',
                'autorizador' => ['TERC_ID' => 1],
                'TRFA_OBSERVACIONES' => 'EN ESTA FASE SE INGRESAN LOS DATOS NECESARIOS PARA INDICAR LA CONCILIACIÓN DE RECOBRO HACÍA LA ENTIDAD',
                'campos' => [
                    [
                        'TRCA_LABEL' => 'Fecha de Pago',
                        'TRCA_NAME' => 'INCA_FECHAPAGO',
                        'TRCA_DESCRIPTION' => 'Fecha final de la incapacidad',
                        'TRCA_TYPE' => 'date',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 10,
                    ],
                    // Agrega aquí más campos si es necesario
                ],
            ],
        ];

        parent::run();
    }
}

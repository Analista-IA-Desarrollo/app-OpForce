<?php

namespace Database\Seeders;

use App\Modulos\Tramites\Backend\Modelos\Tramite;

class TramitesSeederAnticipoCensantia extends TramitesSeederBase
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
            'TRAM_NOMBRE' => 'ANTICIPO DE CESANTÍAS',
            'TRAM_DESCRIPCION' => 'SOLICITUD DE ANTICIPO DE CESANTÍAS',
            'TRAM_AREA' => 'NÓMINA',
            'TRAM_CREADOPOR' => 'admin',
        ]);
        $tram->roles()->sync([3, 4]);
        $this->tramite = $tram;

        $this->fases = [
            [
                'ROLE_ID' => 4,
                'TRFA_NOMBRE' => 'ENVÍO DE DOCUMENTACIÓN',
                'TRFA_DESCRIPCION' => 'EL EMPLEADO DEBE CARGAR TODOS LOS DOCUMENTOS REQUERIDOS PARA EL ANTICIPO DE CESANTÍAS',
                'TRFA_REQPREREQUISITO' => 'NO',
                'FAPR_ID' => null,
                'TRFA_REQAUTORIZACION' => 'NO',
                'TRFA_ANSDIAS' => 8,
                'TRFA_OBSERVACIONES' => null,
                'campos' => [
                    [
                        'TRCA_LABEL' => 'Motivo de anticipo',
                        'TRCA_NAME' => 'ANCE_MOTIVO',
                        'TRCA_DESCRIPTION' => 'Define el motivo por el cual se requiere el anticipo de las censantías',
                        'TRCA_TYPE' => 'select',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 2,
                        'TRCA_ORDER' => 1,
                        'TRCA_ISDATASTATIC' => 'SI',
                        'TRCA_DATASTATIC' => 'Compra de Vivienda,Mejoras y/o Reparaciones de Vivienda',
                    ], [
                        'TRCA_LABEL' => 'Escritura Pública',
                        'TRCA_NAME' => 'ANCE_ESCRITURA_PUBLICA',
                        'TRCA_DESCRIPTION' => 'Soporte de Escritura Pública de la propiedad en PDF',
                        'TRCA_TYPE' => 'file',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 0,
                        'TRCA_ORDER' => 2,
                    ], [
                        'TRCA_LABEL' => 'Contrato de mejora locativa',
                        'TRCA_NAME' => 'ANCE_CONTRATO_MEJORA',
                        'TRCA_DESCRIPTION' => 'Soporte Contrato mejora en PDF. Solo requerido si la solicitud es para mejora o reparación locativa',
                        'TRCA_TYPE' => 'file',
                        'TRCA_REQUIRED' => 'NO',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 0,
                        'TRCA_ORDER' => 3,
                    ], [
                        'TRCA_LABEL' => 'Fecha esperada de pago',
                        'TRCA_NAME' => 'ANCE_FECHAPAGO',
                        'TRCA_DESCRIPTION' => '',
                        'TRCA_TYPE' => 'date',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 10,
                        'TRCA_ORDER' => 4,
                    ], [
                        'TRCA_LABEL' => 'Notas',
                        'TRCA_NAME' => 'ANCE_NOTAS_EMPLEADO',
                        'TRCA_DESCRIPTION' => 'Notas adicionales que el empleado considere relevantes para la solicitud.',
                        'TRCA_TYPE' => 'textarea',
                        'TRCA_REQUIRED' => 'NO',
                        'TRCA_SIZE' => 12,
                        'TRCA_LENGTH' => 300,
                        'TRCA_ORDER' => 5,
                    ],
                ],
            ], [
                'ROLE_ID' => 3,
                'TRFA_NOMBRE' => 'REVISIÓN DE DOCUMENTACIÓN',
                'TRFA_DESCRIPCION' => 'REVISIÓN DE DOCUMENTACIÓN POR PARTE DE GESTIÓN HUMANA',
                'TRFA_REQPREREQUISITO' => 'SI',
                'FAPR_ID' => 'ENVÍO DE DOCUMENTACIÓN',
                'TRFA_REQAUTORIZACION' => 'NO',
                'TRFA_ANSDIAS' => 8,
                'TRFA_OBSERVACIONES' => 'SI LA DOCUMENTACIÓN NO SE ENCUENTRA COMPLETA, SE RECHAZA PARA QUE EL EMPLEADO VUELVA A CARGAR LOS DATOS',
                'campos' => [
                    [
                        'TRCA_LABEL' => '¿Solicitud aprobada?',
                        'TRCA_NAME' => 'ANCE_DOC_APROBADO',
                        'TRCA_DESCRIPTION' => 'Define si los datos y documentos entregados por el empleado son aprobados para continuar',
                        'TRCA_TYPE' => 'select',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 2,
                        'TRCA_ISDECISIVE' => 'SI',
                        'TRCA_DECISIVEVALUE' => 'SI',
                        'TRCA_ISDATASTATIC' => 'SI',
                        'TRCA_DATASTATIC' => 'NO,SI',
                    ], [
                        'TRCA_LABEL' => 'Notas',
                        'TRCA_NAME' => 'ANCE_NOTAS_REVISION',
                        'TRCA_DESCRIPTION' => 'En caso de rechazo, se debe documentar el motivo (documentación pendiente o incorrecta)',
                        'TRCA_TYPE' => 'textarea',
                        'TRCA_REQUIRED' => 'NO',
                        'TRCA_SIZE' => 12,
                        'TRCA_LENGTH' => 300,
                    ],
                ],
            ], [
                'ROLE_ID' => 3,
                'TRFA_NOMBRE' => 'DATOS DE CIERRE',
                'TRFA_DESCRIPCION' => 'FINALIZACIÓN DEL TRÁMITE DONDE SE DOCUMENTA SI FUE APROBADO',
                'TRFA_REQPREREQUISITO' => 'SI',
                'FAPR_ID' => 'REVISIÓN DE DOCUMENTACIÓN',
                'TRFA_REQAUTORIZACION' => 'NO',
                'TRFA_ANSDIAS' => 8,
                'TRFA_OBSERVACIONES' => null,
                'campos' => [
                    [
                        'TRCA_NAME' => 'ANCE_FECHACIERRE',
                        'TRCA_LABEL' => 'Fecha de cierre',
                        'TRCA_DESCRIPTION' => '',
                        'TRCA_TYPE' => 'date',
                        'TRCA_REQUIRED' => 'SI',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 10,
                    ], [
                        'TRCA_LABEL' => 'Soporte de pago',
                        'TRCA_NAME' => 'ANCE_SOPORTE_PAGO',
                        'TRCA_DESCRIPTION' => '',
                        'TRCA_TYPE' => 'file',
                        'TRCA_REQUIRED' => 'NO',
                        'TRCA_SIZE' => 6,
                        'TRCA_LENGTH' => 0,
                    ], [
                        'TRCA_NAME' => 'ANCE_OBSERVACIONES_PAGO',
                        'TRCA_LABEL' => 'Observaciones',
                        'TRCA_DESCRIPTION' => '',
                        'TRCA_TYPE' => 'textarea',
                        'TRCA_REQUIRED' => 'NO',
                        'TRCA_SIZE' => 12,
                        'TRCA_LENGTH' => 300,
                    ],
                ],
            ],
        ];

        parent::run();
    }
}

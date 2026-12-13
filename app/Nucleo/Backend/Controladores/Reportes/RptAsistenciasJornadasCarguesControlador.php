<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Cargues\Backend\Modelos\CcAsistenciaJornadaCargue;
use Carbon\Carbon;

class RptAsistenciasJornadasCarguesControlador extends ReporteControlador
{
    private function getQueryAsistencias()
    {
        return CcAsistenciaJornadaCargue::query()
            ->leftJoin(
                'CC_PLANTAS as P',
                'P.PLNT_ID',
                '=',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.PLNT_ID'
            )
            ->leftJoin(
                'TERCEROS as T',
                'T.TERC_ID',
                '=',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.TERC_ID'
            )
            ->select([
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_ID as ID',
                'P.PLNT_NOMBRE as PLANTA',
                'T.TERC_NOMBRE as PERSONAL_ASIGNADO',

                \DB::raw("
                    CASE
                        WHEN \"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_TIPO_PERSONAL\" = 'AUXILIAR'
                            THEN 'Auxiliar'
                        WHEN \"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_TIPO_PERSONAL\" = 'ADMINISTRATIVO'
                            THEN 'Supervisor'
                        ELSE COALESCE(\"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_TIPO_PERSONAL\", '—')
                    END AS \"TIPO_PERSONAL\"
                "),
                \DB::raw("
                    CASE
                        WHEN \"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_TIPO_JORNADA\" = 'OPERATIVO'
                            THEN 'Operativo'
                        WHEN \"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_TIPO_JORNADA\" = 'ADMINISTRATIVO'
                            THEN 'Supervisor'
                        ELSE COALESCE(\"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_TIPO_JORNADA\", '—')
                    END AS \"TIPO_JORNADA\"
                "),

                \DB::raw("
                CASE
                    WHEN \"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_DIA_DESCANSO\" = true
                    THEN 'Sí'
                    ELSE 'No'
                END AS \"DIA_DESCANSO_PROGRAMADO\"
            "),
                \DB::raw("
                CASE
                    WHEN \"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_GRUPO\" = 'G1'
                        THEN 'Grupo 1'
                    WHEN \"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_GRUPO\" = 'G2'
                        THEN 'Grupo 2'
                    ELSE '—'
                END AS \"GRUPO\"
            "),
                \DB::raw("
                CASE
                    WHEN \"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_TIPO_JORNADA\" = 'ADMINISTRATIVO'
                         AND EXTRACT(ISODOW FROM \"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_FECHA\") = 6
                        THEN '0h (Supervisor - Sábado, todo es extra)'
                    WHEN \"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_TIPO_JORNADA\" = 'ADMINISTRATIVO'
                        THEN '9h pagadas / 10h permanencia (Supervisor L-V)'
                    WHEN \"CC_ASISTENCIAS_JORNADAS_CARGUES\".\"CASI_DIA_DESCANSO\" = true
                        THEN '8.4h pagadas / 9.4h permanencia (Auxiliar con Descanso)'
                    ELSE '7h pagadas / 8h permanencia (Auxiliar)'
                END AS \"UMBRAL\"
            "),
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_FECHA as FECHA',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_HORAENTRADA as HORA_ENTRADA',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_HORASALIDA as HORA_SALIDA',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_HORASTRABAJADAS as HORAS_TRABAJADAS',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_HORASEXTRAS as HORAS_EXTRAS',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_HORASEXTRASDIURNAS as EXTRA_DIURNA',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_HORASEXTRASNOCTURNAS as EXTRA_NOCTURNA',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_ESTADO as ESTADO',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_OBSERVACIONES as OBSERVACIONES',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_CREADOPOR as CREADO',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_FECHACREADO as FECHA_CREADO',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_MODIFICADOPOR as MODIFICADO_POR',
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_FECHAMODIFICADO as FECHA_MODIFICADO',
            ]);
    }

    public function asistenciasJornadasCargues($columnChart, $columnType)
    {
        $query = $this->getQueryAsistencias();

        if (! empty($this->data['fchaDesde'])) {
            $query->whereDate(
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_FECHA',
                '>=',
                Carbon::parse($this->data['fchaDesde'])
            );
        }

        if (! empty($this->data['fchaHasta'])) {
            $query->whereDate(
                'CC_ASISTENCIAS_JORNADAS_CARGUES.CASI_FECHA',
                '<=',
                Carbon::parse($this->data['fchaHasta'])
            );
        }

        return $this->buildJson($query, $columnChart);
    }
}

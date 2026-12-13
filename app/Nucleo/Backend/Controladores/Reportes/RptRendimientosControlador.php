<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Agricola\Backend\Modelos\OrdenRecurso;
use App\Modulos\Agricola\Backend\Modelos\OrdenServicio;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Proveedor;
use Carbon\Carbon;

class RptRendimientosControlador extends ReporteControlador
{
    private $sqlIndicadorRendimiento = '
    COALESCE(
                    ROUND(
                      AVG(
                        (
                          "APUNTAMIENTOS"."APUN_CANTIDAD"::NUMERIC
                          /
                          (
                            EXTRACT(
                              EPOCH FROM
                                ("APUNTAMIENTOS"."APUN_FECHAHASTA"
                                 - "APUNTAMIENTOS"."APUN_FECHADESDE")
                            ) / 3600
                          )::NUMERIC
                          /
                          "APUNTAMIENTOS"."APUN_UNIDADRENDIMIENTOHIST"::NUMERIC
                          * 100
                        )
                      )
                      FILTER (
                        WHERE "APUNTAMIENTOS"."APUN_UNIDADRENDIMIENTOHIST" IS NOT NULL
                          AND "APUNTAMIENTOS"."APUN_UNIDADRENDIMIENTOHIST" <> 0
                      )
                    , 2)
                  , 0)
                  AS "INDICADOR_RENDIMIENTO"
    ';

    private function getQuery()
    {

        $TERC_NOMBRECOMPLETO = expression_concat(Tercero::COL_NOMBRE_COMPLETO, 'EMPLEADO', 'terc');
        $PROV_NOMBRECOMPLETO = expression_concat(Proveedor::COL_NOMBRE_COMPLETO, 'PROVEEDOR', 'prov');

        $query = Apuntamiento::join('ORDENESRECURSOS as orre', 'orre.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('ORDENESSERVICIOS as orse', 'orse.ORSE_ID', '=', 'orre.ORSE_ID')
            ->join('TARIFAS as tar', 'tar.TARI_ID', '=', 'orre.TARI_ID')
            ->join('RECURSOS as rec', 'rec.RECU_ID', '=', 'tar.RECU_ID')
            ->join('UNIDADES_MEDIDA as unm', 'unm.UNME_ID', '=', 'tar.UNME_ID')
            ->join('CLIENTES as cli', 'cli.CLIE_ID', '=', 'tar.CLIE_ID')
            ->leftJoin('CLIENTESCONTRATOS as clc', 'clc.CLCO_ID', '=', 'orse.CLCO_ID')
            ->join('SERVICIOS as ser', 'ser.SERV_ID', '=', 'orse.SERV_ID')
            ->join('ZONAS as zon', 'zon.ZONA_ID', '=', 'APUNTAMIENTOS.ZONA_ID')
            ->leftJoin('TERCEROS as terc', 'terc.TERC_ID', '=', 'APUNTAMIENTOS.TERC_ID')
            ->leftJoin('PROVEEDORES as prov', 'prov.PROV_ID', '=', 'APUNTAMIENTOS.PROV_ID')
            ->leftJoin('PREFACTURAS as pfa', function ($join) {
                $join->on('pfa.PRFA_ID', '=', 'APUNTAMIENTOS.PRFA_ID')
                    ->whereNull('pfa.PRFA_FECHAELIMINADO');
            })
            ->leftJoin('PREFACTURAS_LOTES as pfl', 'pfl.PFLO_ID', '=', 'pfa.PFLO_ID')
            ->leftJoin('TARIFASTERCEROS as tat', 'tat.TATE_ID', '=', 'APUNTAMIENTOS.TATE_ID')
            ->select([
                'APUNTAMIENTOS.APUN_ID AS APUN_ID',
                'orse.ORSE_DESCRIPCION AS OS_DESCRIPCION',
                'orse.ORSE_ID AS OS_CODIGO',
                'ser.SERV_DESCRIPCION AS SERVICIO',
                'cli.CLIE_RAZONSOCIAL AS CLIENTE_RAZONSOCIAL',
                'cli.CLIE_NOMBRECOMERCIAL AS CLIENTE_NOMBRECOMERCIAL',
                'clc.CLCO_CODIGO AS CONTRATO',
                'zon.ZONA_DESCRIPCION AS ZONA_APUNTAMIENTO',
                'zon.ZONA_TIPO AS ZONA_TIPO',
                'rec.RECU_ID AS RECURSO_CODIGO',
                'rec.RECU_TIPO AS RECURSO_TIPO',
                'rec.RECU_DESCRIPCION AS RECURSO_DESCRIPCION',
                'unm.UNME_SIGLA AS UNIDAD_MEDIDA',
                'unm.UNME_DESCRIPCION AS UNDMEDIDA_DESCRIPCION',
                'terc.TERC_IDENTIFICACION AS CEDULA_EMPLEADO',
                'terc.TERC_NOMBRE AS NOMBRE_EMPLEADO',
                'prov.PROV_NIT AS NIT_PROVEEDOR',
                'prov.PROV_RAZONSOCIAL AS RAZONSOCIAL_PROVEEDOR',
                'APUN_FECHADESDE AS HORA_DESDE',
                'APUN_FECHAHASTA AS HORA_HASTA',
                'APUN_FECHA AS FECHA_APUNTAMIENTO',
                \DB::raw('CASE 
                    WHEN EXTRACT(WEEK FROM "APUN_FECHA") = 53 THEN 52 
                    ELSE EXTRACT(WEEK FROM "APUN_FECHA") 
                END AS "NUM_SEMANA"'),
                'APUN_CANTIDAD AS CANTIDAD',
                'APUN_VALORUNICOSTO AS VALOR_UNI_COSTO',
                'APUN_VALORCOSTO AS VALOR_COSTO',
                'APUN_VALORUNIEMPLEADO AS VALOR_UNI_EMPLEADO',
                'APUN_VALOREMPLEADO AS VALOR_EMPLEADO_O_PROVEEDOR',
                'APUN_VALORUNIVENTA AS VALOR_UNI_VENTA',
                'APUN_VALORVENTA AS VALOR_VENTA',
                'APUN_METRICAANTERIOR AS HOROMETRO_ODOMETRO_ANTERIOR',
                'APUN_METRICAACTUAL AS HOROMETRO_ODOMETRO_FINAL',
                'tat.TATE_TIPOJORNADA AS TESPECIAL_JORNADA',
                'tat.TATE_UNIDADES AS TESPECIAL_UNIDADES',
                'tat.TATE_VALORTOTAL AS TESPECIAL_VALORTOTAL',
                'pfl.PFLO_FECHADESDE AS LOTE_FECHADESDE',
                'pfl.PFLO_FECHAHASTA AS LOTE_FECHAHASTA',
                \DB::raw('CASE 
                        WHEN pfa."PRFA_FECHAELIMINADO" IS NOT NULL THEN \'Cancelado\'
                        WHEN pfa."PRFA_FECHAACEPTACION" IS NOT NULL THEN \'Prefacturado\'
                        WHEN pfa."PRFA_FECHAPREFACTURADO" IS NOT NULL THEN \'Pendiente Aceptación de Cliente\'
                        WHEN pfa."PRFA_ID" IS NOT NULL THEN \'Iniciado sin Enviar a Cliente\'
                        ELSE \'Sin Prefactura\'
                    END AS "ESTADO_PREFACTURA"'),
                'pfa.PRFA_CODIGO AS CODIGO_PREFACTURA',
                'pfa.PRFA_FECHAACEPTACION AS FECHA_ACEPTACION_PREFACTURA',
                'APUN_UNIDADRENDIMIENTOHIST AS RENDIMIENTO_ESTANDAR',
                \DB::raw('CASE 
                    WHEN rec."RECU_TIPO" = \'MAQUINARIA\' THEN 
                        ROUND((COALESCE("APUN_METRICAACTUAL", 0) - COALESCE("APUN_METRICAANTERIOR", 0))::NUMERIC, 2)
                    ELSE 
                        ROUND((EXTRACT(EPOCH FROM ("APUN_FECHAHASTA" - "APUN_FECHADESDE")) / 3600)::NUMERIC, 2)
                END AS "HORAS_LABOR"'),
                \DB::raw('ROUND("APUN_CANTIDAD"::NUMERIC / (((EXTRACT(EPOCH FROM ("APUN_FECHAHASTA" - "APUN_FECHADESDE")) / 3600))::NUMERIC), 2) AS "CANTIDAD_REAL_POR_HORA"'),
                \DB::raw('CASE
                    WHEN "APUNTAMIENTOS"."APUN_UNIDADRENDIMIENTOHIST" IS NULL
                      OR "APUNTAMIENTOS"."APUN_UNIDADRENDIMIENTOHIST" = 0
                    THEN 0
                    ELSE
                    ROUND((ROUND("APUN_CANTIDAD"::NUMERIC / (((EXTRACT(EPOCH FROM ("APUN_FECHAHASTA" - "APUN_FECHADESDE")) / 3600))::NUMERIC), 2) / "APUN_UNIDADRENDIMIENTOHIST"::NUMERIC) * 100, 2)
                    END
                    AS "INDICADOR_RENDIMIENTO"'),
                \DB::raw('CASE
                    WHEN "APUNTAMIENTOS"."APUN_UNIDADRENDIMIENTOHIST" IS NULL
                      OR "APUNTAMIENTOS"."APUN_UNIDADRENDIMIENTOHIST" = 0
                    THEN \'No cuenta para el promedio\'
                    ELSE
                    \'Si cuenta para el promedio\'
                    END
                    AS "INDICADOR_NOTA"'),
                \DB::raw('EXTRACT(YEAR FROM "APUNTAMIENTOS"."APUN_FECHA")::INT AS "AÑO"'),
                \DB::raw('EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA")::INT AS "MES"'),
                'APUN_OBSERVACIONES AS OBSERVACIONES',
                'APUN_FECHACREADO AS FECHA_CREADO',
                'APUN_CREADOPOR AS CREADO_POR',
            ])
            ->orderBy('APUN_ID', 'DESC');

        $user = \Auth::guard('web')->user();
        $hasRoleSuper = $user->hasRole(['superagricola', 'superfluvial', 'superlogistico']);
        if ($hasRoleSuper) {
            $query = $query->where('APUN_CREADOPOR', $user->name);
        }

        return $query;
    }

    private function getQueryOrdenesServicio()
    {
        $query = OrdenServicio::join('CLIENTES', 'CLIENTES.CLIE_ID', '=', 'ORDENESSERVICIOS.CLIE_ID')
            ->leftJoin('CLIENTESCONTRATOS', 'CLIENTESCONTRATOS.CLCO_ID', '=', 'ORDENESSERVICIOS.CLCO_ID')
            ->join('SERVICIOS', 'SERVICIOS.SERV_ID', '=', 'ORDENESSERVICIOS.SERV_ID')
            ->join('ZONAS', 'ZONAS.ZONA_ID', '=', 'ORDENESSERVICIOS.ZONA_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'ORDENESSERVICIOS.TERC_ID')
            ->select([
                'ORDENESSERVICIOS.ORSE_ID AS OS_CODIGO',
                'ORDENESSERVICIOS.ORSE_DESCRIPCION AS OS_DESCRIPCION',
                'CLIENTES.CLIE_RAZONSOCIAL AS CLIENTE_RAZONSOCIAL',
                'CLIENTESCONTRATOS.CLCO_CODIGO AS CONTRATO',
                'ZONAS.ZONA_DESCRIPCION AS ZONA',
                'SERVICIOS.SERV_DESCRIPCION AS SERVICIO',
                'TERCEROS.TERC_NOMBRE AS NOMBRE_EMPLEADO',
                'ORDENESSERVICIOS.ORSE_FECHASOLICITUD AS FECHA_SOLICITUD',
                'ORDENESSERVICIOS.ORSE_FECHACUMPLIMIENTO AS FECHA_CUMPLIMIENTO',
                'ORDENESSERVICIOS.ORSE_FECHACIERRE AS FECHA_CIERRE',
                'ORDENESSERVICIOS.ORSE_CREADOPOR AS CREADO_POR',
                'ORDENESSERVICIOS.ORSE_FECHACREADO AS FECHA_CREADO',
                \DB::raw("(
                    SELECT 
                        CASE 
                            WHEN COUNT(*) = 0 THEN '0%'
                            ELSE ROUND(SUM(resource_progress)::NUMERIC, 2)::text || '%'
                        END
                    FROM (
                         SELECT DISTINCT r.\"ORRE_ID\",
                             CASE 
                                 WHEN r.\"ORRE_CANTIDAD\" = 0 THEN 0 
                                 ELSE (
                                     (COALESCE(
                                         (SELECT SUM(a.\"APUN_CANTIDAD\") 
                                          FROM \"APUNTAMIENTOS\" a 
                                          WHERE a.\"ORRE_ID\" = r.\"ORRE_ID\"
                                          AND a.\"APUN_FECHAELIMINADO\" IS NULL
                                         ), 0)
                                     ) / r.\"ORRE_CANTIDAD\") * 100
                             END AS resource_progress
                         FROM \"ORDENESRECURSOS\" r
                         WHERE r.\"ORSE_ID\" = \"ORDENESSERVICIOS\".\"ORSE_ID\"
                         GROUP BY r.\"ORRE_ID\", r.\"ORRE_CANTIDAD\"
                    ) AS sub
                ) AS \"OS_AVANCE\""),
            ])->distinct();

        $user = \Auth::guard('web')->user();
        $hasRoleSuper = $user->hasRole(['superagricola', 'superfluvial', 'superlogistico']);
        if ($hasRoleSuper) {
            $query = $query->where('ORSE_CREADOPOR', $user->username);
        }

        return $query;
    }

    private function getQueryIndicadorEficiencia()
    {
        $query = Apuntamiento::join('ORDENESRECURSOS as orre', 'orre.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('ORDENESSERVICIOS as orse', 'orse.ORSE_ID', '=', 'orre.ORSE_ID')
            ->join('TARIFAS as tar', 'tar.TARI_ID', '=', 'orre.TARI_ID')
            ->join('RECURSOS as rec', 'rec.RECU_ID', '=', 'tar.RECU_ID')
            ->select([
                \DB::raw('EXTRACT(YEAR FROM "APUNTAMIENTOS"."APUN_FECHA")::INT AS "AÑO"'),
                \DB::raw('EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA")::INT AS "MES"'),
                'rec.RECU_TIPO AS RECURSO_TIPO',
                \DB::raw($this->sqlIndicadorRendimiento),
            ])
            ->groupBy(\DB::raw('EXTRACT(YEAR FROM "APUNTAMIENTOS"."APUN_FECHA")'))
            ->groupBy(\DB::raw('EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA")'))
            ->groupBy('RECU_TIPO')
            ->orderBy('AÑO', 'DESC')
            ->orderBy('MES', 'DESC');

        return $query;
    }

    private function getQueryIndicadorEficienciaEmpleado()
    {
        $query = Apuntamiento::join('ORDENESRECURSOS as orre', 'orre.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('ORDENESSERVICIOS as orse', 'orse.ORSE_ID', '=', 'orre.ORSE_ID')
            ->join('TARIFAS as tar', 'tar.TARI_ID', '=', 'orre.TARI_ID')
            ->join('RECURSOS as rec', 'rec.RECU_ID', '=', 'tar.RECU_ID')
            ->leftJoin('TERCEROS as terc', 'terc.TERC_ID', '=', 'APUNTAMIENTOS.TERC_ID')
            ->leftJoin('PROVEEDORES as prov', 'prov.PROV_ID', '=', 'APUNTAMIENTOS.PROV_ID')
            ->select([
                \DB::raw('EXTRACT(YEAR FROM "APUNTAMIENTOS"."APUN_FECHA")::INT AS "AÑO"'),
                \DB::raw('EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA")::INT AS "MES"'),
                'rec.RECU_TIPO AS RECURSO_TIPO',
                'terc.TERC_IDENTIFICACION AS CEDULA_EMPLEADO',
                'terc.TERC_NOMBRE AS NOMBRE_EMPLEADO',
                'prov.PROV_NIT AS NIT_PROVEEDOR',
                'prov.PROV_RAZONSOCIAL AS RAZONSOCIAL_PROVEEDOR',
                \DB::raw($this->sqlIndicadorRendimiento),
            ])
            ->groupBy(\DB::raw('EXTRACT(YEAR FROM "APUNTAMIENTOS"."APUN_FECHA")'))
            ->groupBy(\DB::raw('EXTRACT(MONTH FROM "APUNTAMIENTOS"."APUN_FECHA")'))
            ->groupBy('RECU_TIPO')
            ->groupBy('CEDULA_EMPLEADO')
            ->groupBy('NOMBRE_EMPLEADO')
            ->groupBy('NIT_PROVEEDOR')
            ->groupBy('RAZONSOCIAL_PROVEEDOR')
            ->orderBy('AÑO', 'DESC')
            ->orderBy('MES', 'DESC');

        $user = \Auth::guard('web')->user();
        $hasRoleSuper = $user->hasRole(['superagricola', 'superfluvial', 'superlogistico']);
        if ($hasRoleSuper) {
            $query = $query->where('APUN_CREADOPOR', $user->name);
        }

        return $query;
    }

    private function getQueryOrdenesServicioRecurso()
    {
        $query = OrdenRecurso::leftJoin('ORDENESSERVICIOS', 'ORDENESSERVICIOS.ORSE_ID', '=', 'ORDENESRECURSOS.ORSE_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->join('RECURSOS', 'RECURSOS.RECU_ID', '=', 'TARIFAS.RECU_ID')
            ->join('CLIENTES', 'CLIENTES.CLIE_ID', '=', 'ORDENESSERVICIOS.CLIE_ID')
            ->leftJoin('CLIENTESCONTRATOS', 'CLIENTESCONTRATOS.CLCO_ID', '=', 'ORDENESSERVICIOS.CLCO_ID')
            ->join('SERVICIOS', 'SERVICIOS.SERV_ID', '=', 'ORDENESSERVICIOS.SERV_ID')
            ->join('ZONAS', 'ZONAS.ZONA_ID', '=', 'ORDENESSERVICIOS.ZONA_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'ORDENESSERVICIOS.TERC_ID')
            ->select([
                'ORDENESSERVICIOS.ORSE_ID AS OS_CODIGO',
                'ORDENESSERVICIOS.ORSE_DESCRIPCION AS OS_DESCRIPCION',
                'RECURSOS.RECU_DESCRIPCION AS RECURSO',
                'RECURSOS.RECU_TIPO AS RECURSO_TIPO',
                'ORDENESRECURSOS.ORRE_CANTIDAD AS CANTIDAD_SOLICITADA',
                \DB::raw('(
                     (COALESCE(
                         (SELECT SUM(a."APUN_CANTIDAD") 
                          FROM "APUNTAMIENTOS" a 
                          WHERE a."ORRE_ID" = "ORDENESRECURSOS"."ORRE_ID"
                          AND a."APUN_FECHAELIMINADO" IS NULL
                         ), 0)
                     ) 
                ) AS "CANTIDAD_EJECUTADA"'),
                'CLIENTES.CLIE_RAZONSOCIAL AS CLIENTE_RAZONSOCIAL',
                'CLIENTESCONTRATOS.CLCO_CODIGO AS CONTRATO',
                'ZONAS.ZONA_DESCRIPCION AS ZONA',
                'SERVICIOS.SERV_DESCRIPCION AS SERVICIO',
                'TERCEROS.TERC_NOMBRE AS NOMBRE_EMPLEADO',
                'ORDENESSERVICIOS.ORSE_FECHASOLICITUD AS FECHA_SOLICITUD',
                'ORDENESSERVICIOS.ORSE_FECHACUMPLIMIENTO AS FECHA_CUMPLIMIENTO',
                'ORDENESSERVICIOS.ORSE_FECHACIERRE AS FECHA_CIERRE',
                \DB::raw('(
                     (COALESCE(
                         (SELECT MAX(a."APUN_FECHA") 
                          FROM "APUNTAMIENTOS" a 
                          WHERE a."ORRE_ID" = "ORDENESRECURSOS"."ORRE_ID"
                          AND a."APUN_FECHAELIMINADO" IS NULL
                         ), NULL)
                     ) 
                ) AS "FECHA_ULTIMA_ACTIVIDAD"'),
                \DB::raw('
                    ROUND(
                        (
                            COALESCE(
                                (
                                    SELECT SUM(a."APUN_CANTIDAD")
                                    FROM "APUNTAMIENTOS" a
                                    WHERE a."ORRE_ID" = "ORDENESRECURSOS"."ORRE_ID"
                                    AND a."APUN_FECHAELIMINADO" IS NULL
                                ), 0
                            ) / "ORDENESRECURSOS"."ORRE_CANTIDAD"
                        )::numeric, 2
                    ) * 100 AS "OS_RECURSO_AVANCE"
                '),
            ])->distinct();

        $user = \Auth::guard('web')->user();
        $hasRoleSuper = $user->hasRole(['superagricola', 'superfluvial', 'superlogistico']);
        if ($hasRoleSuper) {
            $query = $query->where('ORSE_CREADOPOR', $user->username);
        }

        return $query;
    }

    /**
     * @return Json
     */
    public function detailApuntamientos($columnChart, $columnType)
    {
        $query = $this->getQuery();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('APUN_FECHA', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('APUN_FECHA', '<=', Carbon::parse($this->data['fchaHasta']));
        }
        if (isset($this->data['cliente'])) {
            $query->where('cli.CLIE_ID', $this->data['cliente']);
        }

        return $this->buildJson($query, $columnChart);
    }

    /**
     * @return Json
     */
    public function avanceOrdenesServicio($columnChart, $columnType)
    {
        $query = $this->getQueryOrdenesServicio();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('ORSE_FECHACREADO', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('ORSE_FECHACREADO', '<=', Carbon::parse($this->data['fchaHasta']));
        }
        if (isset($this->data['cliente'])) {
            $query->where('CLIE_ID', $this->data['cliente']);
        }

        return $this->buildJson($query, $columnChart);
    }

    /**
     * @return Json
     */
    public function indicadorEficiencia($columnChart, $columnType)
    {
        $query = $this->getQueryIndicadorEficiencia();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('APUN_FECHA', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('APUN_FECHA', '<=', Carbon::parse($this->data['fchaHasta']));
        }
        if (isset($this->data['cliente'])) {
            $query->where('CLIE_ID', $this->data['cliente']);
        }

        return $this->buildJson($query, $columnChart);
    }

    /**
     * @return Json
     */
    public function indicadorEficienciaEmpleado($columnChart, $columnType)
    {
        $query = $this->getQueryIndicadorEficienciaEmpleado();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('APUN_FECHA', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('APUN_FECHA', '<=', Carbon::parse($this->data['fchaHasta']));
        }
        if (isset($this->data['cliente'])) {
            $query->where('CLIE_ID', $this->data['cliente']);
        }
        if (isset($this->data['empleado'])) {
            $query->where('APUNTAMIENTOS.TERC_ID', $this->data['empleado']);
        }

        return $this->buildJson($query, $columnChart);
    }

    /**
     * @return Json
     */
    public function avanceOrdenesServicioRecurso($columnChart, $columnType)
    {
        $query = $this->getQueryOrdenesServicioRecurso();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('ORSE_FECHACREADO', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('ORSE_FECHACREADO', '<=', Carbon::parse($this->data['fchaHasta']));
        }
        if (isset($this->data['cliente'])) {
            $query->where('CLIENTES.CLIE_ID', $this->data['cliente']);
        }

        return $this->buildJson($query, $columnChart);
    }
}

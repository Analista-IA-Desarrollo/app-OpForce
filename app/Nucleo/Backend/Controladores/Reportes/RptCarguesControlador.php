<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use App\Modulos\Cargues\Backend\Servicios\PlantaAccessServicio;
use Illuminate\Support\Facades\DB;

class RptCarguesControlador extends ReporteControlador
{
    /**
     * Reporte: Cargues (detalle).
     *
     * Un registro por Cargue con los datos generales (Vehiculo,
     * Planta, Responsable, Muelle, Tipo de Actividad, Cliente,
     * Destino, Auxiliares, Producto, Lotes, Bultos Reales, Peso
     * Real KG, Inicio/Fin de Cargue) y los pesos de bascula del
     * Checklist asociado (Peso Inicial/Final de Bascula y el Peso
     * Neto, calculado como Final - Inicial).
     *
     * Respeta la restriccion de acceso por Planta: un usuario con
     * un rol restringido a una Planta (ej. Sibate) solo ve en este
     * reporte los Cargues de esa Planta, igual que en el listado
     * de Cargues.
     */
    public function cargues($columnChart = null, $chartType = null)
    {
        $fchaDesde = request()->get('fchaDesde');
        $fchaHasta = request()->get('fchaHasta');

        $query = CcCargue::select([
            'CC_CARGUES.CARG_ID AS ID_CARGUE',
            'CC_VEHICULOS.VEHI_PLACA AS VEHICULO',
            'CC_VEHICULOS.VEHI_TIPO AS TIPO_VEHICULO',
            'CC_PLANTAS.PLNT_NOMBRE AS PLANTA',
            'TERCEROS.TERC_NOMBRE AS RESPONSABLE',
            'CC_MUELLES.MUEL_NOMBRE AS MUELLE',
            'CC_CARGUES.CARG_TIPO_ACTIVIDAD AS TIPO_ACTIVIDAD',
            'CC_CLIENTES.CLIENTE_NOMBRE AS CLIENTE',
            'CC_CARGUES.CARG_DESTINO AS DESTINO',

            DB::raw("
                (
                    SELECT STRING_AGG(DISTINCT \"AUX_TERC\".\"TERC_NOMBRE\", ', ' ORDER BY \"AUX_TERC\".\"TERC_NOMBRE\")
                    FROM \"CC_CARGUES_AUXILIARES\"
                    JOIN \"TERCEROS\" AS \"AUX_TERC\"
                        ON \"AUX_TERC\".\"TERC_ID\" = \"CC_CARGUES_AUXILIARES\".\"TERC_ID\"
                    WHERE \"CC_CARGUES_AUXILIARES\".\"CARG_ID\" = \"CC_CARGUES\".\"CARG_ID\"
                        AND \"CC_CARGUES_AUXILIARES\".\"CAUX_ESTADO\" = 'ACTIVO'
                ) AS AUXILIARES
            "),

            DB::raw("
                (
                    SELECT STRING_AGG(DISTINCT \"CC_PRODUCTOS\".\"PROD_NOMBRE\", ', ' ORDER BY \"CC_PRODUCTOS\".\"PROD_NOMBRE\")
                    FROM \"CC_CARGUES_PRODUCTOS\"
                    JOIN \"CC_PRODUCTOS\"
                        ON \"CC_PRODUCTOS\".\"PROD_ID\" = \"CC_CARGUES_PRODUCTOS\".\"PROD_ID\"
                    WHERE \"CC_CARGUES_PRODUCTOS\".\"CARG_ID\" = \"CC_CARGUES\".\"CARG_ID\"
                ) AS PRODUCTO
            "),

            DB::raw("
                (
                    SELECT STRING_AGG(DISTINCT \"CC_LOTES\".\"LOTE_NUMERO\", ', ' ORDER BY \"CC_LOTES\".\"LOTE_NUMERO\")
                    FROM \"CC_CARGUES_PRODUCTOS\"
                    JOIN \"CC_LOTES\"
                        ON \"CC_LOTES\".\"CPRO_ID\" = \"CC_CARGUES_PRODUCTOS\".\"CPRO_ID\"
                    WHERE \"CC_CARGUES_PRODUCTOS\".\"CARG_ID\" = \"CC_CARGUES\".\"CARG_ID\"
                ) AS LOTES
            "),

            'CC_CARGUES.CARG_HORAINICIOCARGUE AS INICIO_CARGUE',
            'CC_CARGUES.CARG_HORAFINCARGUE AS FIN_CARGUE',

            'CC_CHECKLISTS.CHEK_PESO_BASCULA_FINAL AS PESO_FINAL_BASCULA_KG',
            'CC_CHECKLISTS.CHEK_PESO_BASCULA_INICIAL AS PESO_INICIAL_BASCULA_KG',

            DB::raw('
                ("CC_CHECKLISTS"."CHEK_PESO_BASCULA_FINAL" - "CC_CHECKLISTS"."CHEK_PESO_BASCULA_INICIAL")
                AS PESO_NETO_KG
            '),
        ])
            ->join(
                'CC_VEHICULOS',
                'CC_VEHICULOS.VEHI_ID',
                '=',
                'CC_CARGUES.VEHI_ID'
            )
            ->join(
                'CC_MUELLES',
                'CC_MUELLES.MUEL_ID',
                '=',
                'CC_CARGUES.MUEL_ID'
            )
            ->leftJoin(
                'CC_PLANTAS',
                'CC_PLANTAS.PLNT_ID',
                '=',
                'CC_MUELLES.PLNT_ID'
            )
            ->leftJoin(
                'TERCEROS',
                'TERCEROS.TERC_ID',
                '=',
                'CC_CARGUES.TERC_ID'
            )
            ->leftJoin(
                'CC_CLIENTES',
                'CC_CLIENTES.CLIENTE_ID',
                '=',
                'CC_CARGUES.CLIENTE_ID'
            )
            ->leftJoin(
                'CC_CHECKLISTS',
                'CC_CHECKLISTS.CARG_ID',
                '=',
                'CC_CARGUES.CARG_ID'
            );

        /*
         * Restriccion por Planta: igual que en el listado de
         * Cargues, si el usuario tiene un rol con Planta asignada
         * solo ve los Cargues de esa Planta.
         */
        PlantaAccessServicio::aplicarEnQueryPorMuelle(
            $query,
            'CC_CARGUES.MUEL_ID'
        );

        /*
         * Filtro desde
         */
        if ($fchaDesde) {
            $query->whereDate(
                'CC_CARGUES.CARG_FECHA',
                '>=',
                $fchaDesde
            );
        }

        /*
         * Filtro hasta
         */
        if ($fchaHasta) {
            $query->whereDate(
                'CC_CARGUES.CARG_FECHA',
                '<=',
                $fchaHasta
            );
        }

        $query->orderByDesc('CC_CARGUES.CARG_ID');

        return $this->buildJson(
            $query,
            $columnChart
        );
    }
}

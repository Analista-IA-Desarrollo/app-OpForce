<?php

namespace App\Nucleo\Backend\Controladores\Reportes;

use App\Modulos\Inventario\Backend\Modelos\Inventario;
use App\Modulos\Inventario\Backend\Modelos\Salida;
use Carbon\Carbon;

class RptDotacionesControlador extends ReporteControlador
{
    public function __construct()
    {
        parent::__construct();
    }

    private function getQueryInventarios()
    {
        $query = Inventario::join('PROVEEDORES', 'PROVEEDORES.PROV_ID', '=', 'INVENTARIOS.PROV_ID')
            ->join('PRODUCTOS', 'PRODUCTOS.PROD_ID', '=', 'INVENTARIOS.PROD_ID')
            ->join('PRODUCTOS_CATEGORIAS', 'PRODUCTOS_CATEGORIAS.PRCA_ID', '=', 'PRODUCTOS.PRCA_ID')
            ->join('TALLASDOTACIONES', 'TALLASDOTACIONES.TADO_ID', '=', 'INVENTARIOS.TADO_ID')
            ->join('BODEGAS', 'BODEGAS.BODE_ID', '=', 'INVENTARIOS.BODE_ID')
            ->select([
                'INVE_ID AS CODIGO',
                'INVE_TIPOMOVIMIENTO AS TIPO_MOVIMIENTO',
                'BODE_NOMBRE AS BODEGA',
                'PROD_CODIGOSAP AS CODIGO_SAP',
                'PROD_DESCRIPCION AS ITEM',
                'TADO_NOMBRE AS TALLA_DIMENSION',
                'PRCA_DESCRIPCION AS CATEGORIA',
                'PROV_RAZONSOCIAL AS PROVEEDOR',
                'INVE_CANTIDAD AS CANTIDAD_STOCK',
                \DB::raw('CASE 
                    WHEN "INVE_CANTIDAD" > 0 
                    THEN ROUND("INVE_VALORTOTAL" / "INVE_CANTIDAD", 0)
                    ELSE 0 
                 END AS "VALORUNITARIO_COMPRA"'),
                'INVE_VALORTOTAL AS VALOR_TOTAL',
                'INVE_FECHAPROCESO AS FECHA_PROCESO',
                'INVE_ESTADO AS ESTADO',
                'INVE_OBSERVACIONES AS OBSERVACIONES',
                'INVE_CREADOPOR AS CREADO_POR',
                'INVE_FECHACREADO AS FECHA_CREADO',
            ])
            ->whereNull('INVENTARIOS.INVE_FECHAELIMINADO')
            ->whereNull('PRODUCTOS.PROD_FECHAELIMINADO')
            ->whereNull('PROVEEDORES.PROV_FECHAELIMINADO')
            ->whereNull('TALLASDOTACIONES.TADO_FECHAELIMINADO');

        return $query;
    }

    private function getQuerySalidas()
    {
        $query = Salida::join('PRODUCTOS', 'PRODUCTOS.PROD_ID', '=', 'SALIDAS.PROD_ID')
            ->join('PRODUCTOS_CATEGORIAS', 'PRODUCTOS_CATEGORIAS.PRCA_ID', '=', 'PRODUCTOS.PRCA_ID')
            ->join('TALLASDOTACIONES', 'TALLASDOTACIONES.TADO_ID', '=', 'SALIDAS.TADO_ID')
            ->join('TERCEROS', 'TERCEROS.TERC_ID', '=', 'SALIDAS.TERC_ID')
            ->join('BODEGAS', 'BODEGAS.BODE_ID', '=', 'SALIDAS.BODE_ID')
            ->select([
                'TERCEROS.TERC_IDENTIFICACION as CEDULA',
                'TERCEROS.TERC_NOMBRE AS NOMBRE',
                'BODE_NOMBRE AS BODEGA',
                'PROD_CODIGOSAP AS CODIGO_SAP',
                'PROD_DESCRIPCION AS ITEM',
                'TADO_NOMBRE AS TALLA',
                'PRCA_DESCRIPCION AS CATEGORIA',
                'SALI_CANTIDAD AS CANTIDAD_SALIDA',
                'SALI_STOCKANTERIOR AS STOCK_ANTERIOR',
                'SALI_STOCKNUEVO AS STOCK_NUEVO',
                'SALI_FECHAPROCESO AS FECHA_SALIDA',
                'SALI_OBSERVACIONES AS OBSERVACIONES',
                'SALI_CREADOPOR AS CREADO_POR',
                'SALI_FECHACREADO AS FECHA_CREADO',
            ])
            ->whereNull('SALIDAS.SALI_FECHAELIMINADO')
            ->whereNull('PRODUCTOS.PROD_FECHAELIMINADO')
            ->whereNull('TALLASDOTACIONES.TADO_FECHAELIMINADO');

        return $query;
    }

    /**
     * @return Json
     */
    public function listadoInventarios()
    {
        $query = $this->getQueryInventarios();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('INVENTARIOS.INVE_FECHAPROCESO', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('INVENTARIOS.INVE_FECHAPROCESO', '<=', Carbon::parse($this->data['fchaHasta']));
        }

        return $this->buildJson($query);
    }

    /**
     * @return Json
     */
    public function listadoSalidas()
    {
        $query = $this->getQuerySalidas();

        if (isset($this->data['fchaDesde'])) {
            $query->whereDate('SALIDAS.SALI_FECHAPROCESO', '>=', Carbon::parse($this->data['fchaDesde']));
        }
        if (isset($this->data['fchaHasta'])) {
            $query->whereDate('SALIDAS.SALI_FECHAPROCESO', '<=', Carbon::parse($this->data['fchaHasta']));
        }

        return $this->buildJson($query);
    }
}

<?php

namespace App\Modulos\Tesoreria\Backend\Servicios\Apoyo;

/**
 * Mapeo de columnas del «Auxiliar contable SAP» (hoja BASE del Excel de Tesorería).
 *
 * Es la semilla de FIN_FUENTES.FIFU_COLUMNAS para la fuente 'auxiliar-sap'. Cada campo interno dice:
 *   etiqueta     → nombre en español para pantallas y para el constructor de reportes
 *   encabezados  → encabezados aceptados en el archivo (se comparan sin tildes, mayúsculas ni espacios dobles)
 *   columna      → columna de FIN_MOVIMIENTOS donde se guarda; null = va a FIMO_EXTRA con su encabezado original
 *   tipo         → texto | numero | fecha (cómo se lee la celda)
 *   requerido    → la carga se rechaza si falta la columna
 *   agrupable / sumable → qué se puede hacer con el campo en reportes
 */
class AuxiliarSap
{
    public const CLAVE = 'auxiliar-sap';

    public static function columnas(): array
    {
        $t = fn (string $etiqueta, array $enc, ?string $col = null, string $tipo = 'texto', array $extra = []) => array_merge([
            'etiqueta' => $etiqueta, 'encabezados' => $enc, 'columna' => $col, 'tipo' => $tipo,
            'requerido' => false, 'agrupable' => $tipo !== 'numero', 'sumable' => $tipo === 'numero',
        ], $extra);

        return [
            'cuenta' => $t('Cuenta contable', ['Cuenta contable', 'Cuenta'], 'FIMO_CUENTA', 'texto', ['requerido' => true]),
            'nombre_cuenta' => $t('Nombre cuenta contable', ['Nombre cuenta contable', 'Nombre cuenta'], 'FIMO_NOMBRECUENTA'),
            'codigo_sn' => $t('Código SN', ['Código SN', 'Codigo SN']),
            'tercero' => $t('Tercero (Nombre SN)', ['Nombre SN', 'Tercero'], 'FIMO_TERCERO'),
            'nit' => $t('NIT', ['NIT'], 'FIMO_NIT'),
            'serie' => $t('Serie', ['Serie']),
            'nombre_dimension' => $t('Nombre dimensión', ['Nombre dimensión']),
            'dimension' => $t('Dimensión', ['Dimensión']),
            'transaccion' => $t('No. Transacción (Asiento)', ['No. Transacción (Asiento)']),
            'linea' => $t('No. Línea (Asiento)', ['No. Línea (Asiento)']),
            'origen' => $t('No. Origen (Doc. Marketing)', ['No. Origen (Doc. Marketing)']),
            'tipo_origen' => $t('Tipo Origen (Documento)', ['Tipo Origen (Documento)']),
            'referencia1' => $t('Referencia 1', ['Referencia 1']),
            'referencia2' => $t('Referencia 2', ['Referencia 2']),
            'saldo_inicial' => $t('Saldo inicial', ['Saldo Inicial (Moneda Local)'], null, 'numero'),
            'debito' => $t('Débito', ['Débito Moneda Local', 'Débito', 'Debito'], 'FIMO_DEBITO', 'numero'),
            'credito' => $t('Crédito', ['Crédito Moneda Local', 'Crédito', 'Credito'], 'FIMO_CREDITO', 'numero'),
            'saldo_final' => $t('Saldo final', ['Saldo Final (Moneda Local)'], null, 'numero'),
            'referencia3' => $t('Referencia 3', ['Referencia 3']),
            'comentarios' => $t('Comentarios', ['Comentarios (Lineas)', 'Comentarios']),
            'fecha' => $t('Fecha contabilización', ['Fecha contabilización', 'Fecha contabilizacion'], 'FIMO_FECHA', 'fecha'),
            'fecha_vencimiento' => $t('Fecha vencimiento', ['Fecha vencimiento'], null, 'fecha'),
            'fecha_documento' => $t('Fecha documento', ['Fecha documento'], null, 'fecha'),
            'proyecto' => $t('Proyecto', ['ProyectoSAP', 'Proyecto SAP', 'Proyecto'], 'FIMO_PROYECTO'),
            'nombre_proyecto' => $t('Nombre proyecto', ['Nombre proyecto']),
            'codigo_cliente' => $t('Código cliente', ['CLIENTE']),
            'cliente' => $t('Cliente', ['Nombre CLIENTE'], 'FIMO_CLIENTE'),
            'codigo_contrato' => $t('Código contrato', ['CONTRATOS']),
            'contrato' => $t('Contrato', ['Nombre CONTRATOS'], 'FIMO_CONTRATO'),
            'codigo_sucursal' => $t('Código sucursal', ['SUCURSAL']),
            'sucursal' => $t('Sucursal', ['Nombre SUCURSAL'], 'FIMO_SUCURSAL'),
            'codigo_ciudad' => $t('Código ciudad', ['CIUDAD']),
            'ciudad' => $t('Ciudad', ['Nombre CIUDAD'], 'FIMO_CIUDAD'),
            'codigo_unidad' => $t('Código unidad de negocio', ['UNIDADES DE NEGOCIO']),
            'usuario' => $t('Usuario SAP', ['Usuario']),
            'unidad' => $t('Unidad de negocio', ['Nombre UNIDADES DE NEGOCIO'], 'FIMO_UNIDAD'),
            'codigo_impuesto' => $t('Código impuesto', ['Código Impuesto']),
            'base_impuesto' => $t('Base de impuesto', ['Base de Impuesto'], null, 'numero'),
            'tarifa_impuesto' => $t('Tarifa de impuesto', ['Tarifa de Impuesto'], null, 'numero', ['sumable' => false]),
            'tipo_mm' => $t('Tipo MM', ['Tipo MM']),
            'concepto_mm' => $t('Concepto MM', ['Concepto MM']),
            'grupo1' => $t('Grupo 1 (categoría P&G)', ['Grupo 1', 'GRUPO'], 'FIMO_GRUPO1'),
            'grupo2' => $t('Grupo 2', ['Grupo 2'], 'FIMO_GRUPO2'),
            'grupo3' => $t('Grupo 3', ['Grupo 3'], 'FIMO_GRUPO3'),
            'grupo4' => $t('Grupo 4', ['Grupo 4', 'GRUPO4'], 'FIMO_GRUPO4'),
            'saldo' => $t('Saldo', ['SALDO'], 'FIMO_SALDO', 'numero', ['requerido' => true]),
            'mes' => $t('Mes', ['mes'], 'FIMO_MESNOMBRE', 'texto', ['requerido' => true]),
        ];
    }
}

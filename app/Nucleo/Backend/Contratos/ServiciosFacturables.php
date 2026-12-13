<?php

namespace App\Nucleo\Backend\Contratos;

/**
 * Servicios que un módulo presta a un cliente y que se cobran en la prefactura de OpForce (módulo Facturación),
 * junto con los apuntamientos de Agrícola. Así hay una sola prefactura por cliente y periodo.
 *
 * Cada módulo que cobra servicios (hoy Indega: servicios de la bodega) la implementa y la registra en su proveedor con:
 *     $this->app->tag(MiFuente::class, ServiciosFacturables::ETIQUETA);
 * Facturación no conoce a los módulos: los recorre por la etiqueta, guarda las líneas en PREFACTURAS_LINEAS y no
 * vuelve a cobrar una línea que ya está en una prefactura vigente (misma fuente, referencia, cliente, fecha y servicio).
 */
interface ServiciosFacturables
{
    public const ETIQUETA = 'facturacion.servicios';

    /** Clave corta de la fuente, igual en todas las líneas (p. ej. «INDEGA»). Máximo 20 caracteres. */
    public function fuente(): string;

    /**
     * Lo prestado a esos clientes entre esas fechas (incluidas), ya valorizado con la tarifa vigente de cada día.
     * Solo líneas con tarifa: lo que no tiene tarifa va en «avisos» y no se cobra.
     *
     * Cada línea: clienteId, referencia (dónde se prestó, p. ej. «bodega:13», máx. 40), referenciaTexto, fecha (Y-m-d),
     * servicio (clave, máx. 30), descripcion, unidad, cantidad, tarifa, valor.
     *
     * @param  int[]  $clienteIds
     * @return array{lineas: array<int, array{clienteId:int,referencia:string,referenciaTexto:string,fecha:string,servicio:string,descripcion:string,unidad:string,cantidad:float,tarifa:float,valor:float}>, avisos: string[]}
     */
    public function porFacturar(array $clienteIds, string $desde, string $hasta): array;
}

<?php

namespace App\Integraciones\Sap;

/**
 * Contrato de cualquier conector a SAP. El módulo de Compras solo conoce esta interfaz;
 * cambiar de Service Layer a una API propia es cambiar SAP_DRIVER.
 */
interface ConectorSap
{
    /** Nombre para mostrar en pantalla. */
    public function nombre(): string;

    /** Verifica credenciales y conexión. Devuelve un texto corto con el resultado. */
    public function probar(?string $baseDatos = null): string;

    /** Código del proveedor en SAP a partir del NIT (null si no se encuentra). */
    public function buscarSocio(string $nit, ?string $baseDatos = null): ?string;

    /**
     * Crea la orden de compra. Si ya existe una con la misma referencia (NumAtCard), la devuelve
     * en vez de duplicarla.
     *
     * @return array{docentry: int|string|null, docnum: int|string|null, respuesta: mixed}
     */
    public function crearOrdenCompra(array $documento, ?string $baseDatos = null): array;
}

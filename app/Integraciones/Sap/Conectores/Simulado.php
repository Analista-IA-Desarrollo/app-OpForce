<?php

namespace App\Integraciones\Sap\Conectores;

use App\Integraciones\Sap\ConectorSap;
use App\Integraciones\Sap\SapException;
use Illuminate\Support\Facades\Cache;

/** Conector de prueba: valida el documento y devuelve un número ficticio. No llama a SAP. */
class Simulado implements ConectorSap
{
    public function nombre(): string
    {
        return 'Modo simulado (sin conexión a SAP)';
    }

    public function probar(?string $baseDatos = null): string
    {
        return 'Modo simulado: los envíos se registran pero no llegan a SAP.';
    }

    public function buscarSocio(string $nit, ?string $baseDatos = null): ?string
    {
        return null;
    }

    public function crearOrdenCompra(array $documento, ?string $baseDatos = null): array
    {
        if (empty($documento['CardCode'])) {
            throw new SapException('Falta el código del proveedor (CardCode).');
        }
        if (empty($documento['DocumentLines'])) {
            throw new SapException('La orden no tiene líneas.');
        }
        $docentry = Cache::increment('sap-simulado-docentry') ?: 1;

        return ['docentry' => 900000 + $docentry, 'docnum' => 500000 + $docentry, 'respuesta' => ['simulado' => true]];
    }
}

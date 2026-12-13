<?php

namespace App\Nucleo\Backend\Contratos;

/**
 * Los equipos de la operación (montacargas, patinadores, baterías…) viven en UN solo maestro: el de Mantenimiento
 * (ACTIVOS_FICHAS), con su tipo, su plan, sus lecturas y su estado. La operación no tiene catálogo propio de equipos:
 * registra o busca el equipo aquí y solo lleva quién lo usa en el turno. Lo implementa el módulo Mantenimiento y lo
 * usa Indega (Equipos de la bodega). Si Mantenimiento no está, la operación no puede registrar equipos.
 *
 * Un equipo se describe como: ['id' => ACFI_ID, 'codigo', 'nombre', 'tipo' => clave del tipo, 'tipoNombre',
 *   'estado' => OPERATIVO|EN MANTENIMIENTO|FUERA DE SERVICIO, 'disponible' => bool, 'medidor' => HORAS|KM|NINGUNO,
 *   'lectura' => ?float, 'proximo' => ?string (próximo mantenimiento), 'url' => hoja de vida en Mantenimiento].
 */
interface EquiposMantenimiento
{
    /** Tipos de equipo de bodega que Mantenimiento conoce: [clave => nombre] (montacargas, patinadores, baterías). */
    public function tiposBodega(): array;

    /**
     * Registra un equipo nuevo en Mantenimiento (código autogenerado, plan de su tipo aplicado) y deja la placa o el
     * número interno como alias para encontrarlo. Devuelve el equipo; lanza \DomainException si no se puede.
     */
    public function registrar(string $tipo, string $placa, ?string $nombre = null): array;

    /** Equipo por su código interno o por la placa / código operativo del montacargas; null si no existe. */
    public function buscar(string $codigo): ?array;

    /** Equipos por id (los enlazados), con su estado actual. @return array<int,array> indexado por id */
    public function estados(array $ids): array;

    /** Registra la lectura del horómetro al entregar el equipo (idempotente por origen). Devuelve el aviso si no se aceptó. */
    public function registrarLectura(int $id, float $valor, string $origen, int $origenId): ?string;

    /** Falla reportada en la operación → orden de trabajo correctiva (una por origen). Devuelve el id de la OT o null. */
    public function reportarFalla(int $id, string $descripcion, string $origen, int $origenId, bool $grave = false): ?int;
}

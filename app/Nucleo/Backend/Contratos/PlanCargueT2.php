<?php

namespace App\Nucleo\Backend\Contratos;

/**
 * Plan del Cargue T2 del día (andenes y rutas en orden de salida) para ordenar la cola de marbetes.
 * Lo implementa Transporte (dueño del tablero) y lo usa Indega, sin que un módulo toque al otro.
 * Si ningún módulo lo implementa, Indega ordena como siempre (y no marca ingreso ni salida de rutas).
 */
interface PlanCargueT2
{
    /**
     * Contexto para OrdenT2Servicio::ordenarCola: ['plan' => plan|null, 'opciones' => ['ordenarCola', 'despachadas']].
     * $crearDia: si el día de hoy no existe se crea copiando la base (lo piden el administrador y el supervisor).
     */
    public function contexto(?string $fecha = null, bool $crearDia = false): ?array;

    /**
     * Marca el ingreso y/o la salida de una ruta en el tablero del día (como lo hace el supervisor en el andén).
     * Lo usa Indega al pasar un camión a puerta (ingreso) y al cerrar su cargue con manifiesto (salida).
     * $codigo: código de la ruta tal como está en el plan. Devuelve null si quedó marcada, o el motivo si no.
     */
    public function marcarRuta(string $codigo, ?int $ingresoMs, ?int $salidaMs, ?string $fecha = null): ?string;
}

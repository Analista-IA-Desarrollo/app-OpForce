<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;

/**
 * Roster: en qué familia trabaja cada armador (assignArmadorToZone / unassignArmadorFromZone).
 * No le entrega ningún marbete: dice DÓNDE trabaja; él toma los marbetes de esa cola.
 * Al moverlo, su celular muestra el aviso con sonido (PERS_MOVIDOAT).
 */
class RosterServicio
{
    public function asignar(Personal $a, Familia $f, ?string $motivo = null, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        $a->fill(['FAMI_ID' => $f->FAMI_ID, 'PERS_MOVIDOAT' => now(), 'PERS_MOVIDOPOR' => $actor->nombre, 'PERS_MOVIDOMOTIVO' => $motivo ?: null])->save();
        BitacoraServicio::registrar($a->BODE_ID, 'armador_zona_asignada', "{$a->nombre} fue asignado a la zona {$f->FAMI_CODIGO}".($motivo ? " ({$motivo})" : ''),
            ['familia' => $f->FAMI_CODIGO, 'persona' => $a->PERS_ID, 'personaNombre' => $a->nombre], $actor);
        TiempoReal::avisar($a->BODE_ID, 'movido', ['armador' => $a->PERS_ID, 'familia' => $f->FAMI_CODIGO]);
    }

    public function quitar(Personal $a, ?Actor $actor = null): void
    {
        $codigo = $a->familia?->FAMI_CODIGO;
        $a->fill(['FAMI_ID' => null])->save();
        BitacoraServicio::registrar($a->BODE_ID, 'armador_zona_desasignada', "{$a->nombre} ya no está asignado a la zona {$codigo}",
            ['familia' => $codigo, 'persona' => $a->PERS_ID, 'personaNombre' => $a->nombre], $actor);
        TiempoReal::avisar($a->BODE_ID, 'movido', ['armador' => $a->PERS_ID]);
    }
}

<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;

/**
 * Acciones del personal de apoyo (port de apoyo.ts):
 *  - patinador: recoger los pallets armados de una familia cuando está en VERDE
 *    (nada en cola ni en curso);
 *  - supervisor: marcar un marbete como revisado en piso, con observación.
 */
class ApoyoServicio
{
    /** Pallets (marbetes terminados del turno) aún sin recoger en la familia. */
    public function porRecoger(Familia $f)
    {
        return Marbete::delTurno()->where('FAMI_ID', $f->FAMI_ID)->where('MARB_ESTADO', 'completed')->whereNull('MARB_RECOGIDOAT')->get();
    }

    /** ¿La familia está en verde? (sin cola ni marbetes en curso). */
    public function enVerde(Familia $f): bool
    {
        return ! Marbete::delTurno()->where('FAMI_ID', $f->FAMI_ID)->whereIn('MARB_ESTADO', ['pending', 'active'])->exists();
    }

    /** Devuelve ['ok'=>bool, 'motivo'?, 'recogidos'?]. */
    public function recoger(Familia $f, Personal $quien, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        if (! $this->enVerde($f)) {
            return ['ok' => false, 'motivo' => 'armando'];
        }
        $ids = $this->porRecoger($f)->pluck('MARB_ID');
        if ($ids->isEmpty()) {
            return ['ok' => false, 'motivo' => 'nada'];
        }
        $n = Marbete::whereIn('MARB_ID', $ids)->whereNull('MARB_RECOGIDOAT')->update([
            'MARB_RECOGIDOAT' => now(), 'MARB_RECOGIDOPOR' => $quien->PERS_ID,
            'MARB_MODIFICADOPOR' => $actor->usuario ?? 'SYSTEM', 'MARB_FECHAMODIFICADO' => now(),
        ]);
        BitacoraServicio::registrar($f->BODE_ID, 'pallets_recogidos', "{$quien->nombre} recogió {$n} pallet".($n === 1 ? '' : 's')." de {$f->etiqueta}",
            ['familia' => $f->FAMI_CODIGO, 'persona' => $quien->PERS_ID, 'personaNombre' => $quien->nombre, 'cantidad' => $n], $actor);
        TiempoReal::avisar($f->BODE_ID, 'recogidos', ['familia' => $f->FAMI_CODIGO]);

        return ['ok' => true, 'recogidos' => $n];
    }

    public function revisar(Marbete $m, ?Personal $quien, ?string $nota = null, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        if ($m->MARB_ESTADO !== 'completed') {
            return ['ok' => false, 'motivo' => 'no_listo'];
        }
        $nota = trim((string) $nota) ?: null;
        $m->fill(['MARB_REVISADOAT' => now(), 'MARB_REVISADOPOR' => $quien?->PERS_ID, 'MARB_REVISIONNOTA' => $nota])->save();
        BitacoraServicio::registrar($m->BODE_ID, 'membrete_revisado',
            "{$actor->nombre} revisó el marbete {$m->MARB_CODIGO} ({$m->familia?->FAMI_CODIGO})".($nota ? ": {$nota}" : ''),
            ['familia' => $m->familia?->FAMI_CODIGO, 'persona' => $m->PERS_ID, 'personaNombre' => $m->armador?->nombre], $actor);
        TiempoReal::avisar($m->BODE_ID, 'revisado', ['marbete' => $m->MARB_ID]);

        return ['ok' => true];
    }
}

<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Bodega;

/**
 * Tiempo esperado de cada marbete según su CANTIDAD (regla de 3, port de tiempo-esperado.ts):
 *
 *   minutos esperados = unidades × 60 ÷ und/h
 *
 * La velocidad sale de la familia (FAMI_METAUNDHORA); si no tiene, de la meta general de la bodega
 * (metaProdHora); si no hay ninguna, se usa la meta fija de minutos por marbete (metaMinutosZona).
 * Rendimiento = esperado ÷ real × 100. Los marbetes kit usan kits × minutos del tipo (KitsServicio).
 */
final class TiempoEsperadoServicio
{
    /** Piso para marbetes muy pequeños (desplazarse y ubicar el pallet también toma tiempo). */
    const MIN_PISO = 2;

    public function __construct(
        public readonly ?float $undHoraGlobal,
        public readonly ?float $metaMinFija,
        /** @var array<string,float> código de familia => und/h */
        public readonly array $porFamilia,
        /** @var array<string,float> tipo de kit => minutos estándar por kit */
        public readonly array $porKit = [],
    ) {}

    public static function deBodega(Bodega $b, ?iterable $familias = null): self
    {
        $pos = fn ($x) => is_numeric($x) && $x > 0 ? (float) $x : null;
        $porFam = [];
        foreach ($familias ?? $b->familias()->get(['FAMI_CODIGO', 'FAMI_METAUNDHORA']) as $f) {
            if ($v = $pos($f->FAMI_METAUNDHORA)) {
                $porFam[$f->FAMI_CODIGO] = $v;
            }
        }

        return new self($pos($b->cfg('metaProdHora')), $pos($b->cfg('metaMinutosZona')), $porFam, KitsServicio::minutosPorTipo($b));
    }

    public function activa(): bool
    {
        return $this->undHoraGlobal || $this->metaMinFija || $this->porFamilia;
    }

    public function undHoraDe(?string $familia): ?float
    {
        return ($familia && isset($this->porFamilia[$familia])) ? $this->porFamilia[$familia] : $this->undHoraGlobal;
    }

    /** Minutos esperados para un marbete con $unidades en la familia $familia (null sin regla). */
    public function minutos(int $unidades, ?string $familia): ?float
    {
        $vel = $this->undHoraDe($familia);
        if ($vel && $unidades > 0) {
            return max(self::MIN_PISO, $unidades * 60 / $vel);
        }

        return $this->metaMinFija;
    }

    /**
     * Minutos esperados de un marbete: si es kit, número de kits × tiempo estándar del tipo;
     * si no, la regla de 3 por unidades. $kitTipo/$kits vienen de MARB_KITTIPO/MARB_KITS.
     */
    public function minutosDe(int $unidades, ?string $familia, ?string $kitTipo = null, ?int $kits = null): ?float
    {
        if ($kitTipo && $kits && isset($this->porKit[$kitTipo])) {
            return max(self::MIN_PISO, $kits * $this->porKit[$kitTipo]);
        }

        return $this->minutos($unidades, $familia);
    }

    public static function rendimientoPct(?float $esperadoMin, ?float $realMin): ?int
    {
        return ($esperadoMin && $realMin && $realMin > 0) ? (int) round($esperadoMin / $realMin * 100) : null;
    }

    /** Para el navegador: misma forma que ReglaTiempo de la app original. */
    public function paraVista(): array
    {
        return ['undHoraGlobal' => $this->undHoraGlobal, 'metaMinFija' => $this->metaMinFija, 'undHoraPorFamilia' => (object) $this->porFamilia,
            'minutosPorKit' => (object) $this->porKit];
    }
}

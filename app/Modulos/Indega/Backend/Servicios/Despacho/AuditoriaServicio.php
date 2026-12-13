<?php

namespace App\Modulos\Indega\Backend\Servicios\Despacho;

use App\Modulos\Indega\Backend\Modelos\Auditoria;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ConfiguracionServicio;

/**
 * Auditoría de pallets antes de cargar (pieza 6). Al terminar cada marbete Indega decide si entra en la muestra:
 * 1 de cada «auditoriaCada» pallets de cada armador (el primero siempre), y 1 de cada «auditoriaRiesgoCada» si el
 * armador es nuevo o tuvo errores recientes. El supervisor revisa contra el marbete (producto, cantidad y armado
 * por capas) y marca OK o los errores; con error se corrige antes de cargar (no deja cerrar el manifiesto) y el
 * error cuenta en la calidad del armador (score). El supervisor también puede auditar cualquier pallet listo.
 */
class AuditoriaServicio
{
    const ERRORES = ['faltante' => 'Faltante', 'sobrante' => 'Sobrante', 'cambiado' => 'Producto cambiado', 'mal_estibado' => 'Mal estibado'];

    /** ¿El n-ésimo pallet (1, 2, 3…) entra en una muestra de 1 cada $cada? El primero siempre. Pura. */
    public static function enMuestra(int $n, int $cada): bool
    {
        return $cada <= 1 || ($n >= 1 && ($n - 1) % $cada === 0);
    }

    /** Decide (al terminar) si este marbete se audita. */
    public function elegir(Marbete $m): bool
    {
        if (! $m->PERS_ID) {
            return false;
        }
        $b = $m->bodega;
        $p = ConfiguracionServicio::operacion($b);
        $a = $m->armador;
        $nuevo = $a && $a->PERS_FECHACREADO && $a->PERS_FECHACREADO->gt(now()->subDays((int) $p['auditoriaNuevoDias']));
        $conErrores = Auditoria::where('PERS_ID', $m->PERS_ID)->where('AUDI_RESULTADO', 'error')->where('AUDI_FECHA', '>=', now()->subDays((int) $p['auditoriaErroresDias']))->exists();
        $cada = (int) ($nuevo || $conErrores ? $p['auditoriaRiesgoCada'] : $p['auditoriaCada']);
        $n = Marbete::where('PERS_ID', $m->PERS_ID)->delTurno()->where('MARB_ESTADO', 'completed')->count();

        return self::enMuestra(max(1, $n), max(1, $cada));
    }

    /** Estado de auditoría del marbete: null (no aplica), pendiente, ok, error (sin corregir) o corregido. */
    public static function estado(Marbete $m, ?Auditoria $ultima = null): ?string
    {
        $ultima ??= Auditoria::where('MARB_ID', $m->MARB_ID)->latest('AUDI_FECHA')->first();
        if ($ultima) {
            return $ultima->AUDI_RESULTADO === 'ok' ? 'ok' : ($ultima->AUDI_CORREGIDOAT ? 'corregido' : 'error');
        }

        return $m->MARB_AUDITAR && $m->MARB_ESTADO === 'completed' ? 'pendiente' : null;
    }

    /** Pallets del turno por auditar (muestra) y los auditados con error sin corregir. */
    public function pendientes(Bodega $b): array
    {
        $ms = Marbete::with(Marbete::PARA_VISTA)->where('BODE_ID', $b->BODE_ID)->delTurno()->where('MARB_ESTADO', 'completed')->get();
        $ult = Auditoria::whereIn('MARB_ID', $ms->pluck('MARB_ID'))->orderBy('AUDI_FECHA')->get()->keyBy('MARB_ID');
        $out = [];
        foreach ($ms as $m) {
            $e = self::estado($m, $ult[$m->MARB_ID] ?? null);
            if ($e === 'pendiente' || $e === 'error') {
                $out[] = $this->vistaMarbete($m, $e, $ult[$m->MARB_ID] ?? null);
            }
        }

        return $out;
    }

    public function vistaMarbete(Marbete $m, ?string $estado, ?Auditoria $a = null): array
    {
        return ['marbete' => $m->paraVista(), 'estado' => $estado, 'auditoria' => $a ? $this->vista($a) : null];
    }

    public function vista(Auditoria $a): array
    {
        return ['id' => $a->AUDI_ID, 'marbeteId' => $a->MARB_ID, 'resultado' => $a->AUDI_RESULTADO, 'errores' => $a->AUDI_ERRORES ?? [], 'nota' => $a->AUDI_NOTA,
            'auditor' => $a->AUDI_AUDITORNOMBRE, 'fecha' => $a->ms('AUDI_FECHA'), 'corregidoAt' => $a->ms('AUDI_CORREGIDOAT'), 'corregidoPor' => $a->AUDI_CORREGIDOPOR];
    }

    /**
     * Registra la auditoría. $errores: [{tipo, sku?, cantidad?, nota?}] (vacío = OK).
     */
    public function registrar(Marbete $m, array $errores, ?string $nota, ?Personal $auditor = null, ?Actor $actor = null): Auditoria
    {
        $actor ??= Actor::actual();
        if ($m->MARB_ESTADO !== 'completed') {
            throw new \DomainException('Se audita un pallet terminado.');
        }
        $limpios = [];
        foreach ($errores as $e) {
            if (isset(self::ERRORES[$e['tipo'] ?? ''])) {
                $limpios[] = array_filter(['tipo' => $e['tipo'], 'sku' => isset($e['sku']) ? mb_substr((string) $e['sku'], 0, 40) : null,
                    'cantidad' => isset($e['cantidad']) && is_numeric($e['cantidad']) ? (int) $e['cantidad'] : null, 'nota' => isset($e['nota']) ? mb_substr((string) $e['nota'], 0, 200) : null],
                    fn ($v) => $v !== null && $v !== '');
            }
        }
        $a = Auditoria::create(['BODE_ID' => $m->BODE_ID, 'MARB_ID' => $m->MARB_ID, 'PERS_ID' => $m->PERS_ID, 'AUDI_AUDITOR' => $auditor?->PERS_ID,
            'AUDI_AUDITORNOMBRE' => $auditor?->nombre ?? $actor->nombre, 'AUDI_RESULTADO' => $limpios ? 'error' : 'ok', 'AUDI_ERRORES' => $limpios ?: null,
            'AUDI_NOTA' => $nota ? mb_substr(trim($nota), 0, 300) : null, 'AUDI_FECHA' => now()]);
        $txt = $limpios ? 'con error: '.implode(', ', array_map(fn ($e) => self::ERRORES[$e['tipo']].(isset($e['sku']) ? " {$e['sku']}" : ''), $limpios)) : 'OK';
        BitacoraServicio::registrar($m->BODE_ID, $limpios ? 'auditoria_error' : 'auditoria_ok', "{$a->AUDI_AUDITORNOMBRE} auditó {$m->MARB_CODIGO} ({$m->familia?->FAMI_CODIGO}): {$txt}",
            ['familia' => $m->familia?->FAMI_CODIGO, 'persona' => $m->PERS_ID, 'personaNombre' => $m->armador?->nombre, 'cantidad' => count($limpios)], $actor);
        TiempoReal::avisar($m->BODE_ID, 'auditoria', ['marbete' => $m->MARB_ID]);

        return $a;
    }

    /** El pallet con error ya se corrigió: deja cerrar el manifiesto. */
    public function corregir(Auditoria $a, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        if ($a->AUDI_RESULTADO !== 'error' || $a->AUDI_CORREGIDOAT) {
            return;
        }
        $a->fill(['AUDI_CORREGIDOAT' => now(), 'AUDI_CORREGIDOPOR' => $actor->nombre])->save();
        BitacoraServicio::registrar($a->BODE_ID, 'auditoria_corregida', "{$actor->nombre} corrigió el pallet del marbete #{$a->MARB_ID} auditado con error", [], $actor);
        TiempoReal::avisar($a->BODE_ID, 'auditoria', ['marbete' => $a->MARB_ID]);
    }
}

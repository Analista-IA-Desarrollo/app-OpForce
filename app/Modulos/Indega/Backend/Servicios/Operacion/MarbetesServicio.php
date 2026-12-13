<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Familia;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\MarbeteProducto;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Modelos\Sesion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Despacho\AuditoriaServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\MarbetesInventarioServicio;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Ciclo de vida del marbete (port de las funciones de firestore.ts): tomarlo de la cola, armarlo
 * (checklist, partes, incidencias, pausas) y terminarlo; más las acciones del supervisor y del
 * administrador (asignar, desasignar, complementar, resolver incidencias, cancelar).
 *
 * Las transacciones de Firestore se reemplazan por UPDATE condicionales y bloqueos de fila de
 * PostgreSQL: dos armadores que escanean la misma familia al tiempo nunca se llevan el mismo marbete.
 */
class MarbetesServicio
{
    // ─── Tomar / asignar ─────────────────────────────────────────────────────

    /**
     * El armador toma un marbete de la cola de SU familia: uno puntual ($marbeteId) o el siguiente
     * según su orden ($pref). Devuelve ['ok'=>true,'marbete'=>Marbete] o ['ok'=>false,'motivo'=>…].
     * Motivos: jornada_inactiva, jornada_pausada, ocupado, sin_familia, sin_acceso, sin_disponibles, ya_tomado, bloqueado.
     */
    public function tomar(Personal $armador, ?int $marbeteId = null, array $pref = []): array
    {
        $bodega = $armador->bodega;
        if (! $bodega->BODE_JORNADAACTIVA) {
            return ['ok' => false, 'motivo' => 'jornada_inactiva'];
        }
        if ($bodega->jornadaPausada()) {
            return ['ok' => false, 'motivo' => 'jornada_pausada'];
        }
        if ($this->enCursoDe($armador)) {
            return ['ok' => false, 'motivo' => 'ocupado'];
        }
        if (! $armador->FAMI_ID) {
            return ['ok' => false, 'motivo' => 'sin_familia'];
        }

        if ($marbeteId) {
            $m = Marbete::find($marbeteId);
            if (! $m || (int) $m->BODE_ID !== (int) $armador->BODE_ID) {
                return ['ok' => false, 'motivo' => 'ya_tomado'];
            }
            if ((int) $m->FAMI_ID !== (int) $armador->FAMI_ID) {
                return ['ok' => false, 'motivo' => 'sin_acceso'];
            }
            if (BloqueosServicio::de($m)) {
                return ['ok' => false, 'motivo' => 'bloqueado'];
            }
            $candidatos = collect([$m]);
        } else {
            // Lo bloqueado (SKU, marbete o camión) no entra a la cola.
            $cola = Marbete::with('productos')->delTurno()->enCola()->where('FAMI_ID', $armador->FAMI_ID)->get()->reject(fn ($m) => BloqueosServicio::de($m))->values();
            $candidatos = OrdenArmadoServicio::ordenarCola($cola, OrdenArmadoServicio::pref($pref), $bodega->cfg('skusPrioritarios', []) ?: []);
            if ($candidatos->isEmpty()) {
                return ['ok' => false, 'motivo' => 'sin_disponibles'];
            }
        }

        $ahora = now();
        foreach ($candidatos as $c) {
            // Toma atómica: solo si TODAVÍA sigue libre (si otro lo tomó un instante antes, se prueba el siguiente).
            $ok = Marbete::whereKey($c->MARB_ID)->where('MARB_ESTADO', 'pending')->whereNull('PERS_ID')->where('MARB_ARCHIVADO', false)
                ->update(['PERS_ID' => $armador->PERS_ID, 'MARB_ESTADO' => 'active', 'MARB_ASIGNADOAT' => $ahora, 'MARB_INICIOAT' => $ahora,
                    'MARB_TOMADOAT' => $ahora, 'MARB_PAUSAMS' => 0, 'MARB_PAUSAS' => 0, 'MARB_PAUSASDETALLE' => null, 'MARB_PAUSADOAT' => null, 'MARB_PAUSAMOTIVO' => null,
                    'MARB_MODIFICADOPOR' => Actor::actual()->usuario ?? 'SYSTEM', 'MARB_FECHAMODIFICADO' => $ahora]);
            if (! $ok) {
                continue;
            }
            $m = $c->fresh(['familia', 'productos']);
            $this->abrirSesion($m, $armador, $ahora);
            $this->marcarLlegada($armador, $m->familia?->FAMI_CODIGO);
            BitacoraServicio::registrar($m->BODE_ID, 'membrete_claimed', "{$armador->nombre} tomó el marbete {$m->MARB_CODIGO} en la zona {$m->familia?->FAMI_CODIGO}",
                ['familia' => $m->familia?->FAMI_CODIGO, 'persona' => $armador->PERS_ID, 'personaNombre' => $armador->nombre]);
            $this->refrescarEstadoFamilia($m->familia);
            TiempoReal::avisar($m->BODE_ID, 'marbete', ['id' => $m->MARB_ID]);

            return ['ok' => true, 'marbete' => $m];
        }

        return ['ok' => false, 'motivo' => $marbeteId ? 'ya_tomado' : 'sin_disponibles'];
    }

    /**
     * El supervisor (o el administrador) le asigna a un armador un marbete de la cola.
     * El marbete debe seguir libre y el armador no puede tener otro en curso.
     */
    public function asignar(Marbete $m, Personal $armador, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        if ($this->enCursoDe($armador)) {
            return ['ok' => false, 'motivo' => 'ocupado'];
        }
        if (BloqueosServicio::de($m)) {
            return ['ok' => false, 'motivo' => 'bloqueado'];
        }
        $ahora = now();
        $ok = Marbete::whereKey($m->MARB_ID)->where('MARB_ESTADO', 'pending')->whereNull('PERS_ID')
            ->update(['PERS_ID' => $armador->PERS_ID, 'MARB_ESTADO' => 'active', 'MARB_ASIGNADOAT' => $ahora, 'MARB_INICIOAT' => $ahora,
                'MARB_ASIGNADOPOR' => $actor->nombre, 'MARB_PAUSAMS' => 0, 'MARB_PAUSAS' => 0, 'MARB_PAUSASDETALLE' => null, 'MARB_PAUSADOAT' => null, 'MARB_PAUSAMOTIVO' => null,
                'MARB_MODIFICADOPOR' => $actor->usuario ?? 'SYSTEM', 'MARB_FECHAMODIFICADO' => $ahora]);
        if (! $ok) {
            return ['ok' => false, 'motivo' => 'ya_tomado'];
        }
        $m->refresh();
        $this->abrirSesion($m, $armador, $ahora);
        BitacoraServicio::registrar($m->BODE_ID, 'membrete_assigned', "{$actor->nombre} le asignó el marbete {$m->MARB_CODIGO} a {$armador->nombre}",
            ['familia' => $m->familia?->FAMI_CODIGO, 'persona' => $armador->PERS_ID, 'personaNombre' => $armador->nombre], $actor);
        $this->refrescarEstadoFamilia($m->familia);
        TiempoReal::avisar($m->BODE_ID, 'asignado', ['id' => $m->MARB_ID, 'armador' => $armador->PERS_ID]);

        return ['ok' => true, 'marbete' => $m];
    }

    /** El administrador le quita el marbete al armador: vuelve a la cola, limpio. */
    public function desasignar(Marbete $m, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        $anterior = $m->armador;
        DB::transaction(function () use ($m) {
            Sesion::where('MARB_ID', $m->MARB_ID)->whereNull('SESI_FIN')->update(['SESI_FIN' => now()]);
            $m->fill(['PERS_ID' => null, 'MARB_ESTADO' => 'pending', 'MARB_ASIGNADOAT' => null, 'MARB_INICIOAT' => null, 'MARB_FINAT' => null,
                'MARB_TOMADOAT' => null, 'MARB_ASIGNADOPOR' => null, 'MARB_PAUSADOAT' => null, 'MARB_PAUSAMOTIVO' => null,
                'MARB_PAUSAMS' => 0, 'MARB_PAUSAS' => 0, 'MARB_PAUSASDETALLE' => null])->save();
        });
        $quien = $anterior?->nombre ?? 'desconocido';
        BitacoraServicio::registrar($m->BODE_ID, 'membrete_assigned', "{$quien} desasignado del marbete {$m->MARB_CODIGO} por el admin",
            ['familia' => $m->familia?->FAMI_CODIGO, 'persona' => $anterior?->PERS_ID, 'personaNombre' => $quien], $actor);
        $this->refrescarEstadoFamilia($m->familia);
        TiempoReal::avisar($m->BODE_ID, 'marbete', ['id' => $m->MARB_ID]);
    }

    public function cancelar(Marbete $m, ?string $motivo = null, ?Actor $actor = null): void
    {
        $m->fill(['MARB_ESTADO' => 'cancelled', 'MARB_FINAT' => now(), 'MARB_PAUSADOAT' => null])->save();
        Sesion::where('MARB_ID', $m->MARB_ID)->whereNull('SESI_FIN')->update(['SESI_FIN' => now()]);
        BitacoraServicio::registrar($m->BODE_ID, 'membrete_cancelled', "Marbete {$m->MARB_CODIGO} cancelado".($motivo ? ": {$motivo}" : ''), ['familia' => $m->familia?->FAMI_CODIGO], $actor);
        $this->refrescarEstadoFamilia($m->familia);
        // Inventario: lo que el marbete tenía descontado vuelve.
        app(MarbetesInventarioServicio::class)->sincronizarSeguro($m->fresh());
        TiempoReal::avisar($m->BODE_ID, 'marbete', ['id' => $m->MARB_ID]);
    }

    // ─── Cambio rápido de estado (administrador) ───────────────────────────────

    const ESTADOS_MANUALES = ['pending', 'completed', 'cancelled'];

    /**
     * El administrador ajusta el estado a mano desde la tabla de marbetes:
     *  - completed: se da por armado. Los productos sin cerrar quedan listos. Si estaba en curso se termina
     *    normal (con sus tiempos); si nunca se empezó, queda con tiempo 0 (no cuenta en rendimiento).
     *  - pending: vuelve a la cola limpio (sin armador, tiempos, productos marcados, recogido ni revisión).
     *    Sirve para reabrir uno completado o cancelado por error.
     *  - cancelled: igual que cancelar.
     * El inventario sigue al estado (MarbetesInventarioServicio). Devuelve null si cambió o el motivo si no.
     */
    public function cambiarEstado(Marbete $m, string $estado, ?Actor $actor = null): ?string
    {
        $actor ??= Actor::actual();
        if ($m->MARB_ESTADO === $estado) {
            return null;
        }
        if ($estado === 'cancelled') {
            $this->cancelar($m, 'ajuste manual', $actor);

            return null;
        }
        if ($estado === 'pending') {
            $this->reabrir($m, $actor);

            return null;
        }
        if (BloqueosServicio::de($m)) {
            return 'bloqueado';
        }
        $ahora = now();
        $m->productos()->get()->reject(fn (MarbeteProducto $p) => $p->cerrado())
            ->each(fn (MarbeteProducto $p) => $p->fill(['MAPR_ESTADO' => $p->tieneIncidencia() ? $p->MAPR_ESTADO : 'completed', 'MAPR_COMPLETADOAT' => $ahora])->save());
        if ($m->MARB_ESTADO === 'active') {
            $r = $this->terminar($m->fresh());

            return $r['ok'] ? null : $r['motivo'];
        }
        // Pendiente o cancelado → completado sin haberse armado en el sistema: tiempo 0.
        DB::transaction(function () use ($m, $ahora) {
            Sesion::where('MARB_ID', $m->MARB_ID)->whereNull('SESI_FIN')->update(['SESI_FIN' => $ahora]);
            $m->fill(['MARB_ESTADO' => 'completed', 'MARB_INICIOAT' => $m->MARB_INICIOAT ?? $ahora, 'MARB_FINAT' => $ahora, 'MARB_DURACIONMS' => 0,
                'MARB_PAUSAMS' => 0, 'MARB_PAUSADOAT' => null])->save();
        });
        BitacoraServicio::registrar($m->BODE_ID, 'membrete_completed', "{$actor->nombre} marcó el marbete {$m->MARB_CODIGO} como completado (ajuste manual)",
            ['familia' => $m->familia?->FAMI_CODIGO, 'cantidad' => $m->MARB_TOTALUNIDADES, 'manual' => true], $actor);
        $this->refrescarEstadoFamilia($m->familia);
        app(MarbetesInventarioServicio::class)->sincronizarSeguro($m->fresh());
        TiempoReal::avisar($m->BODE_ID, 'terminado', ['id' => $m->MARB_ID]);

        return null;
    }

    /** Vuelve el marbete a la cola como recién cargado (reabrir un completado o cancelado, o soltar uno en curso). */
    public function reabrir(Marbete $m, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        $antes = $m->MARB_ESTADO;
        $armador = $m->armador;
        DB::transaction(function () use ($m) {
            Sesion::where('MARB_ID', $m->MARB_ID)->whereNull('SESI_FIN')->update(['SESI_FIN' => now()]);
            $m->productos()->update(['MAPR_ESTADO' => 'pending', 'MAPR_COMPLETADOAT' => null, 'MAPR_CANTIDADREAL' => null, 'MAPR_PARTES' => null,
                'MAPR_INCIDENCIAAT' => null, 'MAPR_INCIDENCIANOTA' => null, 'MAPR_INCIDENCIARESUELTAAT' => null, 'MAPR_INCIDENCIARESUELTAPOR' => null, 'MAPR_INCIDENCIARESOLUCION' => null]);
            $m->fill(['PERS_ID' => null, 'MARB_ESTADO' => 'pending', 'MARB_ASIGNADOAT' => null, 'MARB_INICIOAT' => null, 'MARB_FINAT' => null, 'MARB_TOMADOAT' => null,
                'MARB_ASIGNADOPOR' => null, 'MARB_DURACIONMS' => null, 'MARB_PAUSADOAT' => null, 'MARB_PAUSAMOTIVO' => null, 'MARB_PAUSAMS' => 0, 'MARB_PAUSAS' => 0,
                'MARB_PAUSASDETALLE' => null, 'MARB_RECOGIDOAT' => null, 'MARB_RECOGIDOPOR' => null, 'MARB_REVISADOAT' => null, 'MARB_REVISADOPOR' => null,
                'MARB_REVISIONNOTA' => null, 'MARB_ARCHIVADO' => false, 'MARB_ARCHIVADOAT' => null, 'MARB_AUDITAR' => false])->save();
        });
        $de = ['active' => 'en proceso', 'completed' => 'completado', 'cancelled' => 'cancelado'][$antes] ?? $antes;
        BitacoraServicio::registrar($m->BODE_ID, 'membrete_assigned', "{$actor->nombre} devolvió a pendiente el marbete {$m->MARB_CODIGO} (estaba {$de})",
            ['familia' => $m->familia?->FAMI_CODIGO, 'persona' => $armador?->PERS_ID, 'personaNombre' => $armador?->nombre], $actor);
        if ($armador && $antes === 'completed') {
            app(EstadisticasArmadorServicio::class)->guardar($armador);
        }
        $this->refrescarEstadoFamilia($m->familia);
        app(MarbetesInventarioServicio::class)->sincronizarSeguro($m->fresh());
        TiempoReal::avisar($m->BODE_ID, 'marbete', ['id' => $m->MARB_ID]);
    }

    // ─── Checklist ───────────────────────────────────────────────────────────

    /**
     * Marca un producto (markMembreteProduct de firestore.ts):
     *  - completed: listo. Si tenía incidencia, la conserva (el supervisor la sigue viendo).
     *    Si lo venía poniendo por partes, pone lo que faltaba.
     *  - incident: reporta un problema con nota. NO completa el producto: queda sin completar.
     *  - pending: deshacer. Un producto con incidencia ya completado vuelve a «sin completar» y la
     *    incidencia sigue; cualquier otro vuelve a pendiente limpio.
     * Un cambio que no aplica (completar lo ya listo, reportar dos veces) no hace nada.
     */
    public function marcarProducto(MarbeteProducto $p, string $estado, ?string $nota = null, ?int $cantidadReal = null, ?int $at = null): MarbeteProducto
    {
        $m = $p->marbete;
        $ahora = $this->momento($m, $at);
        $listo = $p->listo();
        $conInc = $p->tieneIncidencia();
        $permitido = match ($estado) {
            'pending' => $listo || $conInc,
            'completed' => ! $listo,
            default => ! $listo && ! $conInc,
        };
        if (! $permitido) {
            return $p;
        }
        if ($estado === 'pending') {
            $limpio = ['MAPR_COMPLETADOAT' => null, 'MAPR_PARTES' => null, 'MAPR_CANTIDADREAL' => null];
            if (! ($conInc && $listo)) {
                $limpio += ['MAPR_ESTADO' => 'pending', 'MAPR_INCIDENCIANOTA' => null, 'MAPR_INCIDENCIAAT' => null, 'MAPR_INCIDENCIARESUELTAAT' => null,
                    'MAPR_INCIDENCIARESUELTAPOR' => null, 'MAPR_INCIDENCIARESOLUCION' => null];
            }
            $p->fill($limpio)->save();
            if ($conInc) {
                $this->refrescarEstadoFamilia($m->familia);
            }
            TiempoReal::avisar($m->BODE_ID, 'producto', ['marbete' => $m->MARB_ID]);

            return $p;
        }
        if ($estado === 'incident') {
            $p->fill(['MAPR_ESTADO' => 'incident', 'MAPR_INCIDENCIAAT' => RelojServicio::fecha($ahora), 'MAPR_INCIDENCIANOTA' => $nota, 'MAPR_COMPLETADOAT' => null]);
        } else {
            $p->MAPR_ESTADO = $conInc ? 'incident' : 'completed';
            $p->MAPR_COMPLETADOAT = RelojServicio::fecha($ahora);
        }
        if ($estado === 'completed' && $p->MAPR_PARTES && $cantidadReal === null) {
            $faltan = $p->cajasFaltan();
            if ($faltan > 0) {
                $this->aplicarParte($p, $faltan, null, $ahora);
            }
        } elseif ($cantidadReal !== null) {
            $p->MAPR_CANTIDADREAL = $cantidadReal;
        }
        $p->save();

        $familia = $m->familia?->FAMI_CODIGO;
        BitacoraServicio::registrar($m->BODE_ID, $estado === 'completed' ? 'membrete_product_completed' : 'membrete_product_incident',
            $estado === 'completed' ? "Producto {$p->MAPR_CODIGO} completado en {$m->MARB_CODIGO}".($conInc ? ' (tenía incidencia)' : '') : "Incidencia en {$p->MAPR_CODIGO}: ".($nota ?: 'sin detalle'),
            ['familia' => $familia, 'persona' => $m->PERS_ID, 'personaNombre' => $m->armador?->nombre]);
        if ($estado === 'incident') {
            $this->refrescarEstadoFamilia($m->familia);
        }
        TiempoReal::avisar($m->BODE_ID, $estado === 'incident' ? 'incidencia' : 'producto', ['marbete' => $m->MARB_ID]);

        return $p;
    }

    /**
     * Hora de un cambio. Si el celular lo hizo sin señal y lo envía después, trae la hora en que
     * se hizo (`at`): se respeta, pero nunca antes de que empezara el marbete ni en el futuro.
     */
    protected function momento(Marbete $m, ?int $at): int
    {
        $ahora = RelojServicio::ahoraMs();
        if (! $at) {
            return $ahora;
        }

        return max(min($at, $ahora), $m->ms('MARB_INICIOAT') ?? $at);
    }

    /** Desglose: pone una parte de la cantidad («12 en la capa 1»); cantidad < 0 deshace la última. */
    public function ponerParte(MarbeteProducto $p, int $cantidad, ?int $capa = null, ?int $at = null): MarbeteProducto
    {
        $m = $p->marbete;
        if ($cantidad < 0) {
            $partes = array_slice($p->MAPR_PARTES ?? [], 0, -1);
            $estado = $p->tieneIncidencia() ? 'incident' : 'pending';
            $p->fill($partes
                ? ['MAPR_PARTES' => $partes, 'MAPR_CANTIDADREAL' => array_sum(array_column($partes, 'cantidad')), 'MAPR_ESTADO' => $estado, 'MAPR_COMPLETADOAT' => null]
                : ['MAPR_PARTES' => null, 'MAPR_CANTIDADREAL' => null, 'MAPR_ESTADO' => $estado, 'MAPR_COMPLETADOAT' => null])->save();
        } elseif ($p->listo()) {
            return $p;
        } else {
            $this->aplicarParte($p, $cantidad, $capa, $this->momento($m, $at));
            $p->save();
            BitacoraServicio::registrar($m->BODE_ID, $p->MAPR_ESTADO === 'completed' ? 'membrete_product_completed' : 'membrete_product_parte',
                "{$p->MAPR_CODIGO}: puso {$cantidad}".($capa ? " en la capa {$capa}" : '')." ({$p->MAPR_CANTIDADREAL}/{$p->MAPR_CANTIDAD}) en {$m->MARB_CODIGO}",
                ['familia' => $m->familia?->FAMI_CODIGO, 'persona' => $m->PERS_ID, 'personaNombre' => $m->armador?->nombre]);
        }
        TiempoReal::avisar($m->BODE_ID, 'producto', ['marbete' => $m->MARB_ID]);

        return $p;
    }

    /** Suma una parte; si las partes llegan a la cantidad pedida, el producto queda listo. */
    protected function aplicarParte(MarbeteProducto $p, int $cantidad, ?int $capa, int $at): void
    {
        $n = max(0, $cantidad);
        if (! $n) {
            return;
        }
        $partes = $p->MAPR_PARTES ?? [];
        $partes[] = array_filter(['cantidad' => $n, 'at' => $at, 'capa' => $capa ?: null], fn ($v) => $v !== null);
        $total = array_sum(array_column($partes, 'cantidad'));
        $completo = $total >= (int) $p->MAPR_CANTIDAD;
        $p->MAPR_PARTES = $partes;
        $p->MAPR_CANTIDADREAL = $total;
        // Con incidencia reportada, el producto conserva ese estado (el supervisor la sigue viendo).
        $p->MAPR_ESTADO = $p->MAPR_ESTADO === 'incident' ? 'incident' : ($completo ? 'completed' : 'pending');
        $p->MAPR_COMPLETADOAT = $completo ? RelojServicio::fecha($at) : null;
    }

    public function feedbackPlan(Marbete $m, bool $ok, ?string $motivo = null): void
    {
        $m->MARB_PLANFEEDBACK = array_filter(['ok' => $ok, 'motivo' => $motivo ?: null, 'at' => RelojServicio::ahoraMs()], fn ($v) => $v !== null);
        $m->save();
    }

    /**
     * «Complementar marbete»: el administrador agrega productos, cambia cantidades o quita productos
     * que aún no se han marcado. Lo agregado queda marcado (AGREGADO) para que el armador lo vea.
     *
     * @param  array{agregar?:array<int,array{codigo:string,descripcion?:string,cantidad:int}>, cantidades?:array<int,int>, quitar?:array<int,int>}  $cambios
     *                                                                                                                                                         (cantidades y quitar se indexan por MAPR_ID)
     */
    public function complementar(Marbete $m, array $cambios, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        $res = DB::transaction(function () use ($m, $cambios, $actor) {
            $m = Marbete::whereKey($m->MARB_ID)->lockForUpdate()->firstOrFail();
            if (in_array($m->MARB_ESTADO, ['completed', 'cancelled'], true)) {
                throw new \DomainException('El marbete ya está terminado o cancelado: no se puede complementar.');
            }
            $productos = $m->productos()->get()->keyBy('MAPR_ID');
            $ahora = now();
            $cambiados = 0;
            foreach ($cambios['cantidades'] ?? [] as $id => $c) {
                $p = $productos[$id] ?? null;
                $c = (int) round($c);
                if ($p && $p->pendiente() && $c > 0 && $c !== (int) $p->MAPR_CANTIDAD) {
                    $p->update(['MAPR_CANTIDAD' => $c]);
                    $cambiados++;
                }
            }
            $quitados = 0;
            foreach (array_unique($cambios['quitar'] ?? []) as $id) {
                $p = $productos[$id] ?? null;
                if ($p && $p->pendiente()) {
                    $p->update(['MAPR_QUITADOAT' => $ahora]);
                    $quitados++;
                }
            }
            $orden = (int) $m->todosLosProductos()->max('MAPR_ORDEN');
            $agregados = 0;
            foreach ($cambios['agregar'] ?? [] as $a) {
                $codigo = trim((string) ($a['codigo'] ?? ''));
                $cant = (int) round($a['cantidad'] ?? 0);
                if ($codigo === '' || $cant <= 0) {
                    continue;
                }
                $m->todosLosProductos()->create([
                    'MAPR_ORDEN' => ++$orden, 'MAPR_CODIGO' => $codigo, 'MAPR_DESCRIPCION' => trim((string) ($a['descripcion'] ?? '')) ?: $codigo,
                    'MAPR_CANTIDAD' => $cant, 'MAPR_ESTADO' => 'pending', 'MAPR_AGREGADOAT' => $ahora->copy()->addMilliseconds($agregados), 'MAPR_AGREGADOPOR' => $actor->nombre,
                ]);
                $agregados++;
            }
            $m->recalcularTotales();
            if ($m->MARB_TOTALPRODUCTOS === 0) {
                throw new \DomainException('El marbete no puede quedar sin productos.');
            }
            $m->save();

            return ['agregados' => $agregados, 'cambiados' => $cambiados, 'quitados' => $quitados];
        });
        $partes = array_filter([
            $res['agregados'] ? "agregó {$res['agregados']} producto(s)" : null,
            $res['cambiados'] ? "cambió {$res['cambiados']} cantidad(es)" : null,
            $res['quitados'] ? "quitó {$res['quitados']}" : null,
        ]);
        if ($partes) {
            // Inventario: el descuento sigue a las cantidades nuevas del marbete.
            app(MarbetesInventarioServicio::class)->sincronizarSeguro($m->fresh());
            BitacoraServicio::registrar($m->BODE_ID, 'membrete_complementado', "{$actor->nombre} complementó el marbete {$m->MARB_CODIGO}: ".implode(', ', $partes),
                ['familia' => $m->familia?->FAMI_CODIGO, 'persona' => $m->PERS_ID, 'personaNombre' => $m->armador?->nombre], $actor);
            TiempoReal::avisar($m->BODE_ID, 'complemento', ['marbete' => $m->MARB_ID, 'armador' => $m->PERS_ID]);
        }

        return $res;
    }

    /** El administrador da por resuelta una incidencia (el producto sigue «incident» como historial). */
    public function resolverIncidencia(MarbeteProducto $p, ?string $nota = null, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        if ($p->MAPR_ESTADO !== 'incident') {
            return;
        }
        $p->fill(['MAPR_INCIDENCIARESUELTAAT' => now(), 'MAPR_INCIDENCIARESUELTAPOR' => $actor->nombre, 'MAPR_INCIDENCIARESOLUCION' => $nota])->save();
        $m = $p->marbete;
        BitacoraServicio::registrar($m->BODE_ID, 'membrete_product_incident_resolved',
            "Incidencia resuelta en {$p->MAPR_CODIGO} ({$m->familia?->FAMI_CODIGO})".($nota ? ": {$nota}" : ''),
            ['familia' => $m->familia?->FAMI_CODIGO, 'persona' => $m->PERS_ID, 'personaNombre' => $m->armador?->nombre], $actor);
        $this->refrescarEstadoFamilia($m->familia);
        TiempoReal::avisar($m->BODE_ID, 'incidencia', ['marbete' => $m->MARB_ID]);
    }

    // ─── Pausas ──────────────────────────────────────────────────────────────

    /**
     * Pausa el marbete con un motivo configurado (o sin motivo). Respeta el máximo de veces por turno.
     * Devuelve ['ok'=>bool, 'motivo'=>…].
     */
    public function pausar(Marbete $m, ?string $motivoId): array
    {
        $bodega = $m->bodega;
        if ($m->MARB_ESTADO !== 'active' || $m->MARB_PAUSADOAT) {
            return ['ok' => false, 'motivo' => 'no_activo'];
        }
        $ahora = RelojServicio::ahoraMs();
        if (RelojServicio::enAlmuerzo($ahora, $bodega->almuerzo())) {
            return ['ok' => false, 'motivo' => 'almuerzo'];
        }
        $motivo = null;
        if ($motivoId) {
            $motivo = collect($bodega->motivosPausa())->firstWhere('id', $motivoId);
            if (! $motivo) {
                return ['ok' => false, 'motivo' => 'motivo_invalido'];
            }
            if (! empty($motivo['maxPorTurno']) && $this->usosMotivo($m->armador, $motivoId) >= $motivo['maxPorTurno']) {
                return ['ok' => false, 'motivo' => 'motivo_agotado', 'max' => $motivo['maxPorTurno'], 'nombre' => $motivo['nombre']];
            }
        }
        $m->fill([
            'MARB_PAUSADOAT' => RelojServicio::fecha($ahora),
            'MARB_PAUSAMOTIVO' => $motivo ? ['id' => $motivo['id'], 'nombre' => $motivo['nombre'], 'minutos' => (int) $motivo['minutos']] : null,
            'MARB_PAUSAS' => (int) $m->MARB_PAUSAS + 1,
        ])->save();
        TiempoReal::avisar($m->BODE_ID, 'pausa', ['marbete' => $m->MARB_ID]);

        return ['ok' => true];
    }

    /** Cierra la pausa abierta: descuenta hasta lo permitido; el exceso cuenta como trabajo. */
    public function reanudar(Marbete $m, ?int $hasta = null): void
    {
        if (! $m->MARB_PAUSADOAT) {
            return;
        }
        if (($m->MARB_PAUSAMOTIVO['id'] ?? null) === BloqueosServicio::MOTIVO_PAUSA && BloqueosServicio::de($m)) {
            throw new \DomainException('Este marbete está bloqueado: se reanuda solo cuando lo desbloqueen.');
        }
        $this->cerrarPausaAbierta($m, $hasta ?? RelojServicio::ahoraMs());
        $m->save();
        TiempoReal::avisar($m->BODE_ID, 'pausa', ['marbete' => $m->MARB_ID]);
    }

    protected function cerrarPausaAbierta(Marbete $m, int $hasta): void
    {
        $desde = $m->ms('MARB_PAUSADOAT');
        $mot = $m->MARB_PAUSAMOTIVO;
        $c = RelojServicio::cerrarPausa($desde, $hasta, $m->bodega->almuerzo(), $mot['minutos'] ?? null);
        $detalle = $m->MARB_PAUSASDETALLE ?? [];
        $detalle[] = ['motivoId' => $mot['id'] ?? 'sin-motivo', 'nombre' => $mot['nombre'] ?? 'Pausa', 'minutos' => (int) ($mot['minutos'] ?? 0),
            'desde' => $desde, 'hasta' => $hasta, 'ms' => $c['ms'], 'excesoMs' => $c['excesoMs']];
        $m->MARB_PAUSAMS = (int) $m->MARB_PAUSAMS + $c['descontadaMs'];
        $m->MARB_PAUSASDETALLE = $detalle;
        $m->MARB_PAUSADOAT = null;
        $m->MARB_PAUSAMOTIVO = null;
    }

    /** Cuántas veces usó el armador ese motivo en el turno (marbetes no archivados). */
    public function usosMotivo(?Personal $armador, string $motivoId): int
    {
        if (! $armador) {
            return 0;
        }

        return static::contarUsosMotivos(Marbete::delTurno()->where('PERS_ID', $armador->PERS_ID)->get(['MARB_PAUSASDETALLE', 'MARB_PAUSAMOTIVO']))[$motivoId] ?? 0;
    }

    /** Usos de cada motivo de pausa en unos marbetes (pausas cerradas + la abierta): [motivoId => veces]. */
    public static function contarUsosMotivos(iterable $marbetes): array
    {
        $n = [];
        foreach ($marbetes as $mm) {
            foreach ($mm->MARB_PAUSASDETALLE ?? [] as $p) {
                if (isset($p['motivoId'])) {
                    $n[$p['motivoId']] = ($n[$p['motivoId']] ?? 0) + 1;
                }
            }
            if ($id = $mm->MARB_PAUSAMOTIVO['id'] ?? null) {
                $n[$id] = ($n[$id] ?? 0) + 1;
            }
        }

        return $n;
    }

    // ─── Terminar ────────────────────────────────────────────────────────────

    /**
     * Termina el marbete. Checklist completo: cada producto listo; uno con incidencia sin completar
     * solo deja terminar cuando el supervisor ya respondió la incidencia.
     * Guarda la duración BRUTA y el tiempo no productivo (pausas + almuerzo); cierra la sesión,
     * actualiza el promedio de la familia y los indicadores del armador.
     */
    public function terminar(Marbete $m): array
    {
        $abiertos = $m->productos()->get()->reject(fn (MarbeteProducto $p) => $p->cerrado());
        if ($abiertos->isNotEmpty()) {
            $conInc = $abiertos->filter(fn (MarbeteProducto $p) => $p->tieneIncidencia())->count();

            return ['ok' => false, 'motivo' => 'faltan', 'faltan' => $abiertos->count() - $conInc, 'conIncidencia' => $conInc];
        }
        if ($m->MARB_ESTADO !== 'active') {
            return ['ok' => false, 'motivo' => 'no_activo'];
        }
        if (BloqueosServicio::de($m)) {
            return ['ok' => false, 'motivo' => 'bloqueado'];
        }
        $bodega = $m->bodega;
        $alm = $bodega->almuerzo();
        $fin = RelojServicio::ahoraMs();

        $resumen = DB::transaction(function () use ($m, $alm, $fin, $bodega) {
            if ($m->MARB_PAUSADOAT) {
                $this->cerrarPausaAbierta($m, $fin);
            }
            $inicio = $m->ms('MARB_INICIOAT') ?? $fin;
            $reloj = ['startedAt' => $inicio, 'pauseMs' => (int) $m->MARB_PAUSAMS, 'pausedAt' => null];
            $efectivo = RelojServicio::tiempoEfectivoMs($reloj, $fin, $alm);
            $noProductivo = RelojServicio::tiempoNoProductivoMs($reloj, $fin, $alm);
            $bruto = max(0, $fin - $inicio);
            $m->fill(['MARB_ESTADO' => 'completed', 'MARB_FINAT' => RelojServicio::fecha($fin), 'MARB_DURACIONMS' => $bruto, 'MARB_PAUSAMS' => $noProductivo])->save();
            // Muestra de auditoría antes de cargar (1 de cada N; más alta para nuevos o con errores recientes).
            $m->forceFill(['MARB_AUDITAR' => app(AuditoriaServicio::class)->elegir($m)])->save();

            Sesion::where('MARB_ID', $m->MARB_ID)->whereNull('SESI_FIN')->update([
                'SESI_FIN' => RelojServicio::fecha($fin), 'SESI_DURACION' => intdiv($efectivo, 1000), 'SESI_PAUSAMS' => $noProductivo, 'SESI_PAUSAS' => (int) $m->MARB_PAUSAS,
            ]);
            $this->actualizarPromedioFamilia($m->familia, intdiv($efectivo, 1000));

            $regla = TiempoEsperadoServicio::deBodega($bodega);
            $codigoFam = $m->familia?->FAMI_CODIGO;

            return [
                'code' => $m->MARB_CODIGO,
                'zona' => $codigoFam,
                'min' => $efectivo / 60000,
                'segundos' => intdiv($efectivo, 1000),
                'esperado' => $regla->minutosDe((int) $m->MARB_TOTALUNIDADES, $codigoFam, $m->MARB_KITTIPO, $m->MARB_KITS),
                'unidades' => (int) $m->MARB_TOTALUNIDADES,
                'excesoPausaMin' => array_sum(array_column($m->MARB_PAUSASDETALLE ?? [], 'excesoMs')) / 60000,
                'pendientesFamilia' => Marbete::delTurno()->enCola()->where('FAMI_ID', $m->FAMI_ID)->count(),
            ];
        });

        BitacoraServicio::registrar($m->BODE_ID, 'membrete_completed',
            "Marbete {$m->MARB_CODIGO} completado por ".($m->armador?->nombre ?? 'armador')." en zona {$resumen['zona']} (".round($resumen['min']).' min)',
            ['familia' => $resumen['zona'], 'persona' => $m->PERS_ID, 'personaNombre' => $m->armador?->nombre, 'cantidad' => $m->MARB_TOTALUNIDADES]);
        if ($m->armador) {
            app(EstadisticasArmadorServicio::class)->guardar($m->armador);
        }
        $this->refrescarEstadoFamilia($m->familia);
        // Inventario: queda descontado lo que de verdad se armó (lo que no se armó vuelve).
        app(MarbetesInventarioServicio::class)->sincronizarSeguro($m->fresh());
        TiempoReal::avisar($m->BODE_ID, 'terminado', ['id' => $m->MARB_ID]);

        return ['ok' => true, 'resumen' => $resumen];
    }

    // ─── Apoyo ───────────────────────────────────────────────────────────────

    public function enCursoDe(Personal $armador): ?Marbete
    {
        return Marbete::where('PERS_ID', $armador->PERS_ID)->where('MARB_ESTADO', 'active')->first();
    }

    protected function abrirSesion(Marbete $m, Personal $armador, Carbon $inicio): void
    {
        Sesion::create(['BODE_ID' => $m->BODE_ID, 'PERS_ID' => $armador->PERS_ID, 'FAMI_ID' => $m->FAMI_ID, 'MARB_ID' => $m->MARB_ID,
            'SESI_FAMILIACODIGO' => $m->familia?->FAMI_CODIGO ?? '', 'SESI_INICIO' => $inicio]);
    }

    /** Llegada del armador (una vez por día) al tomar su primer marbete. */
    protected function marcarLlegada(Personal $armador, ?string $familia): void
    {
        $hoy = now()->toDateString();
        if (($armador->PERS_ASISTENCIA['date'] ?? null) !== $hoy) {
            $armador->PERS_ASISTENCIA = ['date' => $hoy, 'startedAt' => RelojServicio::ahoraMs(), 'familiaCode' => $familia];
            $armador->save();
        }
    }

    /** Promedio ponderado de minutos por marbete de la familia (updateZoneAvgMinutes). */
    protected function actualizarPromedioFamilia(?Familia $f, int $segundos): void
    {
        if (! $f) {
            return;
        }
        $min = (int) round($segundos / 60);
        $n = (int) $f->FAMI_SESIONES;
        $f->FAMI_PROMEDIOMIN = $n > 0 ? (int) round(((int) $f->FAMI_PROMEDIOMIN * $n + $min) / ($n + 1)) : $min;
        $f->FAMI_SESIONES = $n + 1;
        $f->save();
    }

    /**
     * Estado de la familia derivado de sus marbetes del turno (el mapa la pinta con ese color):
     * incidencia abierta > en curso > en cola > al día > sin marbetes.
     */
    public function refrescarEstadoFamilia(?Familia $f): void
    {
        if (! $f) {
            return;
        }
        $q = Marbete::delTurno()->where('FAMI_ID', $f->FAMI_ID);
        $incidencia = MarbeteProducto::whereIn('MARB_ID', (clone $q)->select('MARB_ID'))->where('MAPR_ESTADO', 'incident')->whereNull('MAPR_INCIDENCIARESUELTAAT')->whereNull('MAPR_QUITADOAT')->exists();
        $estados = (clone $q)->pluck('MARB_ESTADO');
        $estado = match (true) {
            $incidencia => 'incident',
            $estados->contains('active') => 'active',
            $estados->contains('pending') => 'assigned',
            $estados->isNotEmpty() && $estados->every(fn ($e) => in_array($e, ['completed', 'cancelled'], true)) => 'done',
            default => 'idle',
        };
        if ($f->FAMI_ESTADO !== $estado && $f->FAMI_ESTADO !== 'paused') {
            $f->FAMI_ESTADO = $estado;
            $f->save();
        }
    }
}

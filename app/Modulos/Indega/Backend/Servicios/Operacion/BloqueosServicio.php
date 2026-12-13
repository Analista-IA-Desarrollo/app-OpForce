<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Bloqueo;
use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Illuminate\Support\Collection;

/**
 * Bloqueos (calidad, retiro, problema comercial): detienen un SKU, un marbete o un camión.
 *
 *  - Lo bloqueado sale de la cola: nadie lo toma ni se lo pueden asignar (MarbetesServicio).
 *  - Si alguien lo está armando, su marbete queda en pausa con motivo «Bloqueo» (no le corre el tiempo)
 *    y ve el aviso en el celular; al desbloquear se reanuda solo y lo de la cola vuelve a su lugar.
 *  - Bloquear un SKU afecta todos los marbetes del turno que lo traen.
 *  - Un camión bloqueado no puede cerrar su manifiesto ni salir: portería recibe la alerta.
 *  - Solo quien tiene «indega-bloquear» (admin o calidad) bloquea y desbloquea; todo queda en la bitácora.
 */
class BloqueosServicio
{
    const TIPOS = ['sku', 'marbete', 'camion'];

    const CATEGORIAS = ['calidad' => 'Calidad', 'retiro' => 'Retiro de producto', 'comercial' => 'Problema comercial', 'otro' => 'Otro'];

    /** Motivo de pausa que pone el bloqueo (sin tope de minutos: todo el bloqueo se descuenta). */
    const MOTIVO_PAUSA = 'bloqueo';

    protected static array $cache = [];

    public static function olvidar(): void
    {
        static::$cache = [];
    }

    /** Bloqueos vigentes de la bodega: ['sku' => [valor => Bloqueo], 'marbete' => […], 'camion' => […]]. */
    public static function activos(int $bodega): array
    {
        return static::$cache[$bodega] ??= Bloqueo::where('BODE_ID', $bodega)->whereNull('BLOQ_HASTA')->orderBy('BLOQ_DESDE')->get()
            ->groupBy('BLOQ_TIPO')->map(fn (Collection $g) => $g->keyBy('BLOQ_VALOR')->all())->all() + ['sku' => [], 'marbete' => [], 'camion' => []];
    }

    public static function claveCamion(Marbete $m): ?string
    {
        return T2::claveCamion($m->MARB_CAMION, $m->MARB_RUTA);
    }

    /** Bloqueo que detiene este marbete (el primero que aplique) o null. */
    public static function de(Marbete $m): ?Bloqueo
    {
        $a = static::activos((int) $m->BODE_ID);
        if (! $a['sku'] && ! $a['marbete'] && ! $a['camion']) {
            return null;
        }
        if ($b = $a['marbete'][(string) $m->MARB_ID] ?? null) {
            return $b;
        }
        if (($k = static::claveCamion($m)) && ($b = $a['camion'][$k] ?? null)) {
            return $b;
        }
        if ($a['sku']) {
            $productos = $m->relationLoaded('productos') ? $m->productos : $m->productos()->get(['MAPR_CODIGO']);
            foreach ($productos as $p) {
                if ($b = $a['sku'][OrdenArmadoServicio::normSku($p->MAPR_CODIGO)] ?? null) {
                    return $b;
                }
            }
        }

        return null;
    }

    public static function vista(?Bloqueo $b): ?array
    {
        return $b ? ['id' => $b->BLOQ_ID, 'tipo' => $b->BLOQ_TIPO, 'valor' => $b->BLOQ_VALOR, 'etiqueta' => $b->BLOQ_ETIQUETA,
            'categoria' => $b->BLOQ_CATEGORIA, 'motivo' => $b->BLOQ_MOTIVO, 'desde' => $b->ms('BLOQ_DESDE'), 'por' => $b->BLOQ_POR] : null;
    }

    /** ¿El camión (clave) está bloqueado? */
    public static function camionBloqueado(int $bodega, ?string $clave): ?Bloqueo
    {
        return $clave ? (static::activos($bodega)['camion'][$clave] ?? null) : null;
    }

    /** Marbetes del turno (en cola o en curso) que detiene un bloqueo. */
    public function afectados(Bloqueo $b): Collection
    {
        $q = Marbete::with(['productos', 'familia', 'armador.tercero', 'bodega'])->where('BODE_ID', $b->BODE_ID)->delTurno()->whereIn('MARB_ESTADO', ['pending', 'active']);
        if ($b->BLOQ_TIPO === 'marbete') {
            return $q->whereKey((int) $b->BLOQ_VALOR)->get();
        }
        $ms = $q->get();

        return $b->BLOQ_TIPO === 'camion'
            ? $ms->filter(fn ($m) => static::claveCamion($m) === $b->BLOQ_VALOR)->values()
            : $ms->filter(fn ($m) => $m->productos->contains(fn ($p) => OrdenArmadoServicio::normSku($p->MAPR_CODIGO) === $b->BLOQ_VALOR))->values();
    }

    /** Bloquea. $valor: SKU, id de marbete o clave de camión. Devuelve [bloqueo, afectados]. */
    public function bloquear(Bodega $bodega, string $tipo, string $valor, string $motivo, string $categoria = 'calidad', ?string $etiqueta = null, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        abort_unless(in_array($tipo, self::TIPOS, true), 422, 'Tipo de bloqueo no válido.');
        $valor = $tipo === 'sku' ? OrdenArmadoServicio::normSku($valor) : trim($valor);
        abort_if($valor === '' || trim($motivo) === '', 422, 'El bloqueo necesita qué bloquear y un motivo.');
        if (isset(static::activos($bodega->BODE_ID)[$tipo][$valor])) {
            throw new \DomainException('Eso ya está bloqueado.');
        }
        $b = Bloqueo::create(['BODE_ID' => $bodega->BODE_ID, 'BLOQ_TIPO' => $tipo, 'BLOQ_VALOR' => $valor, 'BLOQ_ETIQUETA' => $etiqueta ? mb_substr($etiqueta, 0, 150) : null,
            'BLOQ_CATEGORIA' => array_key_exists($categoria, self::CATEGORIAS) ? $categoria : 'otro', 'BLOQ_MOTIVO' => mb_substr(trim($motivo), 0, 300),
            'BLOQ_DESDE' => now(), 'BLOQ_POR' => $actor->nombre]);
        static::olvidar();

        $afectados = $this->afectados($b);
        $pausados = 0;
        foreach ($afectados->where('MARB_ESTADO', 'active') as $m) {
            if (! $m->MARB_PAUSADOAT) {
                $m->fill(['MARB_PAUSADOAT' => now(), 'MARB_PAUSAS' => (int) $m->MARB_PAUSAS + 1,
                    'MARB_PAUSAMOTIVO' => ['id' => self::MOTIVO_PAUSA, 'nombre' => 'Bloqueo: '.mb_substr($b->BLOQ_MOTIVO, 0, 60), 'minutos' => 0]])->save();
                $pausados++;
            }
        }
        $que = $this->describir($b);
        BitacoraServicio::registrar($bodega->BODE_ID, 'bloqueo', "{$actor->nombre} bloqueó {$que}: {$b->BLOQ_MOTIVO} ({$afectados->count()} marbete(s) afectados".($pausados ? ", {$pausados} en pausa" : '').')',
            ['cantidad' => $afectados->count()], $actor);
        foreach ($afectados->pluck('familia')->filter()->unique('FAMI_ID') as $f) {
            app(MarbetesServicio::class)->refrescarEstadoFamilia($f);
        }
        TiempoReal::avisar($bodega->BODE_ID, 'bloqueo', ['tipo' => $tipo]);

        return [$b, $afectados];
    }

    /** Levanta el bloqueo: lo de la cola vuelve a su lugar y los marbetes pausados por él se reanudan. */
    public function levantar(Bloqueo $b, ?string $nota = null, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        if ($b->BLOQ_HASTA) {
            return;
        }
        $afectados = $this->afectados($b);
        $b->fill(['BLOQ_HASTA' => now(), 'BLOQ_LEVANTADOPOR' => $actor->nombre, 'BLOQ_NOTALEVANTE' => $nota ? mb_substr($nota, 0, 300) : null])->save();
        static::olvidar();
        $marbetes = app(MarbetesServicio::class);
        foreach ($afectados->where('MARB_ESTADO', 'active') as $m) {
            if (($m->MARB_PAUSAMOTIVO['id'] ?? null) === self::MOTIVO_PAUSA && ! static::de($m)) {
                $marbetes->reanudar($m);
            }
        }
        BitacoraServicio::registrar($b->BODE_ID, 'desbloqueo', "{$actor->nombre} desbloqueó {$this->describir($b)}".($nota ? ": {$nota}" : ''), ['cantidad' => $afectados->count()], $actor);
        foreach ($afectados->pluck('familia')->filter()->unique('FAMI_ID') as $f) {
            $marbetes->refrescarEstadoFamilia($f);
        }
        TiempoReal::avisar($b->BODE_ID, 'bloqueo', ['tipo' => $b->BLOQ_TIPO]);
    }

    public function describir(Bloqueo $b): string
    {
        return match ($b->BLOQ_TIPO) {
            'sku' => 'el SKU '.$b->BLOQ_VALOR.($b->BLOQ_ETIQUETA ? " ({$b->BLOQ_ETIQUETA})" : ''),
            'marbete' => 'el marbete '.($b->BLOQ_ETIQUETA ?: '#'.$b->BLOQ_VALOR),
            default => 'el '.($b->BLOQ_ETIQUETA ?: T2::etiquetaCamion($b->BLOQ_VALOR)),
        };
    }

    /** Lista para el panel: vigentes primero, con cuántos marbetes detienen y cuánto llevan. */
    public function lista(Bodega $bodega, int $limite = 100): array
    {
        return Bloqueo::where('BODE_ID', $bodega->BODE_ID)->orderByRaw('"BLOQ_HASTA" IS NOT NULL')->orderByDesc('BLOQ_DESDE')->limit($limite)->get()
            ->map(fn ($b) => static::vista($b) + ['hasta' => $b->ms('BLOQ_HASTA'), 'levantadoPor' => $b->BLOQ_LEVANTADOPOR, 'notaLevante' => $b->BLOQ_NOTALEVANTE,
                'descripcion' => $this->describir($b), 'afectados' => $b->BLOQ_HASTA ? null : $this->afectados($b)->count()])->all();
    }
}

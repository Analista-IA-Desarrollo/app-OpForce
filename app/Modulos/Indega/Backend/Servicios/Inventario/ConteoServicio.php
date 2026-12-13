<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Conteo;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Modelos\Ubicacion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Conteos cíclicos del WMS. Las reglas (ABC, qué toca hoy, cómo queda un conteo) están en ReglasConteo.
 *
 *  - Plan del día: si está activo, cada día se eligen N líneas (ubicación + SKU + lote) por clase ABC y días desde
 *    el último conteo. Se genera solo al abrir la lista (como mucho cada 5 min) y completa el cupo del día.
 *  - Conteo ciego en el celular o en el panel. Esperado = saldo + lo comprometido por marbetes vivos que todavía
 *    está en el estante. No cuadra → se cuenta otra vez; sigue sin cuadrar → espera aprobación.
 *  - Aprobar = ajuste del kardex (motivo «Conteo físico», clave conteo:<id>): repetir no ajusta dos veces.
 */
class ConteoServicio
{
    /** Ubicaciones que se cuentan (las de devolución, averías, recepción y despacho son de paso). */
    const TIPOS = ['picking', 'reserva', 'piso'];

    /** Días de historia para la clase ABC. */
    const DIAS_ABC = 30;

    const MOTIVO = 'Conteo físico';

    public function __construct(protected InventarioServicio $inv) {}

    // ─── Plan ───────────────────────────────────────────────────────────────

    public static function plan(Bodega $b): array
    {
        return ['activo' => (bool) $b->cfg('conteoActivo', false), 'porDia' => (int) $b->cfg('conteoPorDia', ReglasConteo::POR_DIA),
            'dias' => ['A' => (int) $b->cfg('conteoDiasA', ReglasConteo::DIAS['A']), 'B' => (int) $b->cfg('conteoDiasB', ReglasConteo::DIAS['B']),
                'C' => (int) $b->cfg('conteoDiasC', ReglasConteo::DIAS['C'])]];
    }

    public function guardarPlan(Bodega $b, bool $activo, int $porDia, array $dias): array
    {
        $dias = array_map('intval', $dias);
        if ($e = ReglasConteo::validarPlan($porDia, $dias)) {
            throw new \DomainException($e);
        }
        $b->ajustarConfig(['conteoActivo' => $activo, 'conteoPorDia' => $porDia, 'conteoDiasA' => $dias['A'], 'conteoDiasB' => $dias['B'], 'conteoDiasC' => $dias['C']]);
        $b->save();
        Cache::forget('idg-conteo-gen:'.$b->BODE_ID);

        return self::plan($b);
    }

    // ─── Lectura ────────────────────────────────────────────────────────────

    protected function maestros(Bodega $b, array $skus): Collection
    {
        return MaestroProducto::where('BODE_ID', $b->BODE_ID)->whereIn('MAPM_SKU', array_values(array_unique($skus)))->get()->keyBy('MAPM_SKU');
    }

    /** Unidades despachadas por SKU en los últimos 30 días (marbetes, menos lo que volvió). */
    public function consumoSku(Bodega $b, int $dias = self::DIAS_ABC): array
    {
        $out = [];
        foreach (DB::table('IDG_KARDEX')->where('BODE_ID', $b->BODE_ID)->where('KARD_FECHA', '>=', now()->subDays($dias))
            ->whereIn('KARD_TIPO', ['salida_marbete', 'reverso_marbete'])
            ->selectRaw('"KARD_SKU" as sku, sum(case when "KARD_TIPO" = \'salida_marbete\' then "KARD_CANTIDAD" else -"KARD_CANTIDAD" end) as n')
            ->groupBy('KARD_SKU')->get() as $r) {
            $out[(string) $r->sku] = max(0, (int) $r->n);
        }

        return $out;
    }

    /** Clase ABC por SKU (los que no salen aquí son C). */
    public function clases(Bodega $b): array
    {
        return ReglasConteo::abc($this->consumoSku($b));
    }

    /**
     * Lo que los marbetes vivos (en cola o en armado, del turno) ya descontaron pero todavía está en el estante, por
     * «ubicación|SKU». De un marbete en armado, lo que ya se marcó listo ya salió del estante y no cuenta.
     */
    public function comprometido(Bodega $b, ?array $skus = null): array
    {
        $vivos = Marbete::where('BODE_ID', $b->BODE_ID)->where('MARB_ARCHIVADO', false)->whereIn('MARB_ESTADO', ['pending', 'active'])
            ->get(['MARB_ID', 'MARB_CODIGO', 'MARB_ESTADO', 'BODE_ID']);
        if ($vivos->isEmpty()) {
            return [];
        }
        $porRef = $vivos->keyBy(fn ($m) => MarbetesInventarioServicio::docRef($m));
        $netos = [];
        foreach (array_chunk($porRef->keys()->all(), 500) as $refs) {
            $q = DB::table('IDG_KARDEX')->where('BODE_ID', $b->BODE_ID)->whereIn('KARD_DOCREF', $refs)->whereIn('KARD_TIPO', ['salida_marbete', 'reverso_marbete']);
            if ($skus !== null) {
                $q->whereIn('KARD_SKU', $skus);
            }
            foreach ($q->selectRaw('"KARD_DOCREF" as ref, "KARD_SKU" as sku, max(coalesce("KARD_DESDE", "KARD_HACIA")) as ubic, '
                .'sum(case when "KARD_TIPO" = \'salida_marbete\' then "KARD_CANTIDAD" else -"KARD_CANTIDAD" end) as n')
                ->groupBy('KARD_DOCREF', 'KARD_SKU')->get() as $r) {
                $netos[$r->ref.'|'.$r->sku] = ['ubic' => $r->ubic, 'sku' => (string) $r->sku, 'n' => (int) $r->n];
            }
        }
        $activos = $vivos->where('MARB_ESTADO', 'active');
        if ($activos->isNotEmpty() && $netos) {
            $activos->load('productos');
            $maestros = $this->maestros($b, $activos->flatMap(fn ($m) => $m->productos->map(fn ($p) => InventarioServicio::normSku($p->MAPR_CODIGO)))->all());
            foreach ($activos as $m) {
                $ref = MarbetesInventarioServicio::docRef($m);
                foreach ($m->productos as $p) {
                    $sku = InventarioServicio::normSku($p->MAPR_CODIGO);
                    $f = ReabastecimientoServicio::porCaja($maestros[$sku] ?? null);
                    if (! $p->listo() || ! $f || ! isset($netos[$ref.'|'.$sku])) {
                        continue;
                    }
                    $netos[$ref.'|'.$sku]['n'] -= (int) ($p->MAPR_CANTIDADREAL ?? $p->MAPR_CANTIDAD) * $f + MarbetesInventarioServicio::sueltas($p->MAPR_DESCRIPCION);
                }
            }
        }
        $out = [];
        foreach ($netos as $x) {
            if ($x['n'] > 0 && $x['ubic']) {
                $out[$x['ubic'].'|'.$x['sku']] = ($out[$x['ubic'].'|'.$x['sku']] ?? 0) + $x['n'];
            }
        }

        return $out;
    }

    /** Saldo de la línea en IDG_STOCK (disponible o bloqueado: los dos están en el estante). */
    protected function saldo(int $bodeId, int $ubicId, string $sku, string $lote): int
    {
        return (int) DB::table('IDG_STOCK')->where('BODE_ID', $bodeId)->where('UBIC_ID', $ubicId)->where('STOC_SKU', $sku)->where('STOC_LOTE', $lote)->sum('STOC_CANTIDAD');
    }

    /** Lo comprometido por marbetes vivos en la línea (los marbetes no llevan lote: solo cuenta en el lote vacío). */
    protected function comprometidoLinea(Bodega $b, Conteo $c): int
    {
        return $c->COCI_LOTE === '' ? (int) ($this->comprometido($b, [$c->COCI_SKU])[$c->COCI_UBICACION.'|'.$c->COCI_SKU] ?? 0) : 0;
    }

    /** Claves «UBIC_ID|SKU|lote» de los conteos abiertos. */
    protected function abiertos(Bodega $b): array
    {
        return Conteo::where('BODE_ID', $b->BODE_ID)->whereIn('COCI_ESTADO', ReglasConteo::ABIERTOS)->get(['UBIC_ID', 'COCI_SKU', 'COCI_LOTE'])
            ->mapWithKeys(fn ($c) => [$c->UBIC_ID.'|'.$c->COCI_SKU.'|'.$c->COCI_LOTE => true])->all();
    }

    /**
     * Todas las líneas con saldo en ubicaciones que se cuentan, con su clase, días desde el último conteo y si lo
     * esperado es imposible (negativo). No incluye las que ya tienen un conteo abierto.
     */
    public function candidatos(Bodega $b): array
    {
        $filas = DB::table('IDG_STOCK as s')->join('IDG_UBICACIONES as u', 'u.UBIC_ID', '=', 's.UBIC_ID')
            ->where('s.BODE_ID', $b->BODE_ID)->whereIn('u.UBIC_TIPO', self::TIPOS)->where('u.UBIC_ESTADO', 'activa')->whereNull('u.UBIC_FECHAELIMINADO')
            ->get(['u.UBIC_ID', 'u.UBIC_CODIGO', 's.STOC_SKU', 's.STOC_LOTE', 's.STOC_CANTIDAD']);
        $comp = $this->comprometido($b);
        $clases = $this->clases($b);
        $abiertos = $this->abiertos($b);
        $ultimos = DB::table('IDG_CONTEOS')->where('BODE_ID', $b->BODE_ID)->whereIn('COCI_ESTADO', ReglasConteo::CONTADOS)->whereNull('COCI_FECHAELIMINADO')
            ->selectRaw('"UBIC_ID", "COCI_SKU", "COCI_LOTE", max("COCI_CERRADOAT") as ult')->groupBy('UBIC_ID', 'COCI_SKU', 'COCI_LOTE')->get()
            ->mapWithKeys(fn ($r) => [$r->UBIC_ID.'|'.$r->COCI_SKU.'|'.$r->COCI_LOTE => $r->ult]);
        $hoy = today();
        $out = [];
        foreach ($filas as $f) {
            $k = $f->UBIC_ID.'|'.$f->STOC_SKU.'|'.$f->STOC_LOTE;
            if (isset($abiertos[$k])) {
                continue;
            }
            $ult = $ultimos[$k] ?? null;
            $esperado = (int) $f->STOC_CANTIDAD + ($f->STOC_LOTE === '' ? ($comp[$f->UBIC_CODIGO.'|'.$f->STOC_SKU] ?? 0) : 0);
            $out[] = ['ubicId' => (int) $f->UBIC_ID, 'ubicacion' => $f->UBIC_CODIGO, 'sku' => (string) $f->STOC_SKU, 'lote' => (string) $f->STOC_LOTE,
                'clase' => $clases[(string) $f->STOC_SKU] ?? 'C', 'dias' => $ult ? (int) \Carbon\Carbon::parse($ult)->startOfDay()->diffInDays($hoy) : null,
                'imposible' => $esperado < 0];
        }

        return $out;
    }

    // ─── Crear conteos ──────────────────────────────────────────────────────

    /**
     * Completa el plan de hoy (si está activo). Sin $forzar, como mucho cada 5 min por bodega. Devuelve cuántas líneas
     * creó, o null si no tocaba.
     */
    public function generar(Bodega $b, bool $forzar = false): ?int
    {
        $plan = self::plan($b);
        if (! $plan['activo'] || (! $forzar && ! Cache::add('idg-conteo-gen:'.$b->BODE_ID, 1, 300))) {
            return null;
        }
        $n = DB::transaction(function () use ($b, $plan) {
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['idg-conteo-'.$b->BODE_ID]);
            $hoy = today()->toDateString();
            $ya = Conteo::where('BODE_ID', $b->BODE_ID)->where('COCI_FECHA', $hoy)->whereIn('COCI_ORIGEN', ['negativo', 'nunca', 'vencido'])->count();
            $elegidos = ReglasConteo::elegir($this->candidatos($b), $plan['porDia'] - $ya, $plan['dias']);
            foreach ($elegidos as $c) {
                Conteo::create(['BODE_ID' => $b->BODE_ID, 'UBIC_ID' => $c['ubicId'], 'COCI_UBICACION' => $c['ubicacion'], 'COCI_SKU' => $c['sku'], 'COCI_LOTE' => $c['lote'],
                    'COCI_FECHA' => $hoy, 'COCI_ORIGEN' => $c['origen'], 'COCI_CLASE' => $c['clase'], 'COCI_ESTADO' => 'pendiente']);
            }

            return count($elegidos);
        });
        if ($n) {
            TiempoReal::avisar($b->BODE_ID, 'inventario');
        }

        return $n;
    }

    private static function codigo(?string $leido): ?string
    {
        $t = trim((string) $leido);

        return $t === '' ? null : (ReglasInventario::leerQr($t) ?? mb_strtoupper($t));
    }

    protected function ubicacion(Bodega $b, string $leido): Ubicacion
    {
        $codigo = self::codigo($leido);
        $u = $codigo ? Ubicacion::where('BODE_ID', $b->BODE_ID)->where('UBIC_CODIGO', $codigo)->first() : null;
        if (! $u) {
            throw new \DomainException("La ubicación {$codigo} no existe.");
        }
        if ($u->UBIC_ESTADO !== 'activa') {
            throw new \DomainException("La ubicación {$codigo} no está activa.");
        }

        return $u;
    }

    /**
     * Pide contar a mano: todo lo que hay en una ubicación, un SKU en todas sus ubicaciones, o un SKU en una
     * ubicación (aunque el sistema diga que no hay: sirve para confirmar que está vacía). Devuelve cuántas líneas creó.
     */
    public function pedir(Bodega $b, ?string $ubicacion, ?string $sku, string $origen = 'manual'): int
    {
        $u = trim((string) $ubicacion) !== '' ? $this->ubicacion($b, (string) $ubicacion) : null;
        $sku = trim((string) $sku) !== '' ? InventarioServicio::resolverSku($b, $sku) : null;
        if (! $u && ! $sku) {
            throw new \DomainException('Escribe la ubicación, el SKU o los dos.');
        }
        if ($sku && ! MaestroProducto::where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', $sku)->exists()) {
            throw new \DomainException("El SKU {$sku} no está en el maestro de productos.");
        }
        $n = DB::transaction(function () use ($b, $u, $sku, $origen) {
            DB::select('SELECT pg_advisory_xact_lock(hashtext(?))', ['idg-conteo-'.$b->BODE_ID]);
            $q = DB::table('IDG_STOCK as s')->join('IDG_UBICACIONES as x', 'x.UBIC_ID', '=', 's.UBIC_ID')->where('s.BODE_ID', $b->BODE_ID)
                ->where('x.UBIC_ESTADO', 'activa')->whereNull('x.UBIC_FECHAELIMINADO');
            if ($u) {
                $q->where('s.UBIC_ID', $u->UBIC_ID);
            } else {
                $q->whereIn('x.UBIC_TIPO', self::TIPOS);
            }
            if ($sku) {
                $q->where('s.STOC_SKU', $sku);
            }
            $lineas = $q->get(['x.UBIC_ID', 'x.UBIC_CODIGO', 's.STOC_SKU', 's.STOC_LOTE'])
                ->map(fn ($f) => ['ubicId' => (int) $f->UBIC_ID, 'ubicacion' => $f->UBIC_CODIGO, 'sku' => (string) $f->STOC_SKU, 'lote' => (string) $f->STOC_LOTE])->all();
            if (! $lineas && $u && $sku) {
                $lineas = [['ubicId' => $u->UBIC_ID, 'ubicacion' => $u->UBIC_CODIGO, 'sku' => $sku, 'lote' => '']];
            }
            if (! $lineas) {
                throw new \DomainException($u ? "{$u->UBIC_CODIGO} no tiene saldo en el sistema. Para contar algo que está ahí, escribe también el SKU."
                    : "El SKU {$sku} no tiene saldo en ninguna ubicación que se cuente.");
            }
            $abiertos = $this->abiertos($b);
            $clases = $this->clases($b);
            $hoy = today()->toDateString();
            $n = 0;
            foreach ($lineas as $l) {
                if (isset($abiertos[$l['ubicId'].'|'.$l['sku'].'|'.$l['lote']])) {
                    continue;
                }
                Conteo::create(['BODE_ID' => $b->BODE_ID, 'UBIC_ID' => $l['ubicId'], 'COCI_UBICACION' => $l['ubicacion'], 'COCI_SKU' => $l['sku'], 'COCI_LOTE' => $l['lote'],
                    'COCI_FECHA' => $hoy, 'COCI_ORIGEN' => $origen, 'COCI_CLASE' => $clases[$l['sku']] ?? 'C', 'COCI_ESTADO' => 'pendiente']);
                $n++;
            }
            if (! $n) {
                throw new \DomainException('Eso ya tiene un conteo abierto: búscalo en «Por contar» o «Por aprobar».');
            }

            return $n;
        });
        TiempoReal::avisar($b->BODE_ID, 'inventario');

        return $n;
    }

    // ─── Contar ─────────────────────────────────────────────────────────────

    /**
     * Registra un conteo (ciego). Si se escaneó la ubicación, debe ser la del conteo. Devuelve el estado en que
     * quedó (cuadrado | recontar | por_aprobar) sin decir cuánto esperaba el sistema.
     *
     * @return array{estado:string,repetido:bool}
     */
    public function contar(Conteo $c, int $cantidad, ?string $ubicLeida = null, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        if ($cantidad < 0 || $cantidad > ReglasInventario::CANTIDAD_MAXIMA) {
            throw new \DomainException('La cantidad no es válida.');
        }
        if (($u = self::codigo($ubicLeida)) && $u !== $c->COCI_UBICACION) {
            throw new \DomainException("Escaneaste {$u}, pero este conteo es de {$c->COCI_UBICACION}.");
        }
        $b = Bodega::findOrFail($c->BODE_ID);
        $quien = mb_substr($actor->nombre, 0, 150);
        $r = DB::transaction(function () use ($b, $c, $cantidad, $quien) {
            $c = Conteo::whereKey($c->COCI_ID)->lockForUpdate()->firstOrFail();
            // Doble toque: el mismo número de la misma persona en los últimos 15 s no es un segundo conteo.
            $ultimo = $c->COCI_RECONTADOAT ? [$c->COCI_RECONTADOPOR, $c->COCI_RECONTADOAT, $c->COCI_CONTEO2] : [$c->COCI_CONTADOPOR, $c->COCI_CONTADOAT, $c->COCI_CONTEO1];
            if ($ultimo[1] && $ultimo[0] === $quien && $ultimo[2] === $cantidad && $ultimo[1]->gt(now()->subSeconds(15))) {
                return ['estado' => $c->COCI_ESTADO, 'repetido' => true];
            }
            if (! in_array($c->COCI_ESTADO, ReglasConteo::POR_CONTAR, true)) {
                throw new \DomainException('Esa línea ya se contó.');
            }
            $sistema = $this->saldo($b->BODE_ID, $c->UBIC_ID, $c->COCI_SKU, $c->COCI_LOTE);
            $comp = $this->comprometidoLinea($b, $c);
            $dif = $cantidad - ($sistema + $comp);
            $re = $c->COCI_ESTADO === 'recontar';
            $estado = ReglasConteo::evaluar($dif, $re);
            $c->fill($re ? ['COCI_CONTEO2' => $cantidad, 'COCI_RECONTADOPOR' => $quien, 'COCI_RECONTADOAT' => now()]
                : ['COCI_CONTEO1' => $cantidad, 'COCI_DIF1' => $dif, 'COCI_CONTADOPOR' => $quien, 'COCI_CONTADOAT' => now()]);
            $c->fill(['COCI_SISTEMA' => $sistema, 'COCI_COMPROMETIDO' => $comp, 'COCI_DIFERENCIA' => $dif, 'COCI_ESTADO' => $estado]
                + ($estado === 'cuadrado' ? ['COCI_CERRADOAT' => now(), 'COCI_CERRADOPOR' => $quien] : []))->save();

            return ['estado' => $estado, 'repetido' => false];
        });
        if (! $r['repetido']) {
            TiempoReal::avisar($b->BODE_ID, 'inventario');
        }

        return $r;
    }

    /**
     * «Encontré otro producto»: algo que está en una ubicación y no estaba en la lista. Crea la línea y la cuenta
     * de una vez (lo normal es que no cuadre y pida el segundo conteo).
     *
     * @return array{estado:string,repetido:bool,id:int}
     */
    public function hallazgo(Bodega $b, string $ubicacion, string $sku, ?string $lote, int $cantidad, ?Actor $actor = null): array
    {
        $u = $this->ubicacion($b, $ubicacion);
        $sku = InventarioServicio::resolverSku($b, $sku);
        $p = MaestroProducto::where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', $sku)->first();
        if (! $p) {
            throw new \DomainException("El SKU {$sku} no está en el maestro de productos.");
        }
        $lote = ReglasInventario::texto($lote) ?? '';
        if ($p->MAPM_MANEJALOTE && $lote === '') {
            throw new \DomainException('Este producto maneja lote: escribe el lote.');
        }
        if (! $p->MAPM_MANEJALOTE) {
            $lote = '';
        }
        if (Conteo::where('UBIC_ID', $u->UBIC_ID)->where('COCI_SKU', $sku)->where('COCI_LOTE', $lote)->whereIn('COCI_ESTADO', ReglasConteo::ABIERTOS)->exists()) {
            throw new \DomainException("Ya hay un conteo abierto de {$sku} en {$u->UBIC_CODIGO}: cuéntalo en la lista.");
        }
        $c = Conteo::create(['BODE_ID' => $b->BODE_ID, 'UBIC_ID' => $u->UBIC_ID, 'COCI_UBICACION' => $u->UBIC_CODIGO, 'COCI_SKU' => $sku, 'COCI_LOTE' => $lote,
            'COCI_FECHA' => today()->toDateString(), 'COCI_ORIGEN' => 'hallazgo', 'COCI_CLASE' => $this->clases($b)[$sku] ?? 'C', 'COCI_ESTADO' => 'pendiente']);

        return $this->contar($c, $cantidad, null, $actor) + ['id' => $c->COCI_ID];
    }

    // ─── Aprobar, rechazar, cancelar ────────────────────────────────────────

    /**
     * Aprueba la diferencia: ajuste del kardex (entrada si sobra, salida si falta) por la diferencia del último conteo.
     * El ajuste es la diferencia, así que lo que se movió después del conteo no se pierde.
     *
     * @return array{repetido:bool,movimientoId:?int,tipo:?string,cantidad:int}
     */
    public function aprobar(Conteo $c, ?Actor $actor = null, ?string $vence = null): array
    {
        $actor ??= Actor::actual();
        if ($c->COCI_ESTADO === 'ajustado') {
            return ['repetido' => true, 'movimientoId' => $c->KARD_ID, 'tipo' => null, 'cantidad' => abs((int) $c->COCI_DIFERENCIA)];
        }
        if ($c->COCI_ESTADO !== 'por_aprobar') {
            throw new \DomainException('Solo se aprueba un conteo que espera aprobación.');
        }
        $aj = ReglasConteo::ajuste((int) $c->COCI_DIFERENCIA);
        if (! $aj) {
            throw new \DomainException('Ese conteo no tiene diferencia.');
        }
        $b = Bodega::findOrFail($c->BODE_ID);
        $vence ??= DB::table('IDG_STOCK')->where('UBIC_ID', $c->UBIC_ID)->where('STOC_SKU', $c->COCI_SKU)->where('STOC_LOTE', $c->COCI_LOTE)->value('STOC_VENCE');
        $donde = $aj['tipo'] === 'ajuste_entrada' ? 'hacia' : 'desde';
        $r = $this->inv->mover($b, ['tipo' => $aj['tipo'], 'sku' => $c->COCI_SKU, $donde => $c->COCI_UBICACION, 'lote' => $c->COCI_LOTE === '' ? null : $c->COCI_LOTE,
            'vence' => $vence, 'cantidad' => $aj['cantidad'], 'motivo' => self::MOTIVO, 'docRef' => 'CONT-'.$c->COCI_ID, 'clave' => 'conteo:'.$c->COCI_ID],
            $actor, $this->comprometidoLinea($b, $c));
        if (! $r['ok']) {
            throw new \DomainException($r['mensaje']);
        }
        $c->refresh();
        if ($c->COCI_ESTADO === 'por_aprobar') {
            $c->fill(['COCI_ESTADO' => 'ajustado', 'KARD_ID' => $r['movimientoId'], 'COCI_CERRADOPOR' => mb_substr($actor->nombre, 0, 150), 'COCI_CERRADOAT' => now()])->save();
        }

        return ['repetido' => $r['repetido'], 'movimientoId' => $r['movimientoId'], 'tipo' => $aj['tipo'], 'cantidad' => $aj['cantidad']];
    }

    /** No se ajusta. Con $recontar se pide un conteo nuevo de la misma línea (desde cero). */
    public function rechazar(Conteo $c, string $nota, bool $recontar = false, ?Actor $actor = null): ?Conteo
    {
        $actor ??= Actor::actual();
        if ($c->COCI_ESTADO !== 'por_aprobar') {
            throw new \DomainException('Solo se rechaza un conteo que espera aprobación.');
        }

        $nuevo = DB::transaction(function () use ($c, $nota, $recontar, $actor) {
            $c->fill(['COCI_ESTADO' => 'rechazado', 'COCI_NOTA' => mb_substr(trim($nota), 0, 200), 'COCI_CERRADOPOR' => mb_substr($actor->nombre, 0, 150), 'COCI_CERRADOAT' => now()])->save();

            return $recontar ? Conteo::create(['BODE_ID' => $c->BODE_ID, 'UBIC_ID' => $c->UBIC_ID, 'COCI_UBICACION' => $c->COCI_UBICACION, 'COCI_SKU' => $c->COCI_SKU,
                'COCI_LOTE' => $c->COCI_LOTE, 'COCI_FECHA' => today()->toDateString(), 'COCI_ORIGEN' => 'recuento', 'COCI_CLASE' => $c->COCI_CLASE, 'COCI_ESTADO' => 'pendiente']) : null;
        });
        TiempoReal::avisar($c->BODE_ID, 'inventario');

        return $nuevo;
    }

    public function cancelar(Conteo $c, string $nota, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        if (! in_array($c->COCI_ESTADO, ReglasConteo::POR_CONTAR, true)) {
            throw new \DomainException('Solo se cancela un conteo que falta por contar.');
        }
        $c->fill(['COCI_ESTADO' => 'cancelado', 'COCI_NOTA' => mb_substr(trim($nota), 0, 200), 'COCI_CERRADOPOR' => mb_substr($actor->nombre, 0, 150), 'COCI_CERRADOAT' => now()])->save();
        TiempoReal::avisar($c->BODE_ID, 'inventario');
    }

    // ─── Vista ──────────────────────────────────────────────────────────────

    /** Vista de una línea. $ciego: sin lo que dice el sistema (para quien cuenta). */
    public function vista(Conteo $c, ?MaestroProducto $p, bool $ciego = true): array
    {
        $txt = fn ($n) => $n === null ? null : ($p ? $p->textoCantidad((int) $n) : "{$n} UN");
        $v = ['id' => $c->COCI_ID, 'ubicacion' => $c->COCI_UBICACION, 'sku' => $c->COCI_SKU, 'descripcion' => $p?->MAPM_DESCRIPCION, 'lote' => $c->COCI_LOTE ?: null,
            'porCaja' => ReabastecimientoServicio::porCaja($p), 'estado' => $c->COCI_ESTADO, 'origen' => $c->COCI_ORIGEN, 'clase' => $c->COCI_CLASE,
            'fecha' => $c->COCI_FECHA ? substr((string) $c->COCI_FECHA, 0, 10) : null, 'contadoPor' => $c->COCI_CONTADOPOR];
        if ($ciego) {
            return $v;
        }
        $esperado = $c->COCI_SISTEMA !== null ? (int) $c->COCI_SISTEMA + (int) $c->COCI_COMPROMETIDO : null;

        return $v + ['conteo1' => $c->COCI_CONTEO1, 'conteo1Texto' => $txt($c->COCI_CONTEO1), 'conteo2' => $c->COCI_CONTEO2, 'conteo2Texto' => $txt($c->COCI_CONTEO2),
            'dif1' => $c->COCI_DIF1, 'sistema' => $c->COCI_SISTEMA, 'comprometido' => $c->COCI_COMPROMETIDO, 'esperado' => $esperado, 'esperadoTexto' => $txt($esperado),
            'diferencia' => $c->COCI_DIFERENCIA, 'diferenciaTexto' => $c->COCI_DIFERENCIA !== null ? ($c->COCI_DIFERENCIA > 0 ? '+' : ($c->COCI_DIFERENCIA < 0 ? '−' : '')).$txt(abs($c->COCI_DIFERENCIA)) : null,
            'coinciden' => $c->COCI_CONTEO2 !== null && $c->COCI_DIF1 === $c->COCI_DIFERENCIA,
            'contadoAt' => $c->ms('COCI_CONTADOAT'), 'recontadoPor' => $c->COCI_RECONTADOPOR, 'recontadoAt' => $c->ms('COCI_RECONTADOAT'),
            'cerradoPor' => $c->COCI_CERRADOPOR, 'cerradoAt' => $c->ms('COCI_CERRADOAT'), 'nota' => $c->COCI_NOTA, 'movimientoId' => $c->KARD_ID];
    }

    protected function vistas(Collection $conteos, Bodega $b, bool $ciego): Collection
    {
        $m = $this->maestros($b, $conteos->pluck('COCI_SKU')->all());

        return $conteos->map(fn ($c) => $this->vista($c, $m[$c->COCI_SKU] ?? null, $ciego))->values();
    }

    /** Lo que falta por contar, en orden de recorrido (ubicación, SKU). Para el celular: ciego. Genera el plan si toca. */
    public function paraContar(Bodega $b): array
    {
        $this->generar($b);
        $l = Conteo::where('BODE_ID', $b->BODE_ID)->whereIn('COCI_ESTADO', ReglasConteo::POR_CONTAR)->orderBy('COCI_UBICACION')->orderBy('COCI_SKU')->limit(300)->get();

        return $this->vistas($l, $b, true)->all();
    }

    /** {porContar, porAprobar} para las insignias. */
    public function pendientes(Bodega $b): array
    {
        $n = Conteo::where('BODE_ID', $b->BODE_ID)->whereIn('COCI_ESTADO', ReglasConteo::ABIERTOS)->selectRaw('"COCI_ESTADO", count(*) as n')->groupBy('COCI_ESTADO')->pluck('n', 'COCI_ESTADO');

        return ['porContar' => (int) (($n['pendiente'] ?? 0) + ($n['recontar'] ?? 0)), 'porAprobar' => (int) ($n['por_aprobar'] ?? 0)];
    }

    /** Todo lo de la pestaña Conteos del panel. */
    public function tablero(Bodega $b): array
    {
        $this->generar($b);
        $plan = self::plan($b);
        $porContar = Conteo::where('BODE_ID', $b->BODE_ID)->whereIn('COCI_ESTADO', ReglasConteo::POR_CONTAR)->orderBy('COCI_UBICACION')->orderBy('COCI_SKU')->limit(500)->get();
        $porAprobar = Conteo::where('BODE_ID', $b->BODE_ID)->where('COCI_ESTADO', 'por_aprobar')->orderBy('COCI_UBICACION')->get();
        $recientes = Conteo::where('BODE_ID', $b->BODE_ID)->whereNotIn('COCI_ESTADO', ReglasConteo::ABIERTOS)->where('COCI_CERRADOAT', '>=', now()->subDays(7))
            ->orderByDesc('COCI_CERRADOAT')->limit(60)->get();

        // Indicadores de 30 días.
        $mes = Conteo::where('BODE_ID', $b->BODE_ID)->whereNotNull('COCI_DIF1')->where('COCI_CONTADOAT', '>=', now()->subDays(30));
        $ajustes = DB::table('IDG_CONTEOS')->where('BODE_ID', $b->BODE_ID)->where('COCI_ESTADO', 'ajustado')->where('COCI_CERRADOAT', '>=', now()->subDays(30))
            ->selectRaw('coalesce(sum(case when "COCI_DIFERENCIA" > 0 then "COCI_DIFERENCIA" else 0 end), 0) as sobra, coalesce(sum(case when "COCI_DIFERENCIA" < 0 then -"COCI_DIFERENCIA" else 0 end), 0) as falta, count(*) as n')->first();
        $cand = $this->candidatos($b);
        $alDia = count(array_filter($cand, fn ($x) => $x['dias'] !== null && $x['dias'] < ($plan['dias'][$x['clase']] ?? 30) && ! $x['imposible']));
        $abiertas = count($this->abiertos($b));
        $clases = array_count_values(array_map(fn ($x) => $x['clase'], $cand));

        return [
            'conteos' => true,
            'porContar' => $this->vistas($porContar, $b, true),
            'porAprobar' => $this->vistas($porAprobar, $b, false),
            'recientes' => $this->vistas($recientes, $b, false),
            'resumen' => ['porContar' => $porContar->count(), 'recontar' => $porContar->where('COCI_ESTADO', 'recontar')->count(), 'porAprobar' => $porAprobar->count(),
                'cerradosHoy' => $recientes->filter(fn ($c) => $c->COCI_CERRADOAT && $c->COCI_CERRADOAT->isToday())->count(),
                'exactitud' => ReglasConteo::exactitud($mes->pluck('COCI_DIF1')->all()), 'contados30' => (clone $mes)->count(),
                'ajustes30' => (int) $ajustes->n, 'sobra30' => (int) $ajustes->sobra, 'falta30' => (int) $ajustes->falta,
                'lineas' => count($cand) + $abiertas, 'alDia' => $alDia, 'imposibles' => count(array_filter($cand, fn ($x) => $x['imposible'])),
                'clases' => ['A' => $clases['A'] ?? 0, 'B' => $clases['B'] ?? 0, 'C' => $clases['C'] ?? 0]],
            'plan' => $plan,
            'ubicaciones' => Ubicacion::where('BODE_ID', $b->BODE_ID)->whereIn('UBIC_TIPO', self::TIPOS)->where('UBIC_ESTADO', 'activa')->orderBy('UBIC_CODIGO')->pluck('UBIC_CODIGO'),
        ];
    }
}

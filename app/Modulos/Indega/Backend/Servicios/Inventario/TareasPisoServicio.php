<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Conteo;
use App\Modulos\Indega\Backend\Modelos\Devolucion;
use App\Modulos\Indega\Backend\Modelos\MaestroProducto;
use App\Modulos\Indega\Backend\Modelos\TareaPiso;
use App\Modulos\Indega\Backend\Modelos\Ubicacion;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use Illuminate\Support\Facades\DB;

/**
 * Tareas que un rol le deja a otro en el piso: reubicar producto y ubicar lo recibido (UbicacionSugeridaServicio).
 *
 *  - El contador encuentra producto fuera de su lugar → «Reubicar» para el patinador o el montacarguista. Al
 *    cumplirla, lo que el sistema tenía en el origen se traslada en el kardex (clave tarea:<id>) y se abre un
 *    conteo del destino para confirmar que quedó bien.
 *  - Se clasifica una devolución → «Reubicar» de DEVOLUCION a su familia o a AVERIAS. El kardex ya lo movió al
 *    clasificar: la tarea es solo física (que alguien lo lleve).
 */
class TareasPisoServicio
{
    const ORIGENES = ['conteo' => 'Lo reportó el contador', 'retorno' => 'Devolución clasificada', 'manual' => 'Pedido a mano', 'recepcion' => 'Ubicar lo recibido'];

    public function __construct(protected InventarioServicio $inv, protected ConteoServicio $conteos) {}

    // ─── Crear ──────────────────────────────────────────────────────────────

    /**
     * El contador (o el supervisor) reporta producto fuera de su lugar. Si no dice a dónde va, se busca su lugar:
     * la ubicación con ese SKU fijo o la posición de picking donde ya está.
     */
    public function reportar(Bodega $b, string $desde, string $sku, int $cantidad, ?string $hacia = null, ?string $nota = null, ?Actor $actor = null): TareaPiso
    {
        $actor ??= Actor::actual();
        $sku = InventarioServicio::resolverSku($b, $sku);
        if (! MaestroProducto::where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', $sku)->exists()) {
            throw new \DomainException("El SKU {$sku} no está en el maestro de productos.");
        }
        if ($cantidad <= 0 || $cantidad > ReglasInventario::CANTIDAD_MAXIMA) {
            throw new \DomainException('Escribe cuánto producto está fuera de su lugar.');
        }
        $o = $this->ubicacion($b, $desde);
        $d = trim((string) $hacia) !== '' ? $this->ubicacion($b, (string) $hacia) : $this->lugarDe($b, $sku, $o->UBIC_CODIGO);
        if (! $d) {
            throw new \DomainException("No sé dónde va el {$sku}: escribe la ubicación de destino.");
        }
        if ($d->UBIC_CODIGO === $o->UBIC_CODIGO) {
            throw new \DomainException("{$sku} ya está en su lugar ({$o->UBIC_CODIGO}).");
        }
        $abierta = TareaPiso::where('BODE_ID', $b->BODE_ID)->where('TAPI_ESTADO', 'pendiente')->where('TAPI_DESDE', $o->UBIC_CODIGO)->where('TAPI_SKU', $sku)->exists();
        if ($abierta) {
            throw new \DomainException("Ya hay una tarea pendiente para llevar {$sku} desde {$o->UBIC_CODIGO}.");
        }
        $t = TareaPiso::create(['BODE_ID' => $b->BODE_ID, 'TAPI_TIPO' => 'reubicar', 'TAPI_ORIGEN' => 'conteo', 'TAPI_PARA' => 'mover', 'TAPI_SKU' => $sku,
            'TAPI_CANTIDAD' => $cantidad, 'TAPI_DESDE' => $o->UBIC_CODIGO, 'TAPI_HACIA' => $d->UBIC_CODIGO, 'TAPI_MUEVE' => true, 'TAPI_ESTADO' => 'pendiente',
            'TAPI_NOTA' => $nota !== null && trim($nota) !== '' ? mb_substr(trim($nota), 0, 200) : null, 'TAPI_PEDIDOPOR' => mb_substr($actor->nombre, 0, 150)]);
        TiempoReal::avisar($b->BODE_ID, 'inventario');

        return $t;
    }

    /**
     * Una devolución clasificada hay que llevarla de DEVOLUCION a su destino (familia si es apta, AVERIAS si no).
     * Reclasificar cambia el destino de la tarea pendiente; si ya se hizo, se crea otra desde donde quedó.
     */
    public function desdeDevolucion(Devolucion $dv, string $hacia, ?Actor $actor = null): ?TareaPiso
    {
        $actor ??= Actor::actual();
        $ref = 'DEVO-'.$dv->DEVO_ID;
        $sku = InventarioServicio::normSku($dv->DEVO_SKU);
        $previas = TareaPiso::where('BODE_ID', $dv->BODE_ID)->where('TAPI_REF', $ref)->where('TAPI_ESTADO', '!=', 'cancelada')->orderByDesc('TAPI_ID')->get();
        $pendiente = $previas->firstWhere('TAPI_ESTADO', 'pendiente');
        $desde = $previas->firstWhere('TAPI_ESTADO', 'hecha')?->TAPI_HACIA ?? MarbetesInventarioServicio::UBIC_DEVOLUCION;
        if ($pendiente) {
            if ($pendiente->TAPI_HACIA === $hacia) {
                return $pendiente;
            }
            if ($pendiente->TAPI_DESDE === $hacia) {
                $pendiente->fill(['TAPI_ESTADO' => 'cancelada', 'TAPI_NOTA' => 'Se reclasificó: ya no hay que moverla', 'TAPI_CERRADOPOR' => mb_substr($actor->nombre, 0, 150),
                    'TAPI_CERRADOAT' => now()])->save();

                return null;
            }
            $pendiente->update(['TAPI_HACIA' => $hacia]);

            return $pendiente;
        }
        if ($desde === $hacia || $dv->DEVO_CANTIDAD <= 0) {
            return null;
        }
        $t = TareaPiso::create(['BODE_ID' => $dv->BODE_ID, 'TAPI_TIPO' => 'reubicar', 'TAPI_ORIGEN' => 'retorno', 'TAPI_REF' => $ref, 'TAPI_PARA' => 'mover', 'TAPI_SKU' => $sku,
            'TAPI_CANTIDAD' => (int) $dv->DEVO_CANTIDAD, 'TAPI_DESDE' => $desde, 'TAPI_HACIA' => $hacia, 'TAPI_MUEVE' => false, 'TAPI_ESTADO' => 'pendiente',
            'TAPI_NOTA' => mb_substr(trim(($dv->DEVO_CLIENTE ? 'Devolución de '.$dv->DEVO_CLIENTE : 'Devolución').($dv->DEVO_RUTA ? ' · ruta '.$dv->DEVO_RUTA : '')), 0, 200),
            'TAPI_PEDIDOPOR' => mb_substr($actor->nombre, 0, 150)]);
        TiempoReal::avisar($dv->BODE_ID, 'inventario');

        return $t;
    }

    // ─── Cumplir ────────────────────────────────────────────────────────────

    /**
     * Se llevó el producto. Si se escanearon las ubicaciones deben ser las de la tarea. Si la tarea mueve el kardex,
     * se traslada lo que el sistema tenía disponible en el origen (hasta lo que se llevó); lo demás ya estaba en el
     * destino según el sistema. Después se abre un conteo del destino (reportes del contador).
     *
     * @return array{repetido:bool,cantidad:int,trasladado:int,conteo:bool}
     */
    public function hacer(TareaPiso $t, ?int $cantidad = null, ?string $desdeLeido = null, ?string $haciaLeido = null, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        if ($t->TAPI_ESTADO === 'hecha') {
            return ['repetido' => true, 'cantidad' => (int) $t->TAPI_HECHA, 'trasladado' => 0, 'conteo' => false];
        }
        if ($t->TAPI_ESTADO !== 'pendiente') {
            throw new \DomainException('Esa tarea ya se canceló.');
        }
        if (($d = self::codigo($desdeLeido)) && $d !== $t->TAPI_DESDE) {
            throw new \DomainException("Escaneaste {$d}, pero el producto se recoge en {$t->TAPI_DESDE}.");
        }
        if (($h = self::codigo($haciaLeido)) && $h !== $t->TAPI_HACIA) {
            throw new \DomainException("Escaneaste {$h}, pero el producto va a {$t->TAPI_HACIA}.");
        }
        $cantidad ??= $t->TAPI_CANTIDAD;
        if ($cantidad <= 0 || $cantidad > ReglasInventario::CANTIDAD_MAXIMA) {
            throw new \DomainException('La cantidad debe ser mayor que 0. Si no se pudo llevar nada, cancela la tarea.');
        }
        $b = Bodega::findOrFail($t->BODE_ID);
        $quien = mb_substr($actor->nombre, 0, 150);
        $r = DB::transaction(function () use ($b, $t, $cantidad, $actor, $quien) {
            $t = TareaPiso::whereKey($t->TAPI_ID)->lockForUpdate()->firstOrFail();
            if ($t->TAPI_ESTADO !== 'pendiente') {
                return ['repetido' => true, 'cantidad' => (int) $t->TAPI_HECHA, 'trasladado' => 0, 'tarea' => $t];
            }
            $mov = null;
            $trasladar = $t->TAPI_MUEVE ? min($cantidad, $this->disponible($b, $t->TAPI_DESDE, $t->TAPI_SKU, $t->TAPI_LOTE)) : 0;
            if ($trasladar > 0) {
                $m = $this->inv->mover($b, ['tipo' => 'traslado', 'sku' => $t->TAPI_SKU, 'desde' => $t->TAPI_DESDE, 'hacia' => $t->TAPI_HACIA, 'lote' => $t->TAPI_LOTE,
                    'cantidad' => $trasladar, 'motivo' => $t->TAPI_TIPO === UbicacionSugeridaServicio::TIPO ? 'Ubicar lo recibido' : 'Reubicación', 'docRef' => 'TAPI-'.$t->TAPI_ID, 'clave' => 'tarea:'.$t->TAPI_ID], $actor);
                if (! $m['ok']) {
                    throw new \DomainException(InventarioServicio::mensaje($m));
                }
                $mov = $m['movimientoId'];
            }
            $t->fill(['TAPI_ESTADO' => 'hecha', 'TAPI_HECHA' => $cantidad, 'KARD_ID' => $mov, 'TAPI_CERRADOPOR' => $quien, 'TAPI_CERRADOAT' => now()])->save();

            return ['repetido' => false, 'cantidad' => $cantidad, 'trasladado' => $trasladar, 'tarea' => $t];
        });
        $conteo = false;
        if (! $r['repetido'] && $r['tarea']->TAPI_ORIGEN === 'conteo') {
            // Que el contador confirme el destino; si ya había un conteo abierto ahí, sirve ese.
            rescue(fn () => $this->conteos->pedir($b, $r['tarea']->TAPI_HACIA, $r['tarea']->TAPI_SKU, 'reubicado'), 0, false);
            $c = Conteo::where('BODE_ID', $b->BODE_ID)->where('COCI_UBICACION', $r['tarea']->TAPI_HACIA)->where('COCI_SKU', $r['tarea']->TAPI_SKU)
                ->whereIn('COCI_ESTADO', ReglasConteo::ABIERTOS)->orderByDesc('COCI_ID')->value('COCI_ID');
            if ($c) {
                $r['tarea']->update(['COCI_ID' => $c]);
                $conteo = true;
            }
        }
        TiempoReal::avisar($b->BODE_ID, 'inventario');

        return ['repetido' => $r['repetido'], 'cantidad' => $r['cantidad'], 'trasladado' => $r['trasladado'], 'conteo' => $conteo];
    }

    public function cancelar(TareaPiso $t, string $motivo, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        if ($t->TAPI_ESTADO !== 'pendiente') {
            throw new \DomainException('Solo se cancela una tarea pendiente.');
        }
        if (trim($motivo) === '') {
            throw new \DomainException('Escribe por qué no se puede hacer.');
        }
        $t->fill(['TAPI_ESTADO' => 'cancelada', 'TAPI_NOTA' => mb_substr(trim($motivo), 0, 200), 'TAPI_CERRADOPOR' => mb_substr($actor->nombre, 0, 150), 'TAPI_CERRADOAT' => now()])->save();
        TiempoReal::avisar($t->BODE_ID, 'inventario');
    }

    // ─── Vista ──────────────────────────────────────────────────────────────

    public function vista(TareaPiso $t, ?MaestroProducto $p): array
    {
        $txt = fn ($n) => $p ? $p->textoCantidad((int) $n) : "{$n} UN";

        return ['id' => $t->TAPI_ID, 'tipo' => $t->TAPI_TIPO, 'origen' => $t->TAPI_ORIGEN, 'origenTexto' => self::ORIGENES[$t->TAPI_ORIGEN] ?? $t->TAPI_ORIGEN,
            'ref' => $t->TAPI_REF, 'sku' => $t->TAPI_SKU, 'descripcion' => $p?->MAPM_DESCRIPCION, 'lote' => $t->TAPI_LOTE, 'desde' => $t->TAPI_DESDE, 'hacia' => $t->TAPI_HACIA,
            'cantidad' => $t->TAPI_CANTIDAD, 'texto' => $txt($t->TAPI_CANTIDAD), 'porCaja' => ReabastecimientoServicio::porCaja($p), 'mueve' => $t->TAPI_MUEVE,
            'estado' => $t->TAPI_ESTADO, 'nota' => $t->TAPI_NOTA, 'pedidoPor' => $t->TAPI_PEDIDOPOR, 'hecha' => $t->TAPI_HECHA,
            'hechaTexto' => $t->TAPI_HECHA !== null ? $txt($t->TAPI_HECHA) : null, 'cerradoPor' => $t->TAPI_CERRADOPOR, 'creada' => $t->ms('TAPI_FECHACREADO'),
            'cerrada' => $t->ms('TAPI_CERRADOAT'), 'conteo' => $t->COCI_ID];
    }

    /** Pendientes (lo más viejo primero), para el celular y el panel. */
    public function pendientes(Bodega $b): array
    {
        return $this->vistas($b, TareaPiso::where('BODE_ID', $b->BODE_ID)->where('TAPI_ESTADO', 'pendiente')->orderBy('TAPI_ID')->limit(200)->get());
    }

    /** Cerradas en los últimos días (panel). */
    public function recientes(Bodega $b, int $dias = 7): array
    {
        return $this->vistas($b, TareaPiso::where('BODE_ID', $b->BODE_ID)->where('TAPI_ESTADO', '!=', 'pendiente')->where('TAPI_CERRADOAT', '>=', now()->subDays($dias))
            ->orderByDesc('TAPI_CERRADOAT')->limit(60)->get());
    }

    public function contar(Bodega $b): int
    {
        return TareaPiso::where('BODE_ID', $b->BODE_ID)->where('TAPI_ESTADO', 'pendiente')->count();
    }

    protected function vistas(Bodega $b, $tareas): array
    {
        $ps = MaestroProducto::where('BODE_ID', $b->BODE_ID)->whereIn('MAPM_SKU', $tareas->pluck('TAPI_SKU')->unique()->all())->get()->keyBy('MAPM_SKU');

        return $tareas->map(fn ($t) => $this->vista($t, $ps[$t->TAPI_SKU] ?? null))->values()->all();
    }

    // ─── Apoyo ──────────────────────────────────────────────────────────────

    /** Dónde va un SKU: la ubicación con ese SKU fijo o la posición de picking donde ya hay (la de más movimiento). */
    public function lugarDe(Bodega $b, string $sku, ?string $excepto = null): ?Ubicacion
    {
        $fijo = Ubicacion::where('BODE_ID', $b->BODE_ID)->where('UBIC_ESTADO', 'activa')->where('UBIC_SKUFIJO', $sku)
            ->when($excepto, fn ($w) => $w->where('UBIC_CODIGO', '!=', $excepto))->orderBy('UBIC_CODIGO')->first();
        if ($fijo) {
            return $fijo;
        }
        $id = DB::table('IDG_STOCK as s')->join('IDG_UBICACIONES as u', 'u.UBIC_ID', '=', 's.UBIC_ID')->where('s.BODE_ID', $b->BODE_ID)->where('s.STOC_SKU', $sku)
            ->where('u.UBIC_TIPO', 'picking')->where('u.UBIC_ESTADO', 'activa')->when($excepto, fn ($w) => $w->where('u.UBIC_CODIGO', '!=', $excepto))
            ->groupBy('u.UBIC_ID')->orderByRaw('abs(sum(s."STOC_CANTIDAD")) desc')->value('u.UBIC_ID');

        return $id ? Ubicacion::find($id) : null;
    }

    /** Disponible en el sistema para trasladar (lo bloqueado no se mueve). */
    protected function disponible(Bodega $b, string $codigo, string $sku, string $lote): int
    {
        return max(0, (int) DB::table('IDG_STOCK as s')->join('IDG_UBICACIONES as u', 'u.UBIC_ID', '=', 's.UBIC_ID')->where('s.BODE_ID', $b->BODE_ID)
            ->where('u.UBIC_CODIGO', $codigo)->where('s.STOC_SKU', $sku)->where('s.STOC_LOTE', $lote)->where('s.STOC_ESTADO', 'disponible')->sum('s.STOC_CANTIDAD'));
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

    private static function codigo(?string $leido): ?string
    {
        $t = trim((string) $leido);

        return $t === '' ? null : (ReglasInventario::leerQr($t) ?? mb_strtoupper($t));
    }
}

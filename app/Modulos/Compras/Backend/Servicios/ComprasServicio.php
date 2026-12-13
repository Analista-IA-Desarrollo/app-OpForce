<?php

namespace App\Modulos\Compras\Backend\Servicios;

use App\Modulos\Compras\Backend\Modelos\Configuracion;
use App\Modulos\Compras\Backend\Modelos\Item;
use App\Modulos\Compras\Backend\Modelos\Nota;
use App\Modulos\Compras\Backend\Modelos\Orden;
use App\Modulos\Compras\Backend\Modelos\Precio;
use App\Modulos\Compras\Backend\Modelos\Producto;
use App\Modulos\Compras\Backend\Modelos\Solicitud;
use App\Nucleo\Backend\Modelos\Empleador;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Reglas de negocio del módulo de Compras (portadas de Sistemas-Compras).
 */
class ComprasServicio
{
    public const ESTADOS = [
        'pendiente' => ['Por atender', 'warn', 'fas fa-inbox'],
        'en_pedido' => ['Con el proveedor', 'info', 'fas fa-truck-fast'],
        'completada' => ['Completada', 'ok', 'fas fa-circle-check'],
        'cancelada' => ['Cancelada', 'bad', 'fas fa-ban'],
    ];

    public const ETAPAS = [
        'pendiente' => ['Por atender', 'fas fa-inbox', '#b7791f'],
        'armando' => ['Armando órdenes', 'fas fa-layer-group', '#5662b9'],
        'en_pedido' => ['Con el proveedor', 'fas fa-truck-fast', '#0b7fab'],
        'finalizada' => ['Finalizadas', 'fas fa-circle-check', '#1f8a4c'],
    ];

    public const PRIORIDADES = ['baja' => 'Baja', 'media' => 'Media', 'alta' => 'Alta', 'urgente' => 'Urgente'];

    public const NOTAS_RAPIDAS = ['Entregado en bodega', 'Recibido a satisfacción', 'Factura pendiente de envío por el proveedor', 'Servicio prestado', 'Entrega parcial, resto pendiente'];

    /* ------------------------------------------------------------------ */
    /* Usuario, permisos y empresa */
    /* ------------------------------------------------------------------ */

    public static function puede(string $que): bool
    {
        $u = auth()->user();
        if (! $u) {
            return false;
        }
        if ($u->hasAnyRole(['admin', 'owner'])) {
            return true;
        }
        try {
            return match ($que) {
                'solicitar' => $u->can('compras-solicitar') || $u->can('compras-gestionar') || $u->can('compras-admin'),
                'gestionar' => $u->can('compras-gestionar') || $u->can('compras-admin'),
                'admin' => $u->can('compras-admin'),
                default => false,
            };
        } catch (\Throwable $e) {
            return false;
        }
    }

    public static function autorizar(string $que): void
    {
        abort_unless(static::puede($que), 403, 'No tienes permiso para esta opción de Compras.');
    }

    /** Empresas que el usuario puede usar en compras. */
    public static function empresas(): Collection
    {
        $u = auth()->user();
        $todas = Empleador::query()->orderBy('EMPL_NOMBRECOMERCIAL')->get(['EMPL_ID', 'EMPL_NOMBRECOMERCIAL', 'EMPL_NIT', 'EMPL_COLOR']);
        if (! $u || $u->hasAnyRole(['admin', 'owner']) || static::puede('gestionar')) {
            return $todas;
        }
        $mias = $u->empleadores()->pluck('EMPLEADORES.EMPL_ID')->all();

        return $mias ? $todas->whereIn('EMPL_ID', $mias)->values() : $todas;
    }

    /** Empresa activa (elegida en sesión, o la única/primera disponible). */
    public static function empresa(): ?int
    {
        $lista = static::empresas();
        $sel = session('compras.empl');
        if ($sel && $lista->contains('EMPL_ID', $sel)) {
            return (int) $sel;
        }

        return $lista->first()?->EMPL_ID;
    }

    /* ------------------------------------------------------------------ */
    /* Ventana de solicitudes */
    /* ------------------------------------------------------------------ */

    public static function ventana(?int $empl, ?Carbon $hoy = null): array
    {
        $c = Configuracion::para($empl);
        $hoy = $hoy ?: now();
        $d = $hoy->day;
        $ini = (int) $c->CONF_DIA_INICIO;
        $fin = (int) $c->CONF_DIA_FIN;
        $enRango = $ini <= $fin ? ($d >= $ini && $d <= $fin) : ($d >= $ini || $d <= $fin);
        $abierta = ! $c->CONF_VENTANA_ACTIVA || $enRango || $c->CONF_ABIERTA_EXTRA;

        // Fin del ciclo actual y próxima apertura
        $hasta = null;
        if ($c->CONF_VENTANA_ACTIVA && $enRango) {
            $mes = ($ini > $fin && $d >= $ini) ? $hoy->copy()->startOfMonth()->addMonth() : $hoy->copy()->startOfMonth();
            $hasta = $mes->copy()->day(min($fin, $mes->daysInMonth));
        }
        $proxima = null;
        if ($c->CONF_VENTANA_ACTIVA && ! $enRango) {
            $proxima = $d < $ini ? $hoy->copy()->day(min($ini, $hoy->daysInMonth)) : $hoy->copy()->addMonthNoOverflow()->day(min($ini, $hoy->copy()->addMonthNoOverflow()->daysInMonth));
        }

        return [
            'config' => $c,
            'activa' => (bool) $c->CONF_VENTANA_ACTIVA,
            'abierta' => $abierta,
            'extra' => ! $enRango && $c->CONF_ABIERTA_EXTRA && $c->CONF_VENTANA_ACTIVA,
            'hasta' => $hasta,
            'dias' => $hasta ? $hoy->copy()->startOfDay()->diffInDays($hasta->copy()->startOfDay()) + 1 : null,
            'proxima' => $proxima,
            'mensaje' => $c->CONF_MENSAJE,
        ];
    }

    /* ------------------------------------------------------------------ */
    /* Estados, etapas y urgencia */
    /* ------------------------------------------------------------------ */

    public static function etapa(Solicitud $s): string
    {
        if ($s->SOLI_ESTADO === 'cancelada') {
            return 'cancelada';
        }
        if ($s->SOLI_ESTADO === 'completada') {
            return 'finalizada';
        }
        $items = $s->items;
        $con = $items->whereNotNull('OCOM_ID')->count();
        if ($items->isNotEmpty() && $con === $items->count()) {
            return 'en_pedido';
        }

        return $con > 0 ? 'armando' : 'pendiente';
    }

    /** Nivel de urgencia: ok | warn | crit, con el motivo. */
    public static function urgencia(Solicitud $s): array
    {
        if (in_array($s->SOLI_ESTADO, ['completada', 'cancelada'])) {
            return ['nivel' => 'ok', 'motivo' => null, 'dias' => null];
        }
        $ref = $s->SOLI_FECHAMODIFICADO ?: $s->SOLI_FECHACREADO;
        $horas = $ref ? Carbon::parse($ref)->diffInHours(now(), true) : 0;
        $dias = $s->SOLI_FECHAREQUERIDA ? (int) ceil(now()->startOfDay()->diffInDays(Carbon::parse($s->SOLI_FECHAREQUERIDA)->startOfDay(), false)) : null;
        $pend = $s->SOLI_ESTADO === 'pendiente';
        $reglas = [
            [$dias !== null && $dias < 0, 'crit', 'Vencida hace '.abs((int) $dias).' d'],
            [$s->SOLI_PRIORIDAD === 'urgente' && $pend && $horas > 4, 'crit', 'Urgente sin atender'],
            [$dias !== null && $dias <= 1, 'crit', $dias === 0 ? 'Vence hoy' : 'Vence mañana'],
            [$pend && $horas > 24, 'crit', 'Más de 24 h sin atender'],
            [$dias !== null && $dias <= 3, 'warn', "Vence en $dias d"],
            [$pend && $horas > 8, 'warn', 'Más de 8 h sin atender'],
        ];
        foreach ($reglas as [$cond, $nivel, $motivo]) {
            if ($cond) {
                return ['nivel' => $nivel, 'motivo' => $motivo, 'dias' => $dias];
            }
        }

        return ['nivel' => 'ok', 'motivo' => null, 'dias' => $dias];
    }

    public static function requiereAtencion(Solicitud $s): bool
    {
        return ! in_array($s->SOLI_ESTADO, ['completada', 'cancelada']) && ($s->SOLI_PRIORIDAD === 'urgente' || static::urgencia($s)['nivel'] !== 'ok');
    }

    /* ------------------------------------------------------------------ */
    /* Consecutivos y bitácora */
    /* ------------------------------------------------------------------ */

    public static function siguiente(string $tipo, ?int $empl): int
    {
        [$tabla, $col] = $tipo === 'OCOM' ? ['CMP_ORDENES', 'OCOM_NUMERO'] : ['CMP_SOLICITUDES', 'SOLI_NUMERO'];
        // Bloqueo transaccional para que dos personas no tomen el mismo número
        DB::statement('LOCK TABLE "'.$tabla.'" IN SHARE ROW EXCLUSIVE MODE');

        return (int) DB::table($tabla)->where('EMPL_ID', $empl)->max($col) + 1;
    }

    public static function nota(Solicitud|int $s, string $texto, string $tipo = 'general'): void
    {
        $u = auth()->user();
        Nota::create([
            'SOLI_ID' => is_int($s) ? $s : $s->SOLI_ID,
            'NOTA_TIPO' => $tipo,
            'NOTA_TEXTO' => $texto,
            'NOTA_AUTOR' => $u ? Str::title(Str::lower($u->name ?: $u->username)) : 'Sistema',
        ]);
    }

    /* ------------------------------------------------------------------ */
    /* Catálogo de precios */
    /* ------------------------------------------------------------------ */

    /** Precios de catálogo [nombreProveedor => precio] de un producto. */
    public static function precios(?int $cpro): array
    {
        if (! $cpro) {
            return [];
        }

        return Precio::where('CPRO_ID', $cpro)->orderBy('CPRE_PRECIO')->pluck('CPRE_PRECIO', 'CPRE_PROVEEDOR')->map(fn ($v) => (float) $v)->all();
    }

    /** Actualiza el precio del catálogo si cambió (≥ 0,5) o si el proveedor no tenía precio. */
    public static function actualizarPrecio(?int $cpro, string $proveedor, float $precio, ?int $prov = null): void
    {
        if (! $cpro || $precio <= 0 || trim($proveedor) === '') {
            return;
        }
        $p = Precio::where('CPRO_ID', $cpro)->whereRaw('lower(trim("CPRE_PROVEEDOR")) = ?', [Str::lower(trim($proveedor))])->first();
        if (! $p) {
            Precio::create(['CPRO_ID' => $cpro, 'PROV_ID' => $prov, 'CPRE_PROVEEDOR' => trim($proveedor), 'CPRE_PRECIO' => $precio]);
        } elseif (abs($p->CPRE_PRECIO - $precio) >= 0.5) {
            $p->update(['CPRE_PRECIO' => $precio] + ($prov ? ['PROV_ID' => $prov] : []));
        }
    }

    /* ------------------------------------------------------------------ */
    /* Órdenes de compra */
    /* ------------------------------------------------------------------ */

    /**
     * Crea una orden por proveedor a partir de un reparto de ítems.
     *
     * $grupos = [ ['proveedor' => 'X', 'nit' => '', 'prov_id' => null, 'lineas' => [ ['item' => SITE_ID, 'cantidad' => n, 'precio' => p], ... ]], ... ]
     * Un ítem asignado completo a un solo proveedor se vincula a la orden; si se
     * reparte o se pide parcial, se divide en ítems nuevos y el original conserva
     * el saldo sin orden.
     */
    public static function crearOrdenes(array $grupos, ?string $observaciones, ?int $empl): Collection
    {
        // Validaciones de nombres
        $nombres = collect($grupos)->map(fn ($g) => Str::lower(trim($g['proveedor'] ?? '')));
        if ($nombres->contains('')) {
            throw ValidationException::withMessages(['proveedor' => 'Cada orden necesita el nombre del proveedor.']);
        }
        if ($nombres->duplicates()->isNotEmpty()) {
            throw ValidationException::withMessages(['proveedor' => 'El mismo proveedor aparece dos veces.']);
        }

        // Cantidades por ítem
        $porItem = [];
        foreach ($grupos as $g) {
            foreach ($g['lineas'] as $l) {
                if (($l['cantidad'] ?? 0) <= 0) {
                    continue;
                }
                $porItem[$l['item']][] = $l + ['proveedor' => $g['proveedor']];
            }
        }
        if (! $porItem) {
            throw ValidationException::withMessages(['items' => 'Selecciona al menos un ítem con cantidad.']);
        }

        return DB::transaction(function () use ($grupos, $porItem, $observaciones, $empl) {
            $items = Item::whereIn('SITE_ID', array_keys($porItem))->lockForUpdate()->get()->keyBy('SITE_ID');
            foreach ($porItem as $id => $lineas) {
                $it = $items[$id] ?? null;
                if (! $it) {
                    throw ValidationException::withMessages(['items' => "El ítem $id ya no existe."]);
                }
                if ($it->OCOM_ID) {
                    throw ValidationException::withMessages(['items' => "«{$it->SITE_DESCRIPCION}» ya tiene orden de compra."]);
                }
                if (collect($lineas)->sum('cantidad') - $it->SITE_CANTIDAD > 0.0001) {
                    throw ValidationException::withMessages(['items' => "Se repartió más de lo pedido en «{$it->SITE_DESCRIPCION}»."]);
                }
                // Cuenta de mayor elegida en el cuadro comparativo: queda en el ítem (y en sus partes si se divide) y de ahí va a SAP
                $cuenta = collect($lineas)->first(fn ($l) => ! empty($l['cuenta']));
                if ($cuenta) {
                    $it->SITE_CUENTAMAYOR = $cuenta['cuenta'];
                    $it->SITE_NOMBRECUENTAMAYOR = $cuenta['cuenta_nombre'] ?? null;
                }
            }

            $ordenes = collect();
            $tocadas = [];
            foreach ($grupos as $g) {
                $lineas = collect($g['lineas'])->filter(fn ($l) => ($l['cantidad'] ?? 0) > 0);
                if ($lineas->isEmpty()) {
                    continue;
                }
                $orden = Orden::create([
                    'EMPL_ID' => $empl,
                    'OCOM_NUMERO' => static::siguiente('OCOM', $empl),
                    'PROV_ID' => $g['prov_id'] ?? null,
                    'OCOM_PROVEEDOR' => trim($g['proveedor']),
                    'OCOM_NIT' => $g['nit'] ?? null,
                    'OCOM_CONTACTO' => $g['contacto'] ?? null,
                    'OCOM_ESTADO' => 'en_proceso',
                    'OCOM_OBSERVACIONES' => $observaciones,
                ]);
                $valor = 0;
                foreach ($lineas as $l) {
                    $it = $items[$l['item']];
                    $cant = (float) $l['cantidad'];
                    $precio = (float) ($l['precio'] ?? $it->SITE_PRECIO);
                    $completo = count($porItem[$l['item']]) === 1 && abs($cant - $it->SITE_CANTIDAD) < 0.0001;
                    if ($completo) {
                        $it->update(['OCOM_ID' => $orden->OCOM_ID, 'SITE_PRECIO' => $precio, 'SITE_ESTADOPEDIDO' => 'pendiente']);
                    } else {
                        $nuevo = $it->replicate(['SITE_FECHACREADO', 'SITE_FECHAMODIFICADO']);
                        $nuevo->fill([
                            'SITE_CANTIDAD' => $cant, 'SITE_CANTIDADORIGINAL' => $it->SITE_CANTIDADORIGINAL ?: $it->SITE_CANTIDAD,
                            'SITE_ORIGEN_ID' => $it->SITE_ORIGEN_ID ?: $it->SITE_ID, 'OCOM_ID' => $orden->OCOM_ID,
                            'SITE_PRECIO' => $precio, 'SITE_ESTADOPEDIDO' => 'pendiente',
                        ])->save();
                        $it->SITE_CANTIDADORIGINAL = $it->SITE_CANTIDADORIGINAL ?: $it->SITE_CANTIDAD;
                        $it->SITE_CANTIDAD = round($it->SITE_CANTIDAD - $cant, 4);
                    }
                    $valor += $cant * $precio;
                    static::actualizarPrecio($it->CPRO_ID, $g['proveedor'], $precio, $g['prov_id'] ?? null);
                    $tocadas[$it->SOLI_ID] = true;
                }
                $orden->update(['OCOM_VALOR' => round($valor, 2)]);
                $ordenes->push($orden);
            }

            // Saldos: el ítem original queda con lo que no se asignó (o se elimina si quedó en cero)
            foreach ($items as $it) {
                if ($it->isDirty('SITE_CANTIDAD') && $it->SITE_CANTIDAD <= 0.0001) {
                    $it->forceDelete();
                } elseif ($it->isDirty()) { // saldo y/o cuenta elegida
                    $it->save();
                }
            }

            foreach (array_keys($tocadas) as $sid) {
                $s = Solicitud::find($sid);
                if ($s && $s->SOLI_ESTADO === 'pendiente') {
                    $s->update(['SOLI_ESTADO' => 'en_pedido']);
                }
                static::nota($sid, 'Se armaron órdenes de compra: '.$ordenes->map(fn ($o) => $o->codigo.' · '.$o->OCOM_PROVEEDOR)->implode(', ').'.', 'seguimiento');
            }

            return $ordenes;
        });
    }

    /** Marca/desmarca un ítem como pedido al proveedor. */
    public static function toggleSolicitado(Item $it): Item
    {
        if ($it->SITE_ESTADOPEDIDO === 'completado' || ! $it->OCOM_ID) {
            return $it;
        }
        $pedido = $it->SITE_ESTADOPEDIDO !== 'solicitado';
        $it->update(['SITE_ESTADOPEDIDO' => $pedido ? 'solicitado' : 'pendiente', 'SITE_FECHASOLICITADO' => $pedido ? now() : null]);

        return $it;
    }

    /** Cierra un ítem con factura (ruta) o con una nota. */
    public static function completarItem(Item $it, ?array $factura, ?string $nota, ?string $numero, ?float $valor): void
    {
        if (! $factura && trim((string) $nota) === '') {
            throw ValidationException::withMessages(['nota' => 'Adjunta la factura o escribe una nota de cierre.']);
        }
        DB::transaction(function () use ($it, $factura, $nota, $numero, $valor) {
            $it->update([
                'SITE_ESTADOPEDIDO' => 'completado',
                'SITE_FECHACOMPLETADO' => now(),
                'SITE_FECHASOLICITADO' => $it->SITE_FECHASOLICITADO ?: now(),
                'SITE_FACTURA' => $factura['ruta'] ?? $it->SITE_FACTURA,
                'SITE_FACTURANOMBRE' => $factura['nombre'] ?? $it->SITE_FACTURANOMBRE,
                'SITE_NOTACIERRE' => $nota ? Str::limit($nota, 490) : $it->SITE_NOTACIERRE,
                'SITE_NUMEROFACTURA' => $numero ?: $it->SITE_NUMEROFACTURA,
                'SITE_VALORFACTURA' => ($valor ?? 0) > 0 ? $valor : $it->SITE_VALORFACTURA,
            ]);
            static::recalcular($it->fresh());
        });
    }

    /** Recalcula la orden y la solicitud después de cerrar ítems. */
    public static function recalcular(Item $it): void
    {
        if ($it->OCOM_ID) {
            $o = Orden::find($it->OCOM_ID);
            $items = Item::where('OCOM_ID', $it->OCOM_ID)->get();
            $o?->update(['OCOM_ESTADO' => $items->every(fn ($i) => $i->SITE_ESTADOPEDIDO === 'completado') ? 'completada' : 'en_proceso']);
        }
        $s = Solicitud::with('items')->find($it->SOLI_ID);
        if ($s && $s->items->isNotEmpty() && $s->items->every(fn ($i) => $i->OCOM_ID && $i->SITE_ESTADOPEDIDO === 'completado')) {
            $s->update(['SOLI_ESTADO' => 'completada', 'SOLI_ARCHIVADO' => true, 'SOLI_FECHAARCHIVADO' => now()]);
            static::nota($s, 'Todos los ítems quedaron cerrados: la solicitud se completó y pasó al historial.', 'sistema');
        }
    }

    /** Proveedor más barato del catálogo para cada ítem sin orden. */
    public static function sinOrden(?int $empl): Collection
    {
        $items = Item::query()
            ->whereNull('OCOM_ID')
            ->whereHas('solicitud', fn ($q) => $q->where('EMPL_ID', $empl)->whereIn('SOLI_ESTADO', ['pendiente', 'en_pedido'])->where('SOLI_ARCHIVADO', false))
            ->with(['solicitud', 'producto.precios'])
            ->get();

        return $items->map(function (Item $i) {
            $precios = $i->producto ? $i->producto->precios->sortBy('CPRE_PRECIO') : collect();
            $mejor = $precios->first();
            $peor = $precios->last();
            $i->setAttribute('mejor_proveedor', $mejor?->CPRE_PROVEEDOR);
            $i->setAttribute('mejor_precio', $mejor?->CPRE_PRECIO);
            $i->setAttribute('ahorro', $mejor && $peor ? ($peor->CPRE_PRECIO - $mejor->CPRE_PRECIO) * $i->SITE_CANTIDAD : 0);
            $i->setAttribute('catalogo', $precios->pluck('CPRE_PRECIO', 'CPRE_PROVEEDOR')->map(fn ($v) => (float) $v)->all());

            return $i;
        });
    }

    /** Busca productos activos del catálogo de la empresa. */
    public static function buscarProductos(?int $empl, string $q, int $limit = 20): Collection
    {
        $q = trim($q);

        return Producto::query()
            ->where('CPRO_ACTIVO', true)
            ->where(fn ($w) => $w->where('EMPL_ID', $empl)->orWhereNull('EMPL_ID'))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('CPRO_DESCRIPCION', 'ilike', "%$q%")->orWhere('CPRO_CODIGO', 'ilike', "%$q%")->orWhere('CPRO_GRUPO', 'ilike', "%$q%")))
            ->orderByRaw('CASE WHEN "CPRO_DESCRIPCION" ILIKE ? THEN 0 ELSE 1 END', ["$q%"])
            ->orderBy('CPRO_DESCRIPCION')
            ->limit($limit)
            ->get();
    }
}

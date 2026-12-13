<?php

namespace App\Modulos\Indega\Backend\Servicios\Retornos;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Devolucion;
use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Modulos\Indega\Backend\Servicios\Apoyo\Actor;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use App\Modulos\Indega\Backend\Servicios\Inventario\MarbetesInventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\SapInventarioServicio;
use App\Modulos\Indega\Backend\Servicios\Inventario\TareasPisoServicio;
use App\Modulos\Indega\Backend\Servicios\Muelle\CitasServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\BitacoraServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\OrdenArmadoServicio;
use Illuminate\Support\Facades\DB;

/**
 * Devoluciones (pieza 9): lo que el cliente no recibió o devolvió y vuelve en el camión. El patinador lo
 * registra al descargar, por cliente (SKU, cantidad y motivo); el supervisor lo clasifica (apto, dañado,
 * vencido o destrucción) y se reporta al cliente y a SAP (nota crédito). Si el motivo es error de despacho se
 * liga al marbete y a su armador (cuenta en su calidad). Inventario: lo devuelto entra a la ubicación
 * DEVOLUCION; al clasificarlo, lo apto vuelve a la familia (disponible para salir) y lo demás va a AVERIAS.
 */
class DevolucionesServicio
{
    const MOTIVOS = ['rechazo' => 'Rechazo del cliente', 'danado' => 'Dañado', 'vencido' => 'Vencido', 'error_despacho' => 'Error de despacho'];

    const CLASES = ['apto' => 'Apto', 'danado' => 'Dañado', 'vencido' => 'Vencido', 'destruccion' => 'Destrucción'];

    /**
     * Registra una o varias líneas del mismo regreso. $cab: cita o placa, ruta, camion, cliente; $lineas: [{sku, descripcion, cantidad, motivo, marbete (código), nota}].
     * Con la cita (o solo la placa) se completa lo que no se escribió: ruta, camión, manifiesto y cliente (si el
     * manifiesto tenía uno solo), sin volver a digitarlo.
     *
     * @return Devolucion[]
     */
    public function registrar(Bodega $b, array $cab, array $lineas, ?Actor $actor = null): array
    {
        $actor ??= Actor::actual();
        $cab = self::completar($b, $cab);
        $cita = $cab['_cita'] ?? null;
        $out = [];
        foreach ($lineas as $l) {
            $sku = OrdenArmadoServicio::normSku($l['sku'] ?? '');
            $cant = (int) ($l['cantidad'] ?? 0);
            $motivo = $l['motivo'] ?? '';
            if ($sku === '' || $cant <= 0 || ! isset(self::MOTIVOS[$motivo])) {
                continue;
            }
            $m = null;
            if ($motivo === 'error_despacho') {
                $m = ! empty($l['marbete']) ? Marbete::where('BODE_ID', $b->BODE_ID)->where('MARB_CODIGO', mb_strtoupper(trim($l['marbete'])))->latest('MARB_ID')->first() : null;
                $m ??= $this->marbeteDelSku($b, $sku, $cab['camion'] ?? $cita?->CITA_CAMION, $cab['ruta'] ?? $cita?->CITA_RUTA);
            }
            $out[] = Devolucion::create([
                'BODE_ID' => $b->BODE_ID, 'CITA_ID' => $cita?->CITA_ID, 'MANI_ID' => $cab['manifiestoId'] ?? null, 'MARB_ID' => $m?->MARB_ID, 'PERS_ID' => $m?->PERS_ID,
                'DEVO_RUTA' => $cab['ruta'] ?? $cita?->CITA_RUTA, 'DEVO_CAMION' => $cab['camion'] ?? $cita?->CITA_CAMION,
                'DEVO_CLIENTE' => isset($cab['cliente']) ? mb_substr(trim($cab['cliente']), 0, 150) : null, 'DEVO_SKU' => $sku,
                'DEVO_DESCRIPCION' => isset($l['descripcion']) ? mb_substr(trim($l['descripcion']), 0, 200) : $this->descripcion($b, $sku), 'DEVO_CANTIDAD' => $cant,
                'DEVO_MOTIVO' => $motivo, 'DEVO_FECHA' => now(), 'DEVO_NOTA' => isset($l['nota']) ? mb_substr($l['nota'], 0, 300) : null,
            ]);
        }
        if (! $out) {
            throw new \DomainException('Agrega al menos una línea con SKU, cantidad y motivo.');
        }
        foreach ($out as $d) {
            rescue(fn () => app(MarbetesInventarioServicio::class)->devolucion($d, $actor));
        }
        BitacoraServicio::registrar($b->BODE_ID, 'devolucion', "{$actor->nombre} registró ".count($out).' línea(s) de devolución'.(! empty($cab['cliente']) ? " de {$cab['cliente']}" : '')
            .(! empty($cab['ruta']) ? " (ruta {$cab['ruta']})" : ''), ['cantidad' => array_sum(array_map(fn ($d) => $d->DEVO_CANTIDAD, $out))], $actor);
        TiempoReal::avisar($b->BODE_ID, 'devolucion');

        return $out;
    }

    /**
     * Cabecera de un regreso completada con su viaje (CitasServicio::regreso): lo escrito manda; lo vacío se toma
     * de la cita o de la placa. También la usan los envases que vuelven. Devuelve $cab con '_cita' y 'manifiestoId'.
     */
    public static function completar(Bodega $b, array $cab): array
    {
        $v = app(CitasServicio::class)->regreso($b, ! empty($cab['cita']) ? (int) $cab['cita'] : null, $cab['placa'] ?? null);
        if (! $v) {
            return $cab;
        }
        foreach (['ruta', 'camion', 'cliente'] as $k) {
            if (trim((string) ($cab[$k] ?? '')) === '' && ! empty($v[$k])) {
                $cab[$k] = $v[$k];
            }
        }

        return array_merge($cab, ['_cita' => $v['cita'], 'cita' => $v['cita']->CITA_ID, 'manifiestoId' => $v['manifiestoId']]);
    }

    /** Marbete del turno (o reciente) del camión que llevaba ese SKU: para ligar un error de despacho. */
    protected function marbeteDelSku(Bodega $b, string $sku, ?string $camion, ?string $ruta): ?Marbete
    {
        $q = Marbete::where('BODE_ID', $b->BODE_ID)->where('MARB_ESTADO', 'completed')->where('MARB_FINAT', '>=', now()->subDays(3))
            ->whereHas('productos', fn ($p) => $p->whereRaw('LTRIM("MAPR_CODIGO", \'0\') = ?', [$sku]));
        if ($camion && str_starts_with($camion, 'cam:')) {
            $q->where('MARB_CAMION', substr($camion, 4));
        } elseif ($ruta) {
            $q->where('MARB_RUTA', 'like', explode('/', $ruta)[0].'%');
        } else {
            return null;
        }

        return $q->latest('MARB_FINAT')->first();
    }

    protected function descripcion(Bodega $b, string $sku): ?string
    {
        return DB::table('IDG_MAESTRO_PRODUCTOS')->where('BODE_ID', $b->BODE_ID)->where('MAPM_SKU', $sku)->value('MAPM_DESCRIPCION');
    }

    public function clasificar(Devolucion $d, string $clase, ?string $nota = null, ?Actor $actor = null): void
    {
        $actor ??= Actor::actual();
        abort_unless(isset(self::CLASES[$clase]), 422, 'Clasificación no válida.');
        $d->fill(['DEVO_CLASIFICACION' => $clase, 'DEVO_CLASIFICADOPOR' => $actor->nombre, 'DEVO_CLASIFICADOAT' => now(),
            'DEVO_NOTA' => $nota !== null && $nota !== '' ? mb_substr($nota, 0, 300) : $d->DEVO_NOTA])->save();
        rescue(fn () => app(MarbetesInventarioServicio::class)->devolucion($d, $actor));
        // Alguien tiene que llevarla físicamente a su destino (familia si es apta, AVERIAS si no): tarea para el patinador.
        if (SapInventarioServicio::disponible()) {
            rescue(fn () => app(TareasPisoServicio::class)->desdeDevolucion($d, app(MarbetesInventarioServicio::class)->ubicacionDevolucion(Bodega::find($d->BODE_ID), $d), $actor));
        }
        TiempoReal::avisar($d->BODE_ID, 'devolucion');
    }

    /** Marca como reportadas al cliente / SAP las devoluciones clasificadas que se indican. */
    public function reportar(Bodega $b, array $ids, ?Actor $actor = null): int
    {
        $actor ??= Actor::actual();
        $n = Devolucion::where('BODE_ID', $b->BODE_ID)->whereIn('DEVO_ID', $ids)->whereNotNull('DEVO_CLASIFICACION')->whereNull('DEVO_REPORTADOAT')
            ->update(['DEVO_REPORTADOAT' => now(), 'DEVO_MODIFICADOPOR' => $actor->usuario ?? 'SYSTEM', 'DEVO_FECHAMODIFICADO' => now()]);
        if ($n) {
            BitacoraServicio::registrar($b->BODE_ID, 'devolucion', "{$actor->nombre} reportó {$n} devolución(es) al cliente / SAP", ['cantidad' => $n], $actor);
        }

        return $n;
    }

    public function vista(Devolucion $d): array
    {
        return ['id' => $d->DEVO_ID, 'fecha' => $d->ms('DEVO_FECHA'), 'ruta' => $d->DEVO_RUTA, 'camion' => $d->DEVO_CAMION, 'cliente' => $d->DEVO_CLIENTE,
            'sku' => $d->DEVO_SKU, 'descripcion' => $d->DEVO_DESCRIPCION, 'cantidad' => (int) $d->DEVO_CANTIDAD, 'motivo' => $d->DEVO_MOTIVO,
            'motivoTexto' => self::MOTIVOS[$d->DEVO_MOTIVO] ?? $d->DEVO_MOTIVO, 'clasificacion' => $d->DEVO_CLASIFICACION, 'clasificadoPor' => $d->DEVO_CLASIFICADOPOR,
            'reportadoAt' => $d->ms('DEVO_REPORTADOAT'), 'marbete' => $d->marbete?->MARB_CODIGO, 'armador' => $d->PERS_ID ? $d->marbete?->armador?->nombre : null,
            'nota' => $d->DEVO_NOTA, 'registradoPor' => $d->DEVO_CREADOPOR];
    }

    /** Devoluciones recientes y el resumen por motivo, ruta y cliente (% por error de bodega). */
    public function tablero(Bodega $b, int $dias = 30): array
    {
        $ds = Devolucion::with('marbete.armador.tercero')->where('BODE_ID', $b->BODE_ID)->where('DEVO_FECHA', '>=', now()->subDays($dias))->orderByDesc('DEVO_FECHA')->get();
        $und = max(1, (int) $ds->sum('DEVO_CANTIDAD'));
        $agrupar = fn ($k) => $ds->groupBy($k)->map(fn ($g, $x) => ['clave' => $x ?: '—', 'lineas' => $g->count(), 'unidades' => (int) $g->sum('DEVO_CANTIDAD')])->sortByDesc('unidades')->values()->all();

        return [
            'devoluciones' => $ds->map(fn ($d) => $this->vista($d))->all(),
            'porMotivo' => $agrupar('DEVO_MOTIVO'),
            'porRuta' => $agrupar('DEVO_RUTA'),
            'porCliente' => $agrupar('DEVO_CLIENTE'),
            'pctErrorBodega' => (int) round($ds->where('DEVO_MOTIVO', 'error_despacho')->sum('DEVO_CANTIDAD') / $und * 100),
            'porClasificar' => $ds->whereNull('DEVO_CLASIFICACION')->count(),
            'porReportar' => $ds->whereNotNull('DEVO_CLASIFICACION')->whereNull('DEVO_REPORTADOAT')->count(),
        ];
    }
}

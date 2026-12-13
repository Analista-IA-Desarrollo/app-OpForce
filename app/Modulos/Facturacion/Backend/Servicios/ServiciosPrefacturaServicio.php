<?php

namespace App\Modulos\Facturacion\Backend\Servicios;

use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use App\Modulos\Facturacion\Backend\Modelos\PrefacturaLinea;
use App\Nucleo\Backend\Contratos\ServiciosFacturables;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Servicios de otros módulos en la prefactura de OpForce (hoy los de la bodega de Indega).
 *
 * Los módulos los entregan por el contrato del Núcleo ServiciosFacturables (etiqueta facturacion.servicios); aquí se
 * juntan con los apuntamientos de Agrícola para que haya una sola prefactura por cliente y periodo:
 *   - el lote los suma por cliente (sin contrato: las tarifas de los servicios son por cliente);
 *   - al crear la prefactura se guardan en PREFACTURAS_LINEAS (un servicio por día y sitio);
 *   - lo ya cobrado en una prefactura vigente no se vuelve a cobrar;
 *   - al anular o rechazar la prefactura, sus líneas se sueltan, como los apuntamientos.
 */
class ServiciosPrefacturaServicio
{
    /** Mientras no se corra la migración de PREFACTURAS_LINEAS, la prefactura sigue solo con apuntamientos. */
    public static function activo(): bool
    {
        static $activo = null;

        return $activo ??= Schema::hasTable('PREFACTURAS_LINEAS');
    }

    /** @return ServiciosFacturables[] */
    public static function fuentes(): array
    {
        return iterator_to_array(app()->tagged(ServiciosFacturables::ETIQUETA), false);
    }

    /**
     * Lo que falta por cobrar de esos clientes entre esas fechas.
     *
     * @return array{lineas: array<int, array>, avisos: string[]}
     */
    public static function porFacturar(array $clienteIds, string $desde, string $hasta): array
    {
        $clienteIds = array_values(array_unique(array_map('intval', array_filter($clienteIds))));
        $lineas = [];
        $avisos = [];
        if (! $clienteIds || ! static::activo()) {
            return compact('lineas', 'avisos');
        }
        foreach (static::fuentes() as $f) {
            try {
                $r = $f->porFacturar($clienteIds, $desde, $hasta);
            } catch (\Throwable $e) {
                report($e);
                $avisos[] = 'No se pudieron leer los servicios de '.$f->fuente().': '.$e->getMessage();

                continue;
            }
            foreach ($r['lineas'] ?? [] as $l) {
                if (in_array((int) $l['clienteId'], $clienteIds, true) && (float) $l['valor'] > 0) {
                    $lineas[] = ['fuente' => $f->fuente()] + $l;
                }
            }
            array_push($avisos, ...($r['avisos'] ?? []));
        }
        if (! $lineas) {
            return compact('lineas', 'avisos');
        }

        $cobradas = PrefacturaLinea::whereIn('CLIE_ID', $clienteIds)->whereBetween('PRLI_FECHA', [$desde, $hasta])
            ->get(['PRLI_FUENTE', 'PRLI_REFERENCIA', 'CLIE_ID', 'PRLI_FECHA', 'PRLI_SERVICIO'])
            ->mapWithKeys(fn ($x) => [static::clave($x->PRLI_FUENTE, $x->PRLI_REFERENCIA, (int) $x->CLIE_ID, $x->PRLI_FECHA->format('Y-m-d'), $x->PRLI_SERVICIO) => true])
            ->all();
        $lineas = array_values(array_filter($lineas, fn ($l) => ! isset($cobradas[static::clave($l['fuente'], $l['referencia'], (int) $l['clienteId'], $l['fecha'], $l['servicio'])])));

        return compact('lineas', 'avisos');
    }

    public static function clave(string $fuente, string $referencia, int $clienteId, string $fecha, string $servicio): string
    {
        return implode('|', [$fuente, $referencia, $clienteId, $fecha, $servicio]);
    }

    /**
     * Totales por cliente, con la misma forma que los apuntamientos del lote (CLIE_ID, CLCO_ID nulo, count, total).
     *
     * @return array<int, array{count:int,total:float}>
     */
    public static function totalesPorCliente(array $lineas): array
    {
        $t = [];
        foreach ($lineas as $l) {
            $c = (int) $l['clienteId'];
            $t[$c] ??= ['count' => 0, 'total' => 0.0];
            $t[$c]['count']++;
            $t[$c]['total'] = round($t[$c]['total'] + (float) $l['valor'], 2);
        }

        return $t;
    }

    /** Lo que esta prefactura debe tomar: del cliente, en el periodo del lote. Solo las prefacturas sin contrato. */
    public static function paraPrefactura(Prefactura $prefact): array
    {
        if ($prefact->CLCO_ID) {
            return [];
        }
        $lote = $prefact->lote;

        return static::porFacturar([(int) $prefact->CLIE_ID], $lote->PFLO_FECHADESDE->format('Y-m-d'), $lote->PFLO_FECHAHASTA->format('Y-m-d'))['lineas'];
    }

    /** Guarda en la prefactura los servicios que le tocan. Devuelve cuántas líneas quedaron. */
    public static function ligar(Prefactura $prefact): int
    {
        $lineas = static::paraPrefactura($prefact);
        if (! $lineas) {
            return 0;
        }
        $por = auth()->check() ? auth()->user()->username : 'SYSTEM';
        $ahora = now();
        $filas = array_map(fn ($l) => [
            'PRFA_ID' => $prefact->PRFA_ID, 'CLIE_ID' => (int) $l['clienteId'], 'PRLI_FUENTE' => mb_substr($l['fuente'], 0, 20),
            'PRLI_REFERENCIA' => mb_substr($l['referencia'], 0, 40), 'PRLI_REFERENCIATEXTO' => mb_substr((string) ($l['referenciaTexto'] ?? ''), 0, 150),
            'PRLI_FECHA' => $l['fecha'], 'PRLI_SERVICIO' => mb_substr($l['servicio'], 0, 30), 'PRLI_DESCRIPCION' => mb_substr($l['descripcion'], 0, 150),
            'PRLI_UNIDAD' => mb_substr((string) ($l['unidad'] ?? ''), 0, 30), 'PRLI_CANTIDAD' => round((float) $l['cantidad'], 2),
            'PRLI_TARIFA' => round((float) $l['tarifa'], 2), 'PRLI_VALOR' => round((float) $l['valor'], 2),
            'PRLI_CREADOPOR' => $por, 'PRLI_FECHACREADO' => $ahora,
        ], $lineas);
        foreach (array_chunk($filas, 200) as $lote) {
            DB::table('PREFACTURAS_LINEAS')->insert($lote);
        }

        return count($filas);
    }

    /** Suelta los servicios de una prefactura que se anula o que el cliente rechaza. Devuelve cuántas líneas soltó. */
    public static function soltar(Prefactura $prefact): int
    {
        if (! static::activo()) {
            return 0;
        }

        return DB::table('PREFACTURAS_LINEAS')->where('PRFA_ID', $prefact->PRFA_ID)->whereNull('PRLI_FECHAELIMINADO')->update([
            'PRLI_FECHAELIMINADO' => now(), 'PRLI_ELIMINADOPOR' => auth()->check() ? auth()->user()->username : 'cliente',
        ]);
    }

    /** Líneas de servicios de la prefactura, en orden. */
    public static function deLaPrefactura(Prefactura $prefact)
    {
        if (! static::activo()) {
            return collect();
        }

        return PrefacturaLinea::where('PRFA_ID', $prefact->PRFA_ID)->orderBy('PRLI_FECHA')->orderBy('PRLI_REFERENCIA')->orderBy('PRLI_SERVICIO')->get();
    }
}

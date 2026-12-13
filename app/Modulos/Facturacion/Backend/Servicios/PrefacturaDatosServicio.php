<?php

namespace App\Modulos\Facturacion\Backend\Servicios;

use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Los apuntamientos que pertenecen a una prefactura y sus cifras.
 *
 * Desde la migración 2025_10_16 (operaciones-agricola) cada apuntamiento queda ligado a su
 * prefactura por APUNTAMIENTOS.PRFA_ID (lo pone el listener PrefacturarApuntamientos).
 * Antes se ligaba al lote por APUNTAMIENTOS.PFLO_ID; el PDF y el Excel seguían filtrando por esa
 * columna vieja, por eso salían vacíos y en $0. Aquí se usa PRFA_ID y, solo para prefacturas
 * antiguas sin apuntamientos ligados, el criterio anterior (lote + cliente + contrato).
 */
class PrefacturaDatosServicio
{
    /** Apuntamientos de la prefactura, con todas las tablas que se necesitan para describirlos. */
    public static function consulta(Prefactura $prefact): Builder
    {
        $q = Apuntamiento::query()
            ->join('ORDENESRECURSOS', 'ORDENESRECURSOS.ORRE_ID', '=', 'APUNTAMIENTOS.ORRE_ID')
            ->join('ORDENESSERVICIOS', 'ORDENESSERVICIOS.ORSE_ID', '=', 'ORDENESRECURSOS.ORSE_ID')
            ->join('CLIENTES', 'CLIENTES.CLIE_ID', '=', 'ORDENESSERVICIOS.CLIE_ID')
            ->join('SERVICIOS', 'SERVICIOS.SERV_ID', '=', 'ORDENESSERVICIOS.SERV_ID')
            ->leftJoin('ZONAS', 'ZONAS.ZONA_ID', '=', 'ORDENESSERVICIOS.ZONA_ID')
            ->leftJoin('TERCEROS', 'TERCEROS.TERC_ID', '=', 'APUNTAMIENTOS.TERC_ID')
            ->leftJoin('PROVEEDORES', 'PROVEEDORES.PROV_ID', '=', 'APUNTAMIENTOS.PROV_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->leftJoin('CARGOS', 'CARGOS.CARG_ID', '=', 'TARIFAS.CARG_ID')
            ->leftJoin('RECURSOS', 'RECURSOS.RECU_ID', '=', 'TARIFAS.RECU_ID')
            ->leftJoin('UNIDADES_MEDIDA', 'UNIDADES_MEDIDA.UNME_ID', '=', 'TARIFAS.UNME_ID');

        if (static::ligados($prefact)) {
            return $q->where('APUNTAMIENTOS.PRFA_ID', $prefact->PRFA_ID);
        }

        // Prefacturas anteriores a PRFA_ID: lote + cliente + contrato (o sin contrato).
        $q->where('APUNTAMIENTOS.PFLO_ID', $prefact->PFLO_ID)
            ->where('ORDENESSERVICIOS.CLIE_ID', $prefact->CLIE_ID);

        return $prefact->CLCO_ID
            ? $q->where('ORDENESSERVICIOS.CLCO_ID', $prefact->CLCO_ID)
            : $q->whereNull('ORDENESSERVICIOS.CLCO_ID');
    }

    /**
     * Apuntamientos que la prefactura debe tomar: del cliente y contrato (o sin contrato),
     * con fecha dentro del lote y que aún no estén en otra prefactura.
     */
    public static function porFacturar(Prefactura $prefact): Builder
    {
        $lote = $prefact->lote;

        return Apuntamiento::query()
            ->whereHas('ordenrecurso.ordenservicio', function (Builder $q) use ($prefact) {
                $q->where('ORDENESSERVICIOS.CLIE_ID', $prefact->CLIE_ID);
                $prefact->CLCO_ID
                    ? $q->where('ORDENESSERVICIOS.CLCO_ID', $prefact->CLCO_ID)
                    : $q->whereNull('ORDENESSERVICIOS.CLCO_ID');
            })
            ->whereBetween('APUNTAMIENTOS.APUN_FECHA', [$lote->PFLO_FECHADESDE->format('Y-m-d'), $lote->PFLO_FECHAHASTA->format('Y-m-d')])
            ->whereNull('APUNTAMIENTOS.PRFA_ID');
    }

    /** ¿La prefactura tiene apuntamientos ligados por PRFA_ID? */
    public static function ligados(Prefactura $prefact): bool
    {
        return Apuntamiento::where('PRFA_ID', $prefact->PRFA_ID)->exists();
    }

    /**
     * Todo lo que necesita el PDF: detalle consolidado, resúmenes, indicadores y validaciones.
     */
    public static function resumen(Prefactura $prefact): array
    {
        $tipo = DB::raw('COALESCE("RECURSOS"."RECU_TIPO", \'SIN TIPO\') as "TIPO"');

        // Detalle consolidado: una línea por tipo de recurso, zona, servicio, unidad y valor unitario.
        $lineas = static::consulta($prefact)
            ->select([
                $tipo,
                DB::raw('COALESCE("ZONAS"."ZONA_DESCRIPCION", \'Sin zona\') as "ZONA"'),
                'SERVICIOS.SERV_DESCRIPCION as SERVICIO',
                DB::raw('COALESCE("UNIDADES_MEDIDA"."UNME_DESCRIPCION", \'—\') as "UNIDAD"'),
                DB::raw('COALESCE("APUNTAMIENTOS"."APUN_VALORUNIVENTA", 0) as "UNITARIO"'),
                DB::raw('SUM(COALESCE("APUNTAMIENTOS"."APUN_CANTIDAD", 0)::numeric) as "CANTIDAD"'),
                DB::raw('SUM(COALESCE("APUNTAMIENTOS"."APUN_VALORVENTA", 0)::numeric) as "VALOR"'),
                DB::raw('COUNT(*) as "REGISTROS"'),
                DB::raw('COUNT(DISTINCT "ORDENESSERVICIOS"."ORSE_ID") as "ORDENES"'),
                DB::raw('MIN("APUNTAMIENTOS"."APUN_FECHA") as "DESDE"'),
                DB::raw('MAX("APUNTAMIENTOS"."APUN_FECHA") as "HASTA"'),
            ])
            ->groupBy([DB::raw('1'), DB::raw('2'), 'SERVICIOS.SERV_DESCRIPCION', DB::raw('4'), DB::raw('5')])
            ->orderBy('TIPO')->orderBy('ZONA')->orderBy('SERVICIO')->orderByDesc('VALOR')
            ->get()
            ->map(function ($l) {
                $l->CANTIDAD = (float) $l->CANTIDAD;
                $l->VALOR = (float) $l->VALOR;
                $l->UNITARIO = (float) $l->UNITARIO;
                $l->REGISTROS = (int) $l->REGISTROS;
                // Diferencia entre lo registrado y cantidad × valor unitario (redondeos o tarifas cambiadas).
                $l->DIFERENCIA = round($l->VALOR - $l->CANTIDAD * $l->UNITARIO, 0);

                return $l;
            });

        // Servicios de otros módulos (bodega de Indega), consolidados igual: sitio, servicio, unidad y tarifa.
        $lineas = $lineas->concat(static::lineasServicios($prefact))->values();

        $total = (float) $lineas->sum('VALOR');

        // Indicadores generales (sobre los apuntamientos, no sobre las líneas agrupadas).
        $ind = static::consulta($prefact)->select([
            DB::raw('COUNT(*) as "REGISTROS"'),
            DB::raw('COUNT(DISTINCT "ORDENESSERVICIOS"."ORSE_ID") as "ORDENES"'),
            DB::raw('COUNT(DISTINCT "ORDENESSERVICIOS"."ZONA_ID") as "ZONAS"'),
            DB::raw('COUNT(DISTINCT "ORDENESSERVICIOS"."SERV_ID") as "SERVICIOS"'),
            DB::raw('MIN("APUNTAMIENTOS"."APUN_FECHA") as "DESDE"'),
            DB::raw('MAX("APUNTAMIENTOS"."APUN_FECHA") as "HASTA"'),
            DB::raw('SUM(CASE WHEN COALESCE("APUNTAMIENTOS"."APUN_VALORVENTA", 0) = 0 THEN 1 ELSE 0 END) as "SINVALOR"'),
        ])->first();

        $porTipo = static::agrupar($lineas, 'TIPO', $total);
        $porZona = static::agrupar($lineas, 'ZONA', $total);
        $porServicio = static::agrupar($lineas, 'SERVICIO', $total)->take(8);

        // Validaciones que el cliente y quien prefactura deben ver.
        $avisos = [];
        $registrado = (float) $prefact->PRFA_SUMVALORVENTA;
        if ($lineas->isEmpty()) {
            $avisos[] = ['peligro', 'Esta prefactura no tiene apuntamientos ni servicios asociados. Revise el lote, el cliente y el contrato antes de enviarla.'];
        } elseif (abs($registrado - $total) >= 1) {
            $avisos[] = ['alerta', 'El valor guardado en la prefactura ($'.numero($registrado, 0).') no coincide con el detalle ($'.numero($total, 0).'). Puede haber apuntamientos modificados después de prefacturar.'];
        }
        if ((int) ($ind->SINVALOR ?? 0) > 0) {
            $avisos[] = ['alerta', numero($ind->SINVALOR, 0).' apuntamiento(s) tienen valor de venta en $0. Revise la tarifa del servicio.'];
        }
        if ($prefact->PRFA_COUNTAPUNTAMIENTOS && (int) $prefact->PRFA_COUNTAPUNTAMIENTOS !== (int) ($ind->REGISTROS ?? 0) && $lineas->isNotEmpty()) {
            $avisos[] = ['info', 'Al prefacturar se contaron '.numero($prefact->PRFA_COUNTAPUNTAMIENTOS, 0).' apuntamientos y hoy hay '.numero($ind->REGISTROS, 0).'.'];
        }

        return [
            'lineas' => $lineas,
            'grupos' => $lineas->groupBy('TIPO'),
            'total' => $total,
            'registrado' => $registrado,
            'indicadores' => $ind,
            'porTipo' => $porTipo,
            'porZona' => $porZona,
            'porServicio' => $porServicio,
            'avisos' => $avisos,
        ];
    }

    /** Tipo con el que salen en la carta los servicios de la bodega (Indega). */
    public const TIPO_SERVICIOS = 'SERVICIOS DE BODEGA';

    /**
     * Servicios de otros módulos ligados a la prefactura, con la misma forma que las líneas de apuntamientos:
     * TIPO, ZONA (el sitio: la bodega), SERVICIO, UNIDAD, UNITARIO, CANTIDAD, VALOR, REGISTROS (días), DESDE, HASTA.
     */
    public static function lineasServicios(Prefactura $prefact): Collection
    {
        return ServiciosPrefacturaServicio::deLaPrefactura($prefact)
            ->groupBy(fn ($l) => implode('|', [$l->PRLI_REFERENCIATEXTO ?: $l->PRLI_REFERENCIA, $l->PRLI_DESCRIPCION, $l->PRLI_UNIDAD, $l->PRLI_TARIFA]))
            ->map(function ($g) {
                $p = $g->first();
                $cant = round((float) $g->sum('PRLI_CANTIDAD'), 2);
                $valor = round((float) $g->sum('PRLI_VALOR'), 2);

                return (object) [
                    'TIPO' => static::TIPO_SERVICIOS, 'ZONA' => $p->PRLI_REFERENCIATEXTO ?: $p->PRLI_REFERENCIA, 'SERVICIO' => $p->PRLI_DESCRIPCION,
                    'UNIDAD' => $p->PRLI_UNIDAD ?: '—', 'UNITARIO' => (float) $p->PRLI_TARIFA, 'CANTIDAD' => $cant, 'VALOR' => $valor,
                    'REGISTROS' => $g->count(), 'ORDENES' => 0, 'DESDE' => $g->min('PRLI_FECHA')?->format('Y-m-d'), 'HASTA' => $g->max('PRLI_FECHA')?->format('Y-m-d'),
                    'DIFERENCIA' => round($valor - $cant * (float) $p->PRLI_TARIFA, 0),
                ];
            })
            ->sortBy('SERVICIO')->values();
    }

    /** Suma por un campo con su participación en el total, de mayor a menor. */
    protected static function agrupar(Collection $lineas, string $campo, float $total): Collection
    {
        return $lineas->groupBy($campo)->map(fn ($g, $k) => (object) [
            'nombre' => $k,
            'valor' => (float) $g->sum('VALOR'),
            'registros' => (int) $g->sum('REGISTROS'),
            'pct' => $total > 0 ? round($g->sum('VALOR') / $total * 100, 1) : 0,
        ])->sortByDesc('valor')->values();
    }
}

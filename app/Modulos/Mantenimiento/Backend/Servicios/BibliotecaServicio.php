<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Mantenimiento\Backend\Modelos\Plan;
use App\Modulos\Mantenimiento\Backend\Modelos\Programacion;
use App\Modulos\Mantenimiento\Backend\Modelos\Tipo;
use App\Modulos\Mantenimiento\Backend\Servicios\Apoyo\BibliotecaDatos;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Biblioteca de planes: tipos de equipo con sus rutinas típicas de fabricante.
 *  - sembrar(): crea lo que falte por clave estable (MTTI_CLAVE / MTPL_CLAVE); nunca
 *    pisa lo que el usuario editó ni revive lo que borró. Con $actualizar refresca solo
 *    lo que nadie ha tocado (MODIFICADOPOR vacío).
 *  - aplicar(): copia las plantillas del tipo como rutinas del equipo, con la fecha y
 *    lectura del último mantenimiento («no sé» = desde hoy y la lectura actual).
 */
class BibliotecaServicio
{
    /** @return array{tipos_nuevos:int, planes_nuevos:int, actualizados:int} */
    public static function sembrar(bool $actualizar = false): array
    {
        $r = ['tipos_nuevos' => 0, 'planes_nuevos' => 0, 'actualizados' => 0];
        $ahora = now();
        $orden = 0;
        DB::transaction(function () use (&$r, $actualizar, $ahora, &$orden) {
            foreach (BibliotecaDatos::tipos() as $clave => $t) {
                $orden += 10;
                $datos = [
                    'MTTI_NOMBRE' => $t['nombre'], 'MTTI_DESCRIPCION' => $t['descripcion'] ?? null, 'ACGR_ID' => static::grupo($t['grupo'] ?? null),
                    'MTTI_MEDIDOR' => $t['medidor'], 'MTTI_ICONO' => $t['icono'], 'MTTI_CAMPOS' => json_encode(BibliotecaDatos::campos($t['campos'] ?? ''), JSON_UNESCAPED_UNICODE),
                    'MTTI_PREFIJO' => $t['prefijo'], 'MTTI_VIDAUTIL' => $t['vida'] ?? null, 'MTTI_VIDAUTILHORAS' => $t['vida_medidor'] ?? null, 'MTTI_ORDEN' => $orden,
                ];
                $tipo = DB::table('MTTO_TIPOS')->where('MTTI_CLAVE', $clave)->first();
                if (! $tipo) {
                    $id = DB::table('MTTO_TIPOS')->insertGetId($datos + ['MTTI_CLAVE' => $clave, 'MTTI_ACTIVO' => true, 'MTTI_CREADOPOR' => 'SISTEMA', 'MTTI_FECHACREADO' => $ahora], 'MTTI_ID');
                    $r['tipos_nuevos']++;
                } else {
                    $id = $tipo->MTTI_ID;
                    if ($tipo->MTTI_FECHAELIMINADO) {
                        continue; // el usuario lo borró: no se revive
                    }
                    if ($actualizar && ! $tipo->MTTI_MODIFICADOPOR) {
                        DB::table('MTTO_TIPOS')->where('MTTI_ID', $id)->update($datos);
                        $r['actualizados']++;
                    }
                }
                $po = 0;
                foreach ($t['planes'] as $p) {
                    $po += 10;
                    $pd = static::datosPlan($p) + ['MTPL_ORDEN' => $po];
                    $plan = DB::table('MTTO_PLANES')->whereNull('ACFI_ID')->where('MTPL_CLAVE', $p['clave'])->first();
                    if (! $plan) {
                        DB::table('MTTO_PLANES')->insert($pd + ['MTTI_ID' => $id, 'MTPL_CLAVE' => $p['clave'], 'MTPL_CREADOPOR' => 'SISTEMA', 'MTPL_FECHACREADO' => $ahora]);
                        $r['planes_nuevos']++;
                    } elseif ($actualizar && ! $plan->MTPL_MODIFICADOPOR && ! $plan->MTPL_FECHAELIMINADO) {
                        DB::table('MTTO_PLANES')->where('MTPL_ID', $plan->MTPL_ID)->update($pd);
                        $r['actualizados']++;
                    }
                }
            }
        });

        return $r;
    }

    /**
     * Copia las plantillas del tipo como rutinas del equipo (idempotente: no duplica
     * una plantilla ya copiada). $ultimos[plantillaId|clave] = ['fecha' => …, 'lectura' => …].
     *
     * @return Collection<Plan> rutinas del equipo creadas en esta llamada
     */
    public static function aplicar(ActivoFicha $f, ?int $mttiId = null, array $ultimos = []): Collection
    {
        $mttiId ??= $f->MTTI_ID;
        $creadas = collect();
        if (! $mttiId) {
            return $creadas;
        }
        if (! $f->MTTI_ID) {
            DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $f->ACFI_ID)->update(['MTTI_ID' => $mttiId]);
            $f->MTTI_ID = $mttiId;
        }
        $ya = Plan::query()->withTrashed()->where('ACFI_ID', $f->ACFI_ID)->whereNotNull('MTPL_ORIGENID')->pluck('MTPL_ORIGENID')->all();
        $plantillas = Plan::query()->plantillas()->where('MTTI_ID', $mttiId)->orderBy('MTPL_ORDEN')->orderBy('MTPL_ID')->get();
        $lecturaActual = $f->ACFI_LECTURAACTUAL !== null ? (float) $f->ACFI_LECTURAACTUAL : null;
        $fechaDefecto = static::fechaBase($f);

        DB::transaction(function () use ($f, $plantillas, $ya, $ultimos, $lecturaActual, $fechaDefecto, $creadas) {
            foreach ($plantillas as $pl) {
                if (in_array($pl->MTPL_ID, $ya, true)) {
                    continue;
                }
                $plan = $pl->replicate(['MTPL_ID', 'MTPL_CREADOPOR', 'MTPL_FECHACREADO', 'MTPL_MODIFICADOPOR', 'MTPL_FECHAMODIFICADO', 'MTPL_ELIMINADOPOR', 'MTPL_FECHAELIMINADO']);
                $plan->ACFI_ID = $f->ACFI_ID;
                $plan->MTPL_ORIGENID = $pl->MTPL_ID;
                $plan->MTPL_CLAVE = $pl->MTPL_CLAVE;
                $plan->save();

                $u = $ultimos[$pl->MTPL_ID] ?? $ultimos[(string) $pl->MTPL_ID] ?? ($pl->MTPL_CLAVE ? ($ultimos[$pl->MTPL_CLAVE] ?? null) : null) ?? [];
                $fecha = ! empty($u['fecha']) ? (LecturasServicio::fecha($u['fecha']) ?? $fechaDefecto) : $fechaDefecto;
                $lectura = isset($u['lectura']) && $u['lectura'] !== '' ? LecturasServicio::numero($u['lectura']) : null;
                Programacion::query()->updateOrCreate(['ACFI_ID' => $f->ACFI_ID, 'MTPL_ID' => $plan->MTPL_ID], [
                    'MTPR_ULTIMAFECHA' => $fecha->toDateString(),
                    'MTPR_ULTIMALECTURA' => $lectura ?? $lecturaActual,
                    'MTPR_ESTADO' => 'SIN DATOS',
                ]);
                $creadas->push($plan);
            }
        });

        return $creadas;
    }

    /** Agrega a todos los equipos del tipo las plantillas que les falten. */
    public static function aplicarATipo(int $mttiId): int
    {
        $n = 0;
        ActivoFicha::query()->where('MTTI_ID', $mttiId)->where('ACFI_ESTADO', '<>', 'BAJA')->get()
            ->each(function ($f) use ($mttiId, &$n) {
                $n += static::aplicar($f, $mttiId)->count();
                ProgramadorServicio::recalcular($f->ACFI_ID);
            });

        return $n;
    }

    /**
     * Lleva los cambios de una plantilla a las rutinas de los equipos que salieron de ella.
     * Con $soloNoEditadas solo toca las rutinas que nadie ha personalizado.
     */
    public static function propagarPlantilla(Plan $plantilla, bool $soloNoEditadas = true): int
    {
        $campos = ['MTPL_NOMBRE', 'MTPL_DESCRIPCION', 'MTPL_TIPO', 'MTPL_CADAHORAS', 'MTPL_CADAKM', 'MTPL_CADADIAS', 'MTPL_AVISOHORAS',
            'MTPL_AVISOKM', 'MTPL_AVISODIAS', 'MTPL_TAREAS', 'MTPL_REPUESTOS', 'MTPL_DURACIONHORAS', 'MTPL_COSTOESTIMADO', 'MTPL_PRIORIDAD'];
        $valores = [];
        foreach ($campos as $c) {
            $v = $plantilla->getAttributes()[$c] ?? null;
            $valores[$c] = $v;
        }
        $q = DB::table('MTTO_PLANES')->where('MTPL_ORIGENID', $plantilla->MTPL_ID)->whereNotNull('ACFI_ID')->whereNull('MTPL_FECHAELIMINADO')
            ->when($soloNoEditadas, fn ($q) => $q->whereNull('MTPL_MODIFICADOPOR'));
        $equipos = (clone $q)->pluck('ACFI_ID')->unique();
        $n = $q->update($valores);
        foreach ($equipos as $id) {
            ProgramadorServicio::recalcular((int) $id);
        }

        return $n;
    }

    /** Fecha base cuando no se sabe el último mantenimiento: la compra si es reciente (≤ 1 año), si no hoy. */
    protected static function fechaBase(ActivoFicha $f): Carbon
    {
        $compra = $f->ACFI_FECHACOMPRA ? Carbon::parse($f->ACFI_FECHACOMPRA) : null;

        return $compra && $compra->isPast() && $compra->gte(now()->subYear()) ? $compra->startOfDay() : now()->startOfDay();
    }

    protected static function datosPlan(array $p): array
    {
        $aviso = fn ($cada, $pct) => $cada ? round($cada * $pct / 100, 2) : null;
        $pct = (float) config('mantenimiento.aviso_porcentaje', 10);
        $dias = $p['dias'] ?? null;

        return [
            'MTPL_NOMBRE' => $p['nombre'],
            'MTPL_DESCRIPCION' => $p['descripcion'] ?? null,
            'MTPL_TIPO' => $p['tipo'] ?? 'PREVENTIVO',
            'MTPL_CADAHORAS' => $p['horas'] ?? null,
            'MTPL_CADAKM' => $p['km'] ?? null,
            'MTPL_CADADIAS' => $dias,
            'MTPL_AVISOHORAS' => $p['aviso_horas'] ?? $aviso($p['horas'] ?? null, $pct),
            'MTPL_AVISOKM' => $p['aviso_km'] ?? $aviso($p['km'] ?? null, $pct),
            'MTPL_AVISODIAS' => $p['aviso_dias'] ?? ($dias ? (int) max(1, min(30, round($dias * $pct / 100))) : null),
            'MTPL_TAREAS' => json_encode(array_values($p['tareas'] ?? []), JSON_UNESCAPED_UNICODE),
            'MTPL_REPUESTOS' => json_encode(array_map(fn ($x) => ['descripcion' => $x[0], 'cantidad' => $x[1], 'unidad' => $x[2]], $p['repuestos'] ?? []), JSON_UNESCAPED_UNICODE),
            'MTPL_DURACIONHORAS' => $p['duracion'] ?? null,
            'MTPL_PRIORIDAD' => $p['prioridad'] ?? 'MEDIA',
            'MTPL_ACTIVO' => $p['activo'] ?? true,
        ];
    }

    /** Grupo de activos por descripción (la biblioteca ya no trae tipos de TI: esos equipos son de Infraestructura). */
    protected static function grupo(?string $nombre): ?int
    {
        if (! $nombre) {
            return null;
        }

        return DB::table('ACTIVOS_GRUPOS')->whereRaw('UPPER("ACGR_DESCRIPCION") = ?', [$nombre])->value('ACGR_ID');
    }
}

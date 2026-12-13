<?php

namespace App\Modulos\Indega\Backend\Servicios\Inventario;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Personal;
use App\Modulos\Indega\Backend\Servicios\Apoyo\TiempoReal;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dueño de las tareas del piso: conteos (contador), reabastecimientos y reubicaciones (patinador, montacarguista).
 *
 *  - Libre (PERS_ID null): la ve cualquiera de ese cargo y la puede «Tomar»; al hacerla queda suya.
 *  - Asignada: solo la ve y la hace esa persona (y el supervisor, que ve todas y puede asignar, pasar o soltar).
 *  - Al cumplirla se guarda la persona (no solo el nombre) para los indicadores de cada quien.
 */
class AsignacionTareasServicio
{
    /** tipo => [tabla, prefijo, llave, función de piso (Personal::FUNCIONES), estados abiertos, columna de quién la cumplió] */
    const TIPOS = [
        'conteo' => ['IDG_CONTEOS', 'COCI', 'COCI_ID', 'conteo', ReglasConteo::POR_CONTAR, 'COCI_PERSCONTO'],
        'reabasto' => ['IDG_REABASTO_TAREAS', 'RETA', 'RETA_ID', 'mover', ['pendiente'], 'RETA_PERSHECHA'],
        'tarea' => ['IDG_TAREAS_PISO', 'TAPI', 'TAPI_ID', 'mover', ['pendiente'], 'TAPI_PERSHECHA'],
    ];

    /** La migración 2026_12_13_000002 ya corrió (sin ella todo sigue como bolsa común). */
    public static function activo(): bool
    {
        static $activo;

        return $activo ??= Schema::hasColumn('IDG_CONTEOS', 'PERS_ID');
    }

    protected function tipo(string $tipo): array
    {
        return self::TIPOS[$tipo] ?? throw new \DomainException('Tipo de tarea desconocido.');
    }

    protected function abiertas(Bodega $b, string $tipo, array $ids)
    {
        [$tabla, $p, $llave, , $estados] = $this->tipo($tipo);

        return DB::table($tabla)->where('BODE_ID', $b->BODE_ID)->whereIn($llave, array_map('intval', $ids))->whereIn($p.'_ESTADO', $estados);
    }

    /** El supervisor se la pone a alguien de ese cargo, o la deja libre ($persona null). */
    public function asignar(Bodega $b, string $tipo, array $ids, ?Personal $persona): int
    {
        [, $p, , $funcion] = $this->tipo($tipo);
        if ($persona) {
            if ((int) $persona->BODE_ID !== (int) $b->BODE_ID || ! $persona->PERS_ACTIVO) {
                throw new \DomainException('Esa persona no está activa en esta bodega.');
            }
            if ($persona->rol() === 'supervisor' || ! $persona->hace($funcion)) {
                throw new \DomainException("{$persona->nombre} es ".mb_strtolower(Personal::CARGOS[$persona->rol()] ?? $persona->rol()).'; esta tarea la hace un '.self::quienes($funcion).'.');
            }
        }
        $n = $this->abiertas($b, $tipo, $ids)->update(['PERS_ID' => $persona?->PERS_ID, $p.'_ASIGNADAAT' => $persona ? now() : null]);
        if ($n === 0) {
            throw new \DomainException('Esa tarea ya no está pendiente: alguien la cumplió o se canceló.');
        }
        TiempoReal::avisar($b->BODE_ID, 'inventario');

        return $n;
    }

    /** La persona toma tareas libres (o las que ya son suyas). Las de otra persona no se tocan. */
    public function tomar(Personal $yo, string $tipo, array $ids): int
    {
        [, $p, , $funcion] = $this->tipo($tipo);
        if (! $yo->hace($funcion)) {
            throw new \DomainException('Esto no es de tu cargo: pídeselo al supervisor.');
        }
        $b = $yo->bodega;
        $n = $this->abiertas($b, $tipo, $ids)->where(fn ($q) => $q->whereNull('PERS_ID')->orWhere('PERS_ID', $yo->PERS_ID))
            ->update(['PERS_ID' => $yo->PERS_ID, $p.'_ASIGNADAAT' => now()]);
        if ($n === 0) {
            $otro = $this->abiertas($b, $tipo, $ids)->whereNotNull('PERS_ID')->value('PERS_ID');
            throw new \DomainException($otro ? 'Ya la tomó '.self::nombre((int) $otro).'.' : 'Esa tarea ya no está pendiente.');
        }
        TiempoReal::avisar($b->BODE_ID, 'inventario');

        return $n;
    }

    /** Devuelve a la bolsa común lo que es suyo (el supervisor puede soltar cualquiera). */
    public function soltar(Personal $yo, string $tipo, array $ids): int
    {
        [, $p] = $this->tipo($tipo);
        $q = $this->abiertas($yo->bodega, $tipo, $ids);
        if ($yo->rol() !== 'supervisor') {
            $q->where('PERS_ID', $yo->PERS_ID);
        }
        $n = $q->update(['PERS_ID' => null, $p.'_ASIGNADAAT' => null]);
        if ($n > 0) {
            TiempoReal::avisar($yo->BODE_ID, 'inventario');
        }

        return $n;
    }

    /** Antes de hacerla o cancelarla: si es de otra persona, solo esa persona o el supervisor. */
    public function verificar(Model $m, Personal $yo): void
    {
        $de = self::activo() ? $m->getAttribute('PERS_ID') : null;
        if ($de && (int) $de !== (int) $yo->PERS_ID && $yo->rol() !== 'supervisor') {
            throw new \DomainException('Esta tarea es de '.self::nombre((int) $de).'. Si la vas a hacer tú, pídele al supervisor que te la pase.');
        }
    }

    /**
     * Antes de cumplirla: verifica que sea suya, la toma si estaba libre y anota quién la está cumpliendo.
     * Si el registro falla después, queda tomada por esa persona (lo intentó) y sigue pendiente.
     */
    public function reclamar(string $tipo, Model $m, Personal $yo): void
    {
        if (! self::activo()) {
            return;
        }
        $this->verificar($m, $yo);
        [$tabla, $p, $llave, , , $hizo] = $this->tipo($tipo);
        $cambios = [$hizo => $yo->PERS_ID];
        if (! $m->getAttribute('PERS_ID')) {
            $cambios += ['PERS_ID' => $yo->PERS_ID, $p.'_ASIGNADAAT' => now()];
        }
        DB::table($tabla)->where($llave, $m->getKey())->update($cambios);
    }

    /**
     * Agrega a cada tarea {asignadoA:{id,nombre}|null, mia:bool}. A quien la cumple (no al supervisor) le quita las
     * de otras personas y le pone primero las suyas. $vistas: listas con 'id' (las vistas de cada servicio).
     */
    public function anotar(string $tipo, array $vistas, Personal $yo): array
    {
        if (! self::activo() || ! $vistas) {
            return $vistas;
        }
        [$tabla, , $llave, $funcion] = $this->tipo($tipo);
        $de = DB::table($tabla)->whereIn($llave, array_column($vistas, 'id'))->whereNotNull('PERS_ID')->pluck('PERS_ID', $llave)->map(fn ($x) => (int) $x)->all();
        $nombres = $de ? Personal::with('tercero')->whereIn('PERS_ID', array_unique($de))->get()->mapWithKeys(fn ($x) => [$x->PERS_ID => $x->nombre])->all() : [];
        $sup = $yo->rol() === 'supervisor';
        $out = [];
        foreach ($vistas as $v) {
            $pid = $de[$v['id']] ?? null;
            $mia = $pid === (int) $yo->PERS_ID;
            if ($pid && ! $mia && ! $sup && $yo->hace($funcion)) {
                continue;
            }
            $out[] = $v + ['asignadoA' => $pid ? ['id' => $pid, 'nombre' => $nombres[$pid] ?? '—'] : null, 'mia' => $mia];
        }
        if (! $sup) {
            usort($out, fn ($a, $c) => (int) $c['mia'] <=> (int) $a['mia']);
        }

        return $out;
    }

    /** Desde cuándo se miden los indicadores: inicio de la jornada activa; si no hay, las últimas 12 horas. */
    public static function desde(Bodega $b): Carbon
    {
        $ini = $b->BODE_JORNADAACTIVA && $b->BODE_JORNADAINICIO ? Carbon::parse($b->BODE_JORNADAINICIO) : null;

        return $ini && $ini->gt(now()->subHours(16)) ? $ini : now()->subHours(12);
    }

    /**
     * Indicadores del turno por persona: tareas de mover cumplidas y unidades, líneas contadas y cuántas
     * cuadraron a la primera, y lo que tiene asignado sin hacer.
     *
     * @return array<int, array{mover:int, unidades:int, conteos:int, cuadrados:int, pendientes:int}>
     */
    public function resumen(Bodega $b, ?Carbon $desde = null): array
    {
        if (! self::activo()) {
            return [];
        }
        $desde ??= self::desde($b);
        $out = [];
        $suma = function (int $pid, string $k, int $n) use (&$out) {
            $out[$pid] ??= ['mover' => 0, 'unidades' => 0, 'conteos' => 0, 'cuadrados' => 0, 'pendientes' => 0];
            $out[$pid][$k] += $n;
        };
        foreach (['IDG_REABASTO_TAREAS' => ['RETA', 'RETA_CERRADAAT'], 'IDG_TAREAS_PISO' => ['TAPI', 'TAPI_CERRADOAT']] as $tabla => [$p, $cerrada]) {
            DB::table($tabla)->where('BODE_ID', $b->BODE_ID)->where($p.'_ESTADO', 'hecha')->where($cerrada, '>=', $desde)->whereNotNull($p.'_PERSHECHA')
                ->groupBy($p.'_PERSHECHA')->selectRaw("\"{$p}_PERSHECHA\" as p, count(*) as n, coalesce(sum(\"{$p}_HECHA\"), 0) as u")->get()
                ->each(function ($r) use ($suma) {
                    $suma((int) $r->p, 'mover', (int) $r->n);
                    $suma((int) $r->p, 'unidades', (int) $r->u);
                });
        }
        DB::table('IDG_CONTEOS')->where('BODE_ID', $b->BODE_ID)->whereNotNull('COCI_PERSCONTO')
            ->whereRaw('coalesce("COCI_RECONTADOAT", "COCI_CONTADOAT") >= ?', [$desde])
            ->groupBy('COCI_PERSCONTO')
            ->selectRaw('"COCI_PERSCONTO" as p, count(*) as n, sum(case when "COCI_ESTADO" = \'cuadrado\' and "COCI_CONTEO2" is null then 1 else 0 end) as c')->get()
            ->each(function ($r) use ($suma) {
                $suma((int) $r->p, 'conteos', (int) $r->n);
                $suma((int) $r->p, 'cuadrados', (int) $r->c);
            });
        foreach (self::TIPOS as [$tabla, $p, , , $estados]) {
            DB::table($tabla)->where('BODE_ID', $b->BODE_ID)->whereNotNull('PERS_ID')->whereIn($p.'_ESTADO', $estados)
                ->groupBy('PERS_ID')->selectRaw('"PERS_ID" as p, count(*) as n')->get()
                ->each(fn ($r) => $suma((int) $r->p, 'pendientes', (int) $r->n));
        }

        return $out;
    }

    /** Quiénes pueden cumplir una función, en palabras («patinador o montacarguista»). */
    public static function quienes(string $funcion): string
    {
        $cargos = array_map(fn ($r) => mb_strtolower(Personal::CARGOS[$r] ?? $r), Personal::FUNCIONES[$funcion] ?? []);

        return $cargos ? implode(' o ', $cargos) : 'otro cargo';
    }

    protected static function nombre(int $pid): string
    {
        return Personal::with('tercero')->find($pid)?->nombre ?? 'otra persona';
    }
}

<?php

namespace App\Modulos\Indega\Backend\Servicios\Operacion;

use App\Modulos\Indega\Backend\Modelos\Marbete;
use App\Nucleo\Backend\Contratos\PlanCargueT2;
use App\Nucleo\Backend\Servicios\CargueT2\OrdenT2Servicio as T2;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Orden de la cola de marbetes según el Cargue T2 del día (tablero de Transporte, vía el Núcleo)
 * y la prioridad manual del camión (CRÍTICO / URGENTE). Ver Indega Documentos/CARGUE-T2.md §3.
 */
class ColaT2Servicio
{
    protected static array $ctx = [];

    protected static array $prioridades = [];

    /** Contexto del orden T2 (null si Transporte no está o no hay tablero). Se calcula una vez por petición. */
    public static function contexto(bool $crearDia = false): ?array
    {
        $k = $crearDia ? 'c' : 'l';
        if (! array_key_exists($k, static::$ctx)) {
            static::$ctx[$k] = app()->bound(PlanCargueT2::class) ? app(PlanCargueT2::class)->contexto(null, $crearDia) : null;
        }

        return static::$ctx[$k];
    }

    public static function olvidar(): void
    {
        static::$ctx = [];
        static::$prioridades = [];
    }

    /** Prioridades activas de la bodega: [clave => ['nivel','at','etiqueta','razon','nombre']]. */
    public static function prioridades(int $bodegaId): array
    {
        return static::$prioridades[$bodegaId] ??= DB::table('IDG_PRIORIDADES')->where('BODE_ID', $bodegaId)->get()
            ->mapWithKeys(fn ($p) => [$p->PRIO_CLAVE => ['nivel' => $p->PRIO_NIVEL, 'at' => (int) Carbon::parse($p->PRIO_AT)->getTimestampMs(),
                'etiqueta' => $p->PRIO_ETIQUETA, 'razon' => $p->PRIO_RAZON, 'nombre' => $p->PRIO_NOMBRE]])->all();
    }

    public static function claveCamion(Marbete $m): ?string
    {
        return T2::claveCamion($m->MARB_CAMION, $m->MARB_RUTA);
    }

    /** Datos del orden para el celular y el panel: rango T2 (grupo, pos, chip) y prioridad del camión. */
    public static function info(Marbete $m): array
    {
        $ctx = static::contexto();
        $out = ['t2' => null, 'prioridadCamion' => null];
        if (T2::activo($ctx)) {
            $r = T2::rango($m->MARB_RUTA, $m->MARB_RUTANOMBRE, $ctx['plan'], $ctx['opciones']['despachadas'] ?? 'final');
            $out['t2'] = [
                'grupo' => $r['grupo'], 'pos' => $r['pos'],
                'chip' => T2::chip($m->MARB_RUTA, $m->MARB_RUTANOMBRE, $ctx['plan']),
                'excluido' => T2::excluido(['ruta' => $m->MARB_RUTA, 'rutaNombre' => $m->MARB_RUTANOMBRE], $ctx),
            ];
        }
        $clave = static::claveCamion($m);
        $p = $clave ? (static::prioridades((int) $m->BODE_ID)[$clave] ?? null) : null;
        if ($p) {
            $n = T2::NIVELES[$p['nivel']] ?? null;
            $out['prioridadCamion'] = ['clave' => $clave, 'nivel' => $p['nivel'], 'orden' => $n['orden'] ?? 9, 'at' => $p['at'],
                'label' => $n['label'] ?? $p['nivel'], 'color' => $n['color'] ?? null, 'razon' => $p['razon']];
        }

        return $out;
    }

    /** Marca (o cambia) la prioridad del camión de un marbete. */
    public static function marcar(Marbete $m, string $nivel, ?string $razon = null): void
    {
        $clave = static::claveCamion($m);
        abort_unless($clave && isset(T2::NIVELES[$nivel]), 422, 'Ese marbete no tiene camión ni ruta para priorizar.');
        $u = auth()->user();
        DB::table('IDG_PRIORIDADES')->updateOrInsert(['BODE_ID' => $m->BODE_ID, 'PRIO_CLAVE' => $clave], [
            'PRIO_ETIQUETA' => T2::etiquetaCamion($clave), 'PRIO_NIVEL' => $nivel, 'PRIO_RAZON' => $razon ? mb_substr($razon, 0, 200) : null,
            'USER_ID' => $u?->getKey(), 'PRIO_NOMBRE' => $u ? ($u->name ?: $u->username) : null, 'PRIO_AT' => now(),
        ]);
        BitacoraServicio::registrar($m->BODE_ID, 'prioridad_camion', T2::etiquetaCamion($clave).' marcado '.T2::NIVELES[$nivel]['label'].($razon ? ": {$razon}" : ''), ['camion' => $clave, 'nivel' => $nivel]);
        static::olvidar();
    }

    public static function quitar(Marbete $m): void
    {
        $clave = static::claveCamion($m);
        if ($clave && DB::table('IDG_PRIORIDADES')->where('BODE_ID', $m->BODE_ID)->where('PRIO_CLAVE', $clave)->delete()) {
            BitacoraServicio::registrar($m->BODE_ID, 'prioridad_camion', T2::etiquetaCamion($clave).' sin prioridad', ['camion' => $clave, 'nivel' => null]);
        }
        static::olvidar();
    }
}

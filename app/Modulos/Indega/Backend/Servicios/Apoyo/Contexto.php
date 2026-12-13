<?php

namespace App\Modulos\Indega\Backend\Servicios\Apoyo;

use App\Modulos\Indega\Backend\Modelos\Bodega;
use App\Modulos\Indega\Backend\Modelos\Personal;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * ¿Sobre qué bodega trabaja quien hace la petición?
 *  - Personal de piso: la suya (IDG_PERSONAL del usuario en sesión).
 *  - Panel: la elegida en la sesión (indega.bodega) o la primera de las que puede ver.
 *
 * Auditoría 2026-12 (M17): quien tiene «indega-bodegas» (owner y admin) ve todas; los demás solo las
 * asignadas en IDG_BODEGAS_USUARIOS (Configuración › Acceso a la bodega). Si aún no hay ninguna bodega,
 * quien ve todas crea «INDEGA · FEMSA» para poder empezar; los demás reciben 403.
 */
final class Contexto
{
    public static function personal(): ?Personal
    {
        $u = auth()->user();

        return $u ? Personal::with(['tercero', 'bodega', 'familia'])->where('USER_ID', $u->id)->where('PERS_ACTIVO', true)->first() : null;
    }

    public static function veTodas(?Authenticatable $u): bool
    {
        return $u !== null && $u->can('indega-bodegas');
    }

    /** Consulta de las bodegas que el usuario puede abrir en el panel. */
    public static function bodegasDe(?Authenticatable $u): Builder
    {
        $q = Bodega::query();
        if (! self::veTodas($u)) {
            $q->whereIn('BODE_ID', DB::table('IDG_BODEGAS_USUARIOS')->where('USER_ID', $u?->getAuthIdentifier() ?? 0)->select('BODE_ID'));
        }

        return $q;
    }

    public static function puedeVer(?Authenticatable $u, int $bodega): bool
    {
        return self::bodegasDe($u)->whereKey($bodega)->exists();
    }

    public static function bodega(): Bodega
    {
        $u = auth()->user();
        $id = session('indega.bodega');
        $b = ($id ? self::bodegasDe($u)->find($id) : null) ?? self::bodegasDe($u)->orderBy('BODE_ID')->first();
        if (! $b) {
            abort_unless(self::veTodas($u) && ! Bodega::exists(), 403, 'No tienes bodegas de INDEGA asignadas. Pídele acceso al administrador.');
            $b = Bodega::create(['BODE_NOMBRE' => 'INDEGA · FEMSA', 'BODE_CONFIG' => []]);
        }
        session(['indega.bodega' => $b->BODE_ID]);

        return $b;
    }

    /** Cambia la bodega de la sesión; una que el usuario no puede ver se ignora (sigue en la actual). */
    public static function elegir(int $id): void
    {
        if (self::puedeVer(auth()->user(), $id)) {
            session(['indega.bodega' => $id]);
        }
    }
}

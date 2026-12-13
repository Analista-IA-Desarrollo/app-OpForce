<?php

namespace App\Modulos\Cargues\Backend\Servicios;

use App\Modulos\Cargues\Backend\Modelos\CcCargue;
use App\Modulos\Cargues\Backend\Modelos\CcCargueProducto;
use App\Modulos\Cargues\Backend\Modelos\CcMuelle;
use App\Modulos\Cargues\Backend\Modelos\CcVehiculo;
use Illuminate\Database\Eloquent\Builder;

/**
 * Restringe, por Planta, lo que un usuario puede ver/editar dentro
 * de Control Cargues.
 *
 * Cómo se calcula la restricción:
 *   - Se revisan los roles del usuario autenticado.
 *   - Se toman SOLO los roles que SI tienen una Planta asignada
 *     (en Auth > Roles). Los roles "abiertos" (sin Planta, por
 *     ejemplo "Empleado" o "Administrador") nunca restringen, pero
 *     tampoco cancelan la restricción de otro rol que sí tenga
 *     Planta: un usuario real siempre tiene, ademas de su rol de
 *     planta, otros roles genericos como "Empleado" (sin Planta),
 *     y eso no debe anular la restriccion.
 *   - Si NINGUNO de los roles del usuario tiene Planta asignada, el
 *     usuario NO queda restringido: ve todas las plantas, igual que
 *     hoy (este es el caso de un Administrador real).
 *   - Si AL MENOS UNO de sus roles tiene Planta asignada, el
 *     usuario solo puede ver/editar esa(s) planta(s) (puede ser mas
 *     de una si tiene varios roles con planta, cada uno con la
 *     suya).
 *
 * Así, para restringir a un usuario basta con crear un Rol con su
 * Planta asignada (en Auth > Roles) y asignárselo, sin importar que
 * además tenga otros roles genéricos sin Planta (como "Empleado").
 */
class PlantaAccessServicio
{
    /**
     * Cache en memoria (por usuario) para no repetir la consulta de
     * roles en cada llamada dentro de la misma petición HTTP.
     *
     * @var array
     */
    protected static $cache = [];

    /**
     * Devuelve null si el usuario autenticado NO tiene ninguna
     * restricción (ve todas las plantas), o un array con los
     * PLNT_ID a los que está restringido.
     *
     * @return array|null
     */
    public static function plantaIdsPermitidos()
    {
        if (! auth()->check()) {
            return null;
        }

        $userId = auth()->id();

        if (array_key_exists($userId, static::$cache)) {
            return static::$cache[$userId];
        }

        // Se consulta la relación explícitamente (en vez de la
        // propiedad mágica $user->roles) para evitar disparar la
        // protección de lazy loading que el proyecto activa fuera
        // de producción.
        $roles = auth()->user()->roles()->get();

        if ($roles->isEmpty()) {
            return static::$cache[$userId] = null;
        }

        // Solo los roles que SI tienen Planta asignada participan
        // en la restricción. Un rol "abierto" (sin Planta, como
        // "Empleado") nunca restringe ni cancela la restricción de
        // otro rol: si el usuario tiene al menos un rol con Planta,
        // queda restringido a esa(s) planta(s); solo si NINGUNO de
        // sus roles tiene Planta queda sin restricción.
        $plantaIds = $roles->pluck('PLNT_ID')->filter()->unique()->values();

        if ($plantaIds->isEmpty()) {
            return static::$cache[$userId] = null;
        }

        return static::$cache[$userId] = $plantaIds->all();
    }

    /**
     * @return bool
     */
    public static function tieneRestriccion()
    {
        return static::plantaIdsPermitidos() !== null;
    }

    /**
     * Aplica (si corresponde) un whereIn('PLNT_ID', ...) sobre un
     * query cuyo modelo tiene la columna PLNT_ID directamente
     * (CC_VEHICULOS, CC_MUELLES, CC_TERCEROS_PLANTAS,
     * CC_ASISTENCIAS_JORNADAS_CARGUES, CC_PERFILES_TEMPERATURAS).
     *
     * @param  Builder  $query
     * @param  string  $columna
     * @return Builder
     */
    public static function aplicarEnQuery($query, $columna = 'PLNT_ID')
    {
        $ids = static::plantaIdsPermitidos();

        if ($ids !== null) {
            $query->whereIn($columna, $ids);
        }

        return $query;
    }

    /**
     * Para tablas que NO tienen PLNT_ID directo, pero sí tienen una
     * columna MUEL_ID (por ejemplo CC_CARGUES): restringe por la
     * planta del Muelle.
     *
     * @param  Builder  $query
     * @param  string  $columnaMuelle
     * @return Builder
     */
    public static function aplicarEnQueryPorMuelle($query, $columnaMuelle = 'MUEL_ID')
    {
        $ids = static::plantaIdsPermitidos();

        if ($ids === null) {
            return $query;
        }

        $muelleIds = CcMuelle::whereIn('PLNT_ID', $ids)->pluck('MUEL_ID')->all();

        return $query->whereIn($columnaMuelle, $muelleIds);
    }

    /**
     * Devuelve true si el PLNT_ID dado está permitido para el
     * usuario autenticado (o si no hay ninguna restricción).
     *
     * @param  int|null  $plantaId
     * @return bool
     */
    public static function puedeVerPlanta($plantaId)
    {
        $ids = static::plantaIdsPermitidos();

        return $ids === null || in_array($plantaId, $ids);
    }

    /**
     * Devuelve true si el MUEL_ID dado pertenece a una planta
     * permitida para el usuario autenticado (o si no hay ninguna
     * restricción).
     *
     * @param  int|null  $muelleId
     * @return bool
     */
    public static function puedeVerMuelle($muelleId)
    {
        $ids = static::plantaIdsPermitidos();

        if ($ids === null) {
            return true;
        }

        if (empty($muelleId)) {
            return false;
        }

        $plantaId = CcMuelle::where('MUEL_ID', $muelleId)->value('PLNT_ID');

        return in_array($plantaId, $ids);
    }

    /**
     * Para tablas que se relacionan con un Cargue a través de un
     * CARG_ID (por ejemplo CC_CARGUES_PRODUCTOS, CC_CARGUES_AUXILIARES):
     * restringe por la planta del Muelle de ese Cargue.
     *
     * @param  Builder  $query
     * @param  string  $columnaCargue
     * @return Builder
     */
    public static function aplicarEnQueryPorCargue($query, $columnaCargue = 'CARG_ID')
    {
        $ids = static::plantaIdsPermitidos();

        if ($ids === null) {
            return $query;
        }

        $muelleIds = CcMuelle::whereIn('PLNT_ID', $ids)->pluck('MUEL_ID')->all();
        $cargIds = CcCargue::whereIn('MUEL_ID', $muelleIds)->pluck('CARG_ID')->all();

        return $query->whereIn($columnaCargue, $cargIds);
    }

    /**
     * Igual que aplicarEnQueryPorCargue(), pero incluye tambien los
     * registros SIN Cargue asociado (columna en NULL), ya que no
     * tienen Planta que restringir. Se usa en listados donde el
     * registro puede existir sin Cargue, como las Pausas de Cargue
     * manuales (vehiculo que aun no ha llegado).
     *
     * @param  Builder  $query
     * @param  string  $columnaCargue
     * @return Builder
     */
    public static function aplicarEnQueryPorCargueOVacio($query, $columnaCargue = 'CARG_ID')
    {
        $ids = static::plantaIdsPermitidos();

        if ($ids === null) {
            return $query;
        }

        $muelleIds = CcMuelle::whereIn('PLNT_ID', $ids)->pluck('MUEL_ID')->all();
        $cargIds = CcCargue::whereIn('MUEL_ID', $muelleIds)->pluck('CARG_ID')->all();

        return $query->where(function ($q) use ($columnaCargue, $cargIds) {
            $q->whereIn($columnaCargue, $cargIds)
                ->orWhereNull($columnaCargue);
        });
    }

    /**
     * Para tablas que se relacionan con un Cargue a través de un
     * CPRO_ID (producto del cargue) — por ejemplo CC_LOTES: restringe
     * por la planta del Muelle del Cargue dueño de ese CPRO_ID.
     *
     * @param  Builder  $query
     * @param  string  $columnaCargueProducto
     * @return Builder
     */
    public static function aplicarEnQueryPorCargueProducto($query, $columnaCargueProducto = 'CPRO_ID')
    {
        $ids = static::plantaIdsPermitidos();

        if ($ids === null) {
            return $query;
        }

        $muelleIds = CcMuelle::whereIn('PLNT_ID', $ids)->pluck('MUEL_ID')->all();
        $cargIds = CcCargue::whereIn('MUEL_ID', $muelleIds)->pluck('CARG_ID')->all();
        $cproIds = CcCargueProducto::whereIn('CARG_ID', $cargIds)->pluck('CPRO_ID')->all();

        return $query->whereIn($columnaCargueProducto, $cproIds);
    }

    /**
     * Devuelve true si el CARG_ID dado pertenece a una planta
     * permitida (o si no hay ninguna restricción).
     *
     * @param  int|null  $cargId
     * @return bool
     */
    public static function puedeVerCargue($cargId)
    {
        if (empty($cargId)) {
            return static::plantaIdsPermitidos() === null;
        }

        $muelId = CcCargue::where('CARG_ID', $cargId)->value('MUEL_ID');

        return static::puedeVerMuelle($muelId);
    }

    /**
     * Devuelve true si el CPRO_ID (producto del cargue) dado
     * pertenece a una planta permitida (o si no hay restricción).
     *
     * @param  int|null  $cproId
     * @return bool
     */
    public static function puedeVerCargueProducto($cproId)
    {
        if (empty($cproId)) {
            return static::plantaIdsPermitidos() === null;
        }

        $cargId = CcCargueProducto::where('CPRO_ID', $cproId)->value('CARG_ID');

        return static::puedeVerCargue($cargId);
    }

    /**
     * Devuelve true si el VEHI_ID dado pertenece a una planta
     * permitida (o si no hay ninguna restricción).
     *
     * @param  int|null  $vehiculoId
     * @return bool
     */
    public static function puedeVerVehiculo($vehiculoId)
    {
        $ids = static::plantaIdsPermitidos();

        if ($ids === null) {
            return true;
        }

        if (empty($vehiculoId)) {
            return false;
        }

        $plantaId = CcVehiculo::where('VEHI_ID', $vehiculoId)->value('PLNT_ID');

        return in_array($plantaId, $ids);
    }

    /**
     * Para tablas que se relacionan con la Planta a través de un
     * VEHI_ID (por ejemplo CC_NOVEDADES cuando no tienen CARG_ID).
     *
     * @param  Builder  $query
     * @param  string  $columnaVehiculo
     * @return Builder
     */
    public static function aplicarEnQueryPorVehiculo($query, $columnaVehiculo = 'VEHI_ID')
    {
        $ids = static::plantaIdsPermitidos();

        if ($ids === null) {
            return $query;
        }

        $vehiculoIds = CcVehiculo::whereIn('PLNT_ID', $ids)->pluck('VEHI_ID')->all();

        return $query->whereIn($columnaVehiculo, $vehiculoIds);
    }
}

<?php

namespace App\Modulos\Tesoreria\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Reporte del constructor de Tesorería (FIN_REPORTES).
 *
 * FIRE_CONFIG guarda la configuración ya limpia por ConstructorConsulta::normalizar(). La visibilidad
 * decide quién lo ve además del dueño: «privado» (solo el dueño), «tesoreria» (quien crea reportes o carga
 * archivos), «todos» (quien tenga fin-ver) o «roles» (los roles de FIRE_ROLES). fin-admin ve y edita todos.
 */
class Reporte extends ModelWithSoftDeletes
{
    public const VISIBILIDADES = [
        'privado' => 'Solo yo',
        'tesoreria' => 'Equipo de Tesorería',
        'todos' => 'Todos los que ven Tesorería',
        'roles' => 'Roles que elija',
    ];

    protected $table = 'FIN_REPORTES';

    protected $primaryKey = 'FIRE_ID';

    protected $filterKey = 'FIRE_ID';

    protected $noUppercase = ['FIRE_NOMBRE', 'FIRE_DESCRIPCION', 'FIRE_CONFIG'];

    const CREATED_AT = 'FIRE_FECHACREADO';

    const UPDATED_AT = 'FIRE_FECHAMODIFICADO';

    const DELETED_AT = 'FIRE_FECHAELIMINADO';

    protected $guarded = ['FIRE_ID'];

    protected $casts = ['FIRE_CONFIG' => 'array', 'FIRE_ROLES' => 'array', 'FIRE_FIJADO' => 'boolean'];

    public function duenio()
    {
        return $this->belongsTo(User::class, 'USER_ID', 'id');
    }

    public function fuente()
    {
        return $this->belongsTo(Fuente::class, 'FIFU_ID', 'FIFU_ID');
    }

    /** Reportes que el usuario puede ver (los suyos y los compartidos con él). */
    public function scopeVisiblesPara(Builder $q, User $u): Builder
    {
        if ($u->can('fin-admin')) {
            return $q;
        }
        $roles = $u->getRoleNames()->all();

        return $q->where(function ($w) use ($u, $roles) {
            $w->where('USER_ID', $u->id);
            if ($u->can('fin-reportes') || $u->can('fin-cargar')) {
                $w->orWhere('FIRE_VISIBILIDAD', 'tesoreria');
            }
            if ($u->can('fin-ver') || $u->can('fin-reportes')) {
                $w->orWhere('FIRE_VISIBILIDAD', 'todos');
            }
            if ($roles) {
                $w->orWhere(function ($r) use ($roles) {
                    $r->where('FIRE_VISIBILIDAD', 'roles')->where(function ($o) use ($roles) {
                        foreach ($roles as $rol) {
                            $o->orWhere('FIRE_ROLES', 'like', '%'.json_encode((string) $rol).'%');
                        }
                    });
                });
            }
        });
    }

    public function puedeVer(?User $u): bool
    {
        if (! $u) {
            return false;
        }
        if ($u->can('fin-admin') || $this->USER_ID === $u->id) {
            return true;
        }

        return match ($this->FIRE_VISIBILIDAD) {
            'tesoreria' => $u->can('fin-reportes') || $u->can('fin-cargar'),
            'todos' => $u->can('fin-ver') || $u->can('fin-reportes'),
            'roles' => $u->hasAnyRole($this->FIRE_ROLES ?: ['__ninguno__']),
            default => false,
        };
    }

    public function puedeEditar(?User $u): bool
    {
        return $u && ($u->can('fin-admin') || ($this->USER_ID === $u->id && $u->can('fin-reportes')));
    }

    public function getVisibilidadTextoAttribute(): string
    {
        return self::VISIBILIDADES[$this->FIRE_VISIBILIDAD] ?? $this->FIRE_VISIBILIDAD;
    }
}

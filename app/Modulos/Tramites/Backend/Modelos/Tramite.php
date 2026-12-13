<?php

namespace App\Modulos\Tramites\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\Role;

class Tramite extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TRAMITES';

    protected $primaryKey = 'TRAM_ID';

    protected $filterKey = 'TRAM_NOMBRE';

    protected $noUppercase = ['TRAM_CORREOSNOTIFICACION'];

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TRAM_FECHACREADO';

    const UPDATED_AT = 'TRAM_FECHAMODIFICADO';

    const DELETED_AT = 'TRAM_FECHAELIMINADO';

    protected $fillable = [
        'TRAM_NOMBRE',
        'TRAM_DESCRIPCION',
        'TRAM_AREA',
        'TRAM_OBSERVACIONES',
        'TRAM_CORREOSNOTIFICACION',
    ];

    protected $appends = ['total_fases', 'last_orden_fases'];

    public static function rules($id = 0)
    {
        return [
            'TRAM_NOMBRE' => ['max:100', 'required', static::unique($id, 'TRAM_NOMBRE')],
            'TRAM_DESCRIPCION' => ['max:300', 'required'],
            'TRAM_AREA' => ['max:100', 'required'],
            'TRAM_OBSERVACIONES' => ['max:300'],
            'TRAM_CORREOSNOTIFICACION' => ['max:600', 'nullable'],
        ];
    }

    public function tramitesfases()
    {
        $foreingKey = 'TRAM_ID';

        return $this->hasMany(TramiteFase::class, $foreingKey)->orderBy('TRFA_ORDEN');
    }

    public function tramitesdatos()
    {
        $foreingKey = 'TRAM_ID';

        return $this->hasMany(TramiteDato::class, $foreingKey);
    }

    public function tramitesradicados()
    {
        $foreingKey = 'TRAM_ID';

        return $this->hasMany(TramiteRadicado::class, $foreingKey);
    }

    public function roles()
    {
        $foreingKey = 'TRAM_ID';
        $otherKey = 'ROLE_ID';

        return $this->belongsToMany(Role::class, 'TRAMITES_ROLES', $foreingKey, $otherKey);
    }

    public function getTotalFasesAttribute()
    {
        $countFases = $this->tramitesfases->count();

        return $countFases;
    }

    public function getLastOrdenFasesAttribute()
    {
        $countFases = $this->tramitesfases->max('TRFA_ORDEN');

        return $countFases;
    }

    public function scopeOnlyAuthorized($query)
    {
        $currentUser = \Auth::guard('web')->user();
        if (! $currentUser->hasRole('admin')) {
            $query->whereHas('roles', function ($q) use ($currentUser) {
                $q->whereIn('ROLE_ID', $currentUser->roles->pluck('id'));
            });
        }

        return $query;
    }
}

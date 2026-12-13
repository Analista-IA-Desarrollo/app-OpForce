<?php

namespace App\Modulos\Tramites\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\Role;

class TramiteFase extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TRAMITESFASES';

    protected $primaryKey = 'TRFA_ID';

    protected $filterKey = 'TRFA_NOMBRE';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TRFA_FECHACREADO';

    const UPDATED_AT = 'TRFA_FECHAMODIFICADO';

    const DELETED_AT = 'TRFA_FECHAELIMINADO';

    protected $fillable = [
        'TRFA_NOMBRE',
        'TRFA_DESCRIPCION',
        'TRFA_REQPREREQUISITO',
        'TRFA_REQAUTORIZACION',
        'TRFA_ORDEN',
        'TRFA_ANSDIAS',
        'TRAM_ID',
        'FAPR_ID',
        'ROLE_ID',
        'TRFA_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'TRFA_NOMBRE' => ['max:100', 'required'],
            'TRFA_DESCRIPCION' => ['max:300', 'required'],
            'TRFA_REQPREREQUISITO' => ['max:2', 'required'],
            'TRFA_REQAUTORIZACION' => ['max:2', 'required'],
            'TRFA_ORDEN' => ['numeric', 'required'],
            'TRFA_ANSDIAS' => ['numeric', 'required'],
            'ROLE_ID' => ['numeric', 'nullable'],
            'TRAM_ID' => ['required', static::uniqueWith($id, ['TRFA_ORDEN'])],
            'TRFA_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function scopeWithTramite($query)
    {
        return $query
            ->join('TRAMITES as t', 't.TRAM_ID', '=', 'TRAMITESFASES.TRAM_ID')
            ->select([
                'TRFA_ID',
                expression_concat(['TRAM_NOMBRE', 'TRFA_NOMBRE'], 'TRFA_NOMBRE', null, ' - '),
            ])
            ->orderBy('TRAM_NOMBRE')
            ->orderBy('TRFA_ORDEN');
    }

    public function tramite()
    {
        $foreingKey = 'TRAM_ID';

        return $this->belongsTo(Tramite::class, $foreingKey);
    }

    public function tramitesautorizadores()
    {
        $foreingKey = 'TRFA_ID';

        return $this->hasMany(TramiteAutorizador::class, $foreingKey);
    }

    public function tramitesdatos()
    {
        $foreingKey = 'TRDA_ID';

        return $this->hasMany(TramiteDato::class, $foreingKey);
    }

    public function role()
    {
        $foreingKey = 'ROLE_ID';

        return $this->belongsTo(Role::class, $foreingKey);
    }

    public function prerequisito()
    {
        $foreingKey = 'FAPR_ID';

        return $this->belongsTo(TramiteFase::class, $foreingKey);
    }
}

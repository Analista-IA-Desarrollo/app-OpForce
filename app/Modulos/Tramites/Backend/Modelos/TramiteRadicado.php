<?php

namespace App\Modulos\Tramites\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\Scopes\TramiteRadicadoAddSelectScope;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Illuminate\Database\Eloquent\Attributes\ScopedBy;
use Illuminate\Database\Eloquent\Factories\HasFactory;

#[ScopedBy([TramiteRadicadoAddSelectScope::class])]
class TramiteRadicado extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'TRAMITESRADICADOS';

    protected $primaryKey = 'TRRA_ID';

    protected $filterKey = 'TRRA_NOMBRE';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TRRA_FECHACREADO';

    const UPDATED_AT = 'TRRA_FECHAMODIFICADO';

    const DELETED_AT = 'TRRA_FECHAELIMINADO';

    protected $with = ['tramite', 'tramite.tramitesfases', 'tramitesdatos', 'historicofases'];

    protected $fillable = [
        'TRAM_ID',
        'TERC_ID',
        'TRRA_FINALIZADO',
        'TRRA_OBSERVACIONES',
    ];

    protected $appends = [
        'current_fase',
        'progress_fase',
        'current_fase_date_init',
        'current_fase_date_ans',
        'tramite_finalizado',
    ];

    public static function rules($id = 0)
    {
        return [
            'TRAM_ID' => ['numeric', 'required'],
            'TERC_ID' => ['numeric', 'required'],
            'TRRA_FINALIZADO' => ['boolean'],
            'TRRA_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function tramitesdatos()
    {
        $foreingKey = 'TRRA_ID';

        return $this->hasMany(TramiteDato::class, $foreingKey)
            ->join('TRAMITESFASES', 'TRAMITESFASES.TRFA_ID', '=', 'TRAMITESDATOS.TRFA_ID')
            ->orderBy('TRFA_ORDEN');
    }

    public function tramitesdatoseliminados()
    {
        $foreingKey = 'TRRA_ID';

        return $this->hasMany(TramiteDato::class, $foreingKey)->withTrashed()
            ->join('TRAMITESFASES', 'TRAMITESFASES.TRFA_ID', '=', 'TRAMITESDATOS.TRFA_ID')
            ->join('TRAMITESCAMPOS', 'TRAMITESCAMPOS.TRCA_ID', '=', 'TRAMITESDATOS.TRCA_ID')
            ->orderBy('TRDA_FECHACREADO', 'desc');
    }

    public function historicofases()
    {
        $foreingKey = 'TRRA_ID';

        return $this->hasMany(TramiteRadicadoHistoricoFase::class, $foreingKey)
            ->join('TRAMITESFASES', 'TRAMITESFASES.TRFA_ID', '=', 'TRAMITESRADICADOS_HISTORICOFASES.TRFA_ID')
            ->orderBy('TRFA_ORDEN', 'desc');
    }

    public function tramite()
    {
        $foreingKey = 'TRAM_ID';

        return $this->belongsTo(Tramite::class, $foreingKey);
    }

    public function tercero()
    {
        $foreingKey = 'TERC_ID';

        return $this->belongsTo(Tercero::class, $foreingKey);
    }

    public function getCurrentFaseAttribute()
    {
        $total_fases = $this->tramite->total_fases;
        $lastFaseSave = $this->historicofases->max('TRFA_ORDEN');

        return $lastFaseSave < $total_fases ? $lastFaseSave + 1 : 0;
    }

    public function getProgressFaseAttribute()
    {
        return $this->tramite_finalizado || $this->current_fase == 0
            ? 100
            : round(($this->current_fase - 1) / $this->tramite->total_fases * 100, 0);
    }

    public function getCurrentFaseDateInitAttribute()
    {
        return $this->current_fase == 1
            ? $this->TRRA_FECHACREADO
            : $this->historicofases->max('TRHF_FECHACREADO');
    }

    public function getCurrentFaseDateAnsAttribute()
    {
        $fase = $this->tramite->tramitesfases->where('TRFA_ORDEN', $this->current_fase)->first();

        return isset($fase)
                    ? $this->current_fase_date_init->clone()->addDays($fase->TRFA_ANSDIAS)->toDateTimeString()
                    : null;
    }

    /**
     * Determina sí el TramiteRadicado se encuentra FINALIZADO.
     *
     * @return bool
     *              true:  Todas las fases ya se encuentra diligenciadas y aprobadas.
     *              false: Aún se encuentran algunas TramiteFase pendientes por realizar en el trámite.
     */
    public function getTramiteFinalizadoAttribute()
    {
        return $this->TRRA_FINALIZADO ?? false;
    }

    public function scopeOnlyAuthorized($query)
    {
        $currentUser = \Auth::guard('web')->user();
        if (! $currentUser->hasRole('admin')) {
            $query->with(['tramite', 'tramite.roles', 'tramite.tramitesfases'])
                ->where(function ($subq) use ($currentUser) {
                    $ids_roles = $currentUser->roles->pluck('id');
                    $subq->whereHas('tramite.roles', function ($q) use ($ids_roles) {
                        $q->whereIn('ROLE_ID', $ids_roles);
                    })
                        ->orWhereHas('tramite.tramitesfases', function ($q) use ($ids_roles) {
                            $q->whereIn('ROLE_ID', $ids_roles);
                        });
                });
        }

        if (session()->has('employee_id')) {
            $query->where($this->table.'.TERC_ID', session()->get('employee_id'));
        }

        return $query;
    }
}

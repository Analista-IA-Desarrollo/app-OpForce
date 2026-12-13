<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;

/** Proyecto o desarrollo del portafolio TIC. */
class Proyecto extends ModelWithSoftDeletes
{
    protected $table = 'TIC_PROYECTOS';

    protected $primaryKey = 'TIPR_ID';

    protected $filterKey = 'TIPR_ID';

    const CREATED_AT = 'TIPR_FECHACREADO';

    const UPDATED_AT = 'TIPR_FECHAMODIFICADO';

    const DELETED_AT = 'TIPR_FECHAELIMINADO';

    protected $guarded = ['TIPR_ID'];

    protected $casts = ['TIPR_FECHAINICIO' => 'date', 'TIPR_FECHAFINPLAN' => 'date', 'TIPR_FECHAFINREAL' => 'date',
        // Plataforma TI (fase 1)
        'TIPR_FECHAFINPLANORIGINAL' => 'date', 'TIPR_OBLIGATORIO' => 'boolean', 'TIPR_BENEFICIOMENSUAL' => 'float', 'TIPR_MINUTOSTAREA' => 'float',
        'TIPR_VECESMES' => 'float', 'TIPR_COSTODIRECTO' => 'float', 'TIPR_COSTOMENSUAL' => 'float'];

    public function notas()
    {
        return $this->hasMany(ProyectoNota::class, 'TIPR_ID', 'TIPR_ID');
    }

    public function requerimientos()
    {
        return $this->hasMany(Requerimiento::class, 'TIPR_ID', 'TIPR_ID');
    }

    public function tareas()
    {
        return $this->hasMany(Tarea::class, 'TIPR_ID', 'TIPR_ID')->orderBy('TIPT_ORDEN')->orderBy('TIPT_ID');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'TIPR_RESPONSABLE', 'id');
    }

    public function solicitudes()
    {
        return $this->hasMany(Solicitud::class, 'TIPR_ID', 'TIPR_ID');
    }

    public function getCodigoAttribute(): string
    {
        return $this->TIPR_CODIGOPTI ?: 'PRY-'.str_pad((string) $this->TIPR_ID, 3, '0', STR_PAD_LEFT);
    }

    /** Avance (%) según las tareas hechas; un proyecto cerrado es 100%. */
    public function avance(): int
    {
        if ($this->TIPR_FASE === 'cerrado') {
            return 100;
        }
        $tareas = $this->relationLoaded('tareas') ? $this->tareas : $this->tareas()->get();

        return $tareas->count() ? (int) round($tareas->where('TIPT_HECHA', true)->count() / $tareas->count() * 100) : 0;
    }
}

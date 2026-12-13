<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;

/** Tarea de un proyecto TIC. */
class Tarea extends ModelWithSoftDeletes
{
    protected $table = 'TIC_PROYECTOS_TAREAS';

    protected $primaryKey = 'TIPT_ID';

    protected $filterKey = 'TIPT_ID';

    const CREATED_AT = 'TIPT_FECHACREADO';

    const UPDATED_AT = 'TIPT_FECHAMODIFICADO';

    const DELETED_AT = 'TIPT_FECHAELIMINADO';

    protected $guarded = ['TIPT_ID'];

    protected $casts = ['TIPT_HECHA' => 'boolean', 'TIPT_FECHALIMITE' => 'date', 'TIPT_FECHAHECHA' => 'date', 'TIPT_FECHAINICIO' => 'date', 'TIPT_HORASEST' => 'float'];

    public function notas()
    {
        return $this->hasMany(ProyectoNota::class, 'TIPT_ID', 'TIPT_ID');
    }

    /** Código visible: el de la Plataforma TI si se importó (T-0001); si no, T-{id}. */
    public function getCodigoAttribute(): string
    {
        return $this->TIPT_CODIGOPTI ?: 'T-'.str_pad((string) $this->TIPT_ID, 4, '0', STR_PAD_LEFT);
    }

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class, 'TIPR_ID', 'TIPR_ID');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'TIPT_RESPONSABLE', 'id');
    }
}

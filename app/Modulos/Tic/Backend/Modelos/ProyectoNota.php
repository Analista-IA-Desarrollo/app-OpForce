<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Comentario de un proyecto o de una tarea (Plataforma TI). */
class ProyectoNota extends ModelWithSoftDeletes
{
    protected $table = 'TIC_PROYECTOS_NOTAS';

    protected $primaryKey = 'TIPN_ID';

    protected $filterKey = 'TIPN_ID';

    const CREATED_AT = 'TIPN_FECHACREADO';

    const UPDATED_AT = 'TIPN_FECHAMODIFICADO';

    const DELETED_AT = 'TIPN_FECHAELIMINADO';

    protected $guarded = ['TIPN_ID'];

    protected $casts = ['TIPN_PUBLICO' => 'boolean', 'TIPN_FECHACREADO' => 'datetime'];

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class, 'TIPR_ID', 'TIPR_ID');
    }

    public function tarea()
    {
        return $this->belongsTo(Tarea::class, 'TIPT_ID', 'TIPT_ID');
    }
}

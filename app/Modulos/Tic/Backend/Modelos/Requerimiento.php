<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Requerimiento cargado a un proyecto, con la tarea que lo cumple. */
class Requerimiento extends ModelWithSoftDeletes
{
    protected $table = 'TIC_REQUERIMIENTOS';

    protected $primaryKey = 'TIRQ_ID';

    protected $filterKey = 'TIRQ_ID';

    const CREATED_AT = 'TIRQ_FECHACREADO';

    const UPDATED_AT = 'TIRQ_FECHAMODIFICADO';

    const DELETED_AT = 'TIRQ_FECHAELIMINADO';

    protected $guarded = ['TIRQ_ID'];

    protected $casts = [];

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class, 'TIPR_ID', 'TIPR_ID');
    }

    public function tarea()
    {
        return $this->belongsTo(Tarea::class, 'TIPT_ID', 'TIPT_ID');
    }
}

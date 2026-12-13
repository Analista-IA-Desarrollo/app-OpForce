<?php

namespace App\Modulos\Infraestructura\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;

/** Evento de la hoja de vida de un equipo de TI (alta, traspaso, estado, mantenimiento, edición). */
class Historial extends ModelWithSoftDeletes
{
    protected $table = 'INFRA_HISTORIAL';

    protected $primaryKey = 'INHI_ID';

    protected $filterKey = 'INHI_ID';

    const CREATED_AT = 'INHI_FECHACREADO';

    const UPDATED_AT = 'INHI_FECHAMODIFICADO';

    const DELETED_AT = 'INHI_FECHAELIMINADO';

    protected $guarded = ['INHI_ID'];

    protected $casts = ['INHI_FECHA' => 'datetime'];

    public function equipo()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_ID', 'ACFI_ID');
    }
}

<?php

namespace App\Modulos\Mantenimiento\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;

/**
 * Responsable de un equipo (ACFI_ID) o de todo un grupo de activos (ACGR_ID). Puede haber
 * varios por equipo (rotación): todos reciben los avisos y pueden pedir y seguir la compra.
 */
class Responsable extends ModelWithSoftDeletes
{
    protected $table = 'MTTO_RESPONSABLES';

    protected $primaryKey = 'MTRE_ID';

    protected $filterKey = 'MTRE_ID';

    const CREATED_AT = 'MTRE_FECHACREADO';

    const UPDATED_AT = 'MTRE_FECHAMODIFICADO';

    const DELETED_AT = 'MTRE_FECHAELIMINADO';

    protected $guarded = ['MTRE_ID'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'USER_ID', 'id');
    }

    public function equipo()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_ID', 'ACFI_ID');
    }
}

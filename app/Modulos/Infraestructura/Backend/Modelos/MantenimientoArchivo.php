<?php

namespace App\Modulos\Infraestructura\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Acta FOR-TI-002, acta firmada o documento de fotos de un mantenimiento. */
class MantenimientoArchivo extends ModelWithSoftDeletes
{
    protected $table = 'INFRA_MANT_ARCHIVOS';

    protected $primaryKey = 'INMR_ID';

    protected $filterKey = 'INMR_ID';

    const CREATED_AT = 'INMR_FECHACREADO';

    const UPDATED_AT = 'INMR_FECHAMODIFICADO';

    const DELETED_AT = 'INMR_FECHAELIMINADO';

    protected $guarded = ['INMR_ID'];

    protected $casts = ['INMR_VIGENTE' => 'boolean'];

    public function mantenimiento()
    {
        return $this->belongsTo(Mantenimiento::class, 'INMA_ID', 'INMA_ID');
    }
}

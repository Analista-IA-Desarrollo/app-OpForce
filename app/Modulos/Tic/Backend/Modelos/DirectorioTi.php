<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Persona del directorio de correos corporativos. */
class DirectorioTi extends ModelWithSoftDeletes
{
    protected $table = 'TIC_DIRECTORIO';

    protected $primaryKey = 'TIDI_ID';

    protected $filterKey = 'TIDI_ID';

    const CREATED_AT = 'TIDI_FECHACREADO';

    const UPDATED_AT = 'TIDI_FECHAMODIFICADO';

    const DELETED_AT = 'TIDI_FECHAELIMINADO';

    protected $guarded = ['TIDI_ID'];

    protected $casts = ['TIDI_ACTIVO' => 'boolean'];
}

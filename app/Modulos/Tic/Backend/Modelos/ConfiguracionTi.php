<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Clave de configuración de la Plataforma TI (vacío = valor por defecto). */
class ConfiguracionTi extends ModelWithSoftDeletes
{
    protected $table = 'TIC_CONFIGURACION';

    protected $primaryKey = 'TICF_ID';

    protected $filterKey = 'TICF_ID';

    const CREATED_AT = 'TICF_FECHACREADO';

    const UPDATED_AT = 'TICF_FECHAMODIFICADO';

    const DELETED_AT = 'TICF_FECHAELIMINADO';

    protected $guarded = ['TICF_ID'];

    protected $casts = [];
}

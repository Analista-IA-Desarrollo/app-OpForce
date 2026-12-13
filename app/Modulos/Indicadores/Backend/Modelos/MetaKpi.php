<?php

namespace App\Modulos\Indicadores\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Meta propia de la empresa para un indicador del Cuadro de mando (sin fila = meta de referencia del catálogo). */
class MetaKpi extends ModelWithSoftDeletes
{
    protected $table = 'IND_METAS';

    protected $primaryKey = 'META_ID';

    const CREATED_AT = 'META_FECHACREADO';

    const UPDATED_AT = 'META_FECHAMODIFICADO';

    const DELETED_AT = 'META_FECHAELIMINADO';

    protected $fillable = ['META_KPI', 'META_VERDE', 'META_AMARILLO'];

    protected $casts = ['META_VERDE' => 'json', 'META_AMARILLO' => 'json'];

    public static function rules($id = 0)
    {
        return [];
    }
}

<?php

namespace App\Modulos\Compras\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Configuracion extends ModelWithSoftDeletes
{
    protected $table = 'CMP_CONFIGURACION';

    protected $primaryKey = 'CONF_ID';

    protected $filterKey = 'CONF_ID';

    const CREATED_AT = 'CONF_FECHACREADO';

    const UPDATED_AT = 'CONF_FECHAMODIFICADO';

    const DELETED_AT = 'CONF_FECHAELIMINADO';

    protected $guarded = ['CONF_ID'];

    protected $casts = ['CONF_VENTANA_ACTIVA' => 'boolean', 'CONF_ABIERTA_EXTRA' => 'boolean'];

    /** Configuración de la empresa (o la general, o una por defecto). */
    public static function para(?int $empl): self
    {
        return static::where('EMPL_ID', $empl)->first()
            ?? static::whereNull('EMPL_ID')->first()
            ?? new static(['EMPL_ID' => $empl, 'CONF_VENTANA_ACTIVA' => true, 'CONF_DIA_INICIO' => 8, 'CONF_DIA_FIN' => 21, 'CONF_ABIERTA_EXTRA' => false]);
    }
}

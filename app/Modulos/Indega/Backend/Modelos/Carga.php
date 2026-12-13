<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\HasMany;

/** Una subida de PDF/Excel de SAP: todos los marbetes que se crearon juntos. */
class Carga extends ModeloIndega
{
    protected $table = 'IDG_CARGAS';

    protected $primaryKey = 'CASA_ID';

    const CREATED_AT = 'CASA_FECHACREADO';

    const UPDATED_AT = 'CASA_FECHAMODIFICADO';

    const DELETED_AT = 'CASA_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'CASA_ARCHIVOS', 'CASA_MARBETES', 'CASA_UNIDADES', 'CASA_FAMILIASNUEVAS', 'CASA_FAMILIASACTUALIZADAS', 'CASA_POR', 'CASA_FIREBASEID'];

    protected $casts = ['CASA_FAMILIASNUEVAS' => 'array', 'CASA_FAMILIASACTUALIZADAS' => 'array'];

    public function marbetes(): HasMany
    {
        return $this->hasMany(Marbete::class, 'CASA_ID', 'CASA_ID');
    }
}

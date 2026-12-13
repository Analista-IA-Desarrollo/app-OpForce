<?php

namespace App\Modulos\Infraestructura\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Empleador;

/** Acta de entrega, devolución, traslado o baja de equipos. */
class Acta extends ModelWithSoftDeletes
{
    protected $table = 'INFRA_ACTAS';

    protected $primaryKey = 'INAC_ID';

    protected $filterKey = 'INAC_ID';

    const CREATED_AT = 'INAC_FECHACREADO';

    const UPDATED_AT = 'INAC_FECHAMODIFICADO';

    const DELETED_AT = 'INAC_FECHAELIMINADO';

    protected $guarded = ['INAC_ID'];

    protected $casts = ['INAC_FECHA' => 'date', 'INAC_FECHAFIRMA' => 'datetime'];

    public function items()
    {
        return $this->hasMany(ActaItem::class, 'INAC_ID', 'INAC_ID');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'INAC_RESPONSABLE', 'id');
    }

    public function persona()
    {
        return $this->belongsTo(Tercero::class, 'TERC_ID', 'TERC_ID');
    }

    public function empresa()
    {
        return $this->belongsTo(Empleador::class, 'EMPL_ID', 'EMPL_ID');
    }

    public function getCodigoAttribute(): string
    {
        return 'ACT-'.str_pad((string) $this->INAC_ID, 5, '0', STR_PAD_LEFT);
    }
}

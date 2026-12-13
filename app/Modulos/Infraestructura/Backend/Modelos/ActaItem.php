<?php

namespace App\Modulos\Infraestructura\Backend\Modelos;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use Illuminate\Database\Eloquent\Model;

/** Equipo incluido en un acta. */
class ActaItem extends Model
{
    protected $table = 'INFRA_ACTAS_ITEMS';

    protected $primaryKey = 'INAI_ID';

    public $timestamps = false;

    protected $guarded = ['INAI_ID'];

    public function acta()
    {
        return $this->belongsTo(Acta::class, 'INAC_ID', 'INAC_ID');
    }

    public function equipo()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_ID', 'ACFI_ID');
    }
}

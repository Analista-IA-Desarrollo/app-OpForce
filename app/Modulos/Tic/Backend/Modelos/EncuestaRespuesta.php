<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Invitación y respuesta de una persona a una ronda de la encuesta. */
class EncuestaRespuesta extends ModelWithSoftDeletes
{
    protected $table = 'TIC_ENCUESTAS_RESPUESTAS';

    protected $primaryKey = 'TIER_ID';

    protected $filterKey = 'TIER_ID';

    const CREATED_AT = 'TIER_FECHACREADO';

    const UPDATED_AT = 'TIER_FECHAMODIFICADO';

    const DELETED_AT = 'TIER_FECHAELIMINADO';

    protected $guarded = ['TIER_ID'];

    protected $casts = ['TIER_CALIFICACIONES' => 'array', 'TIER_COMENTARIOS' => 'array', 'TIER_ENVIADA' => 'datetime', 'TIER_RESPONDIO' => 'datetime'];

    public function encuesta()
    {
        return $this->belongsTo(Encuesta::class, 'TIEN_ID', 'TIEN_ID');
    }
}

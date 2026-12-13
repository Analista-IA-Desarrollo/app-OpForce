<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Ronda de la encuesta trimestral de sistemas. */
class Encuesta extends ModelWithSoftDeletes
{
    protected $table = 'TIC_ENCUESTAS';

    protected $primaryKey = 'TIEN_ID';

    protected $filterKey = 'TIEN_ID';

    const CREATED_AT = 'TIEN_FECHACREADO';

    const UPDATED_AT = 'TIEN_FECHAMODIFICADO';

    const DELETED_AT = 'TIEN_FECHAELIMINADO';

    protected $guarded = ['TIEN_ID'];

    protected $casts = ['TIEN_SISTEMAS' => 'array', 'TIEN_AUTO' => 'boolean', 'TIEN_REPETIR' => 'boolean', 'TIEN_CREADA' => 'datetime', 'TIEN_RECORDADA' => 'datetime', 'TIEN_CIERRA' => 'date', 'TIEN_ENVIO' => 'date'];

    public function respuestas()
    {
        return $this->hasMany(EncuestaRespuesta::class, 'TIEN_ID', 'TIEN_ID');
    }
}

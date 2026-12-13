<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Archivo adjunto de un caso de soporte (disco local; lo importado conserva su enlace original). */
class Adjunto extends ModelWithSoftDeletes
{
    protected $table = 'TIC_ADJUNTOS';

    protected $primaryKey = 'TIAJ_ID';

    protected $filterKey = 'TIAJ_ID';

    const CREATED_AT = 'TIAJ_FECHACREADO';

    const UPDATED_AT = 'TIAJ_FECHAMODIFICADO';

    const DELETED_AT = 'TIAJ_FECHAELIMINADO';

    protected $guarded = ['TIAJ_ID'];

    protected $casts = [];

    public function solicitud()
    {
        return $this->belongsTo(Solicitud::class, 'TISO_ID', 'TISO_ID');
    }
}

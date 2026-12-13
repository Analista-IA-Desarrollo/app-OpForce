<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;

/** Documento de calidad del área de TI. */
class Documento extends ModelWithSoftDeletes
{
    protected $table = 'TIC_DOCUMENTOS';

    protected $primaryKey = 'TIDO_ID';

    protected $filterKey = 'TIDO_ID';

    const CREATED_AT = 'TIDO_FECHACREADO';

    const UPDATED_AT = 'TIDO_FECHAMODIFICADO';

    const DELETED_AT = 'TIDO_FECHAELIMINADO';

    protected $guarded = ['TIDO_ID'];

    protected $casts = ['TIDO_TODAS' => 'boolean', 'TIDO_FECHA' => 'date', 'TIDO_REVISION' => 'date', 'TIDO_MODIFICADODRIVE' => 'datetime', 'TIDO_LEIDOMODIFICADO' => 'datetime'];

    public function responsable()
    {
        return $this->belongsTo(User::class, 'TIDO_RESPONSABLE', 'id');
    }
}

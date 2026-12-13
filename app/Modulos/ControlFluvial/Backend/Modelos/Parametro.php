<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use Illuminate\Database\Eloquent\Model;

/** Parámetro editable de Control Fluvial (clave/valor). Leer con Services\Parametros::valor(). */
class Parametro extends Model
{
    use ConTraza;

    public const TRAZA = 'PARA';

    protected $table = 'FLU_PARAMETROS';

    protected $primaryKey = 'PARA_ID';

    const CREATED_AT = 'PARA_FECHACREADO';

    const UPDATED_AT = 'PARA_FECHAMODIFICADO';

    protected $guarded = ['PARA_ID'];

    protected $casts = ['PARA_MIN' => 'float', 'PARA_MAX' => 'float'];
}

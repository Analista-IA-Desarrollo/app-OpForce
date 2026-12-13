<?php

namespace App\Modulos\Tesoreria\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Ajustes editables de Tesorería (clave → JSON). Hoy: 'tablero' (ver Services\AjustesTablero). */
class Ajuste extends ModelWithSoftDeletes
{
    protected $table = 'FIN_AJUSTES';

    protected $primaryKey = 'FIAJ_ID';

    const CREATED_AT = 'FIAJ_FECHACREADO';

    const UPDATED_AT = 'FIAJ_FECHAMODIFICADO';

    const DELETED_AT = 'FIAJ_FECHAELIMINADO';

    protected $guarded = ['FIAJ_ID'];

    protected $casts = ['FIAJ_VALOR' => 'array'];
}

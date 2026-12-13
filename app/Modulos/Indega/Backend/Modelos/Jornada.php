<?php

namespace App\Modulos\Indega\Backend\Modelos;

/** Un turno: cuándo se inició, cuándo se cerró y el resumen de lo que quedó. */
class Jornada extends ModeloIndega
{
    protected $table = 'IDG_JORNADAS';

    protected $primaryKey = 'JORN_ID';

    const CREATED_AT = 'JORN_FECHACREADO';

    const UPDATED_AT = 'JORN_FECHAMODIFICADO';

    const DELETED_AT = 'JORN_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'JORN_INICIO', 'JORN_FIN', 'JORN_TURNOINICIO', 'JORN_TURNOFIN', 'JORN_INICIADAPOR', 'JORN_FINALIZADAPOR', 'JORN_RESUMEN', 'JORN_PLAN', 'JORN_FIREBASEID'];

    protected $casts = ['JORN_INICIO' => 'datetime', 'JORN_FIN' => 'datetime', 'JORN_RESUMEN' => 'array', 'JORN_PLAN' => 'array'];
}

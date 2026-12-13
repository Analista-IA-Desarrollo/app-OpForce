<?php

namespace App\Modulos\Indega\Backend\Modelos;

/** Recorrido del armador en una familia (de que toma el marbete hasta que lo termina). */
class Sesion extends ModeloIndega
{
    /** Muchos cambios pequeños: no se auditan campo por campo (la bitácora ya cuenta qué pasó). */
    public static $auditingDisabled = true;

    protected $table = 'IDG_SESIONES';

    protected $primaryKey = 'SESI_ID';

    const CREATED_AT = 'SESI_FECHACREADO';

    const UPDATED_AT = 'SESI_FECHAMODIFICADO';

    const DELETED_AT = 'SESI_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'PERS_ID', 'FAMI_ID', 'MARB_ID', 'SESI_FAMILIACODIGO', 'SESI_INICIO', 'SESI_FIN', 'SESI_DURACION', 'SESI_PAUSAMS', 'SESI_PAUSAS', 'SESI_FIREBASEID'];

    protected $casts = ['SESI_INICIO' => 'datetime', 'SESI_FIN' => 'datetime'];
}

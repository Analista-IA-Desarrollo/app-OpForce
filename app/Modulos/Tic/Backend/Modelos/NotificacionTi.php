<?php

namespace App\Modulos\Tic\Backend\Modelos;

use Illuminate\Database\Eloquent\Model;

/** Registro de un correo de la Plataforma TI: enviado, omitido o con error (solo inserción). */
class NotificacionTi extends Model
{
    protected $table = 'TIC_NOTIFICACIONES';

    protected $primaryKey = 'TINF_ID';

    public $timestamps = false;

    protected $guarded = ['TINF_ID'];

    protected $casts = ['TINF_FECHA' => 'datetime'];
}

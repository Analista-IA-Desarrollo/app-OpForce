<?php

namespace App\Modulos\Indega\Backend\Modelos;

/**
 * Cita de muelle o visita de un camión: cuándo y por qué puerta llega, y lo que de verdad pasó
 * (llegada por portería, patio, puerta, salida y regreso). Las puertas son los andenes del Cargue T2.
 */
class Cita extends ModeloIndega
{
    protected $table = 'IDG_CITAS';

    protected $primaryKey = 'CITA_ID';

    protected $filterKey = 'CITA_ETIQUETA';

    const CREATED_AT = 'CITA_FECHACREADO';

    const UPDATED_AT = 'CITA_FECHAMODIFICADO';

    const DELETED_AT = 'CITA_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'CITA_FECHA', 'CITA_PUERTA', 'CITA_INICIO', 'CITA_FIN', 'CITA_CAMION', 'CITA_ETIQUETA', 'CITA_RUTA', 'CITA_PLACA',
        'CITA_TRANSPORTADOR', 'CITA_ESTADO', 'CITA_SINCITA', 'CITA_LLEGADAAT', 'CITA_PUERTAAT', 'CITA_SALIDAAT', 'CITA_REGRESOAT',
        'CITA_NOTA'];

    protected $casts = [
        'CITA_FECHA' => 'date',
        'CITA_INICIO' => 'datetime',
        'CITA_FIN' => 'datetime',
        'CITA_SINCITA' => 'boolean',
        'CITA_LLEGADAAT' => 'datetime',
        'CITA_PUERTAAT' => 'datetime',
        'CITA_SALIDAAT' => 'datetime',
        'CITA_REGRESOAT' => 'datetime',
    ];
}

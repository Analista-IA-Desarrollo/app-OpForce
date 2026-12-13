<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Lectura de placa de la cámara de portería (entrada o salida) y con qué cita se emparejó.
 * Las dudosas quedan como «excepcion» para que una persona las confirme con un toque.
 */
class EventoPorteria extends ModeloIndega
{
    protected $table = 'IDG_PORTERIA';

    protected $primaryKey = 'PORT_ID';

    protected $filterKey = 'PORT_PLACA';

    const CREATED_AT = 'PORT_FECHACREADO';

    const UPDATED_AT = 'PORT_FECHAMODIFICADO';

    const DELETED_AT = 'PORT_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'PORT_PLACA', 'PORT_PLACAORIGINAL', 'PORT_SENTIDO', 'PORT_FECHA', 'PORT_CAMARA', 'PORT_CONFIANZA', 'PORT_FOTO',
        'CITA_ID', 'PORT_ESTADO', 'PORT_MOTIVO', 'PORT_CORREGIDOPOR', 'PORT_CORREGIDOAT'];

    protected $casts = [
        'PORT_FECHA' => 'datetime',
        'PORT_CONFIANZA' => 'float',
        'PORT_CORREGIDOAT' => 'datetime',
    ];

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class, 'CITA_ID', 'CITA_ID');
    }
}

<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Manifiesto (remisión) de un camión: sus pallets, placa, ruta, puerta y sellos. Con él se carga
 * pallet por pallet y, al cerrarlo, se registra la salida de la ruta en el Cargue T2.
 */
class Manifiesto extends ModeloIndega
{
    protected $table = 'IDG_MANIFIESTOS';

    protected $primaryKey = 'MANI_ID';

    protected $filterKey = 'MANI_NUMERO';

    const CREATED_AT = 'MANI_FECHACREADO';

    const UPDATED_AT = 'MANI_FECHAMODIFICADO';

    const DELETED_AT = 'MANI_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'MANI_NUMERO', 'MANI_CAMION', 'MANI_ETIQUETA', 'MANI_PLACA', 'MANI_RUTA', 'MANI_RUTANOMBRE', 'MANI_PUERTA', 'CITA_ID',
        'MANI_ESTADO', 'MANI_PARCIAL', 'MANI_PARCIALPOR', 'MANI_PARCIALMOTIVO', 'MANI_SELLOS', 'MANI_CONDUCTOR', 'MANI_FIRMADOAT',
        'MANI_CARGUEINICIO', 'MANI_CARGUEFIN', 'MANI_NOTA'];

    protected $casts = [
        'MANI_PARCIAL' => 'boolean',
        'MANI_FIRMADOAT' => 'datetime',
        'MANI_CARGUEINICIO' => 'datetime',
        'MANI_CARGUEFIN' => 'datetime',
    ];

    public function pallets(): HasMany
    {
        return $this->hasMany(ManifiestoPallet::class, 'MANI_ID', 'MANI_ID')->orderBy('MAPA_ORDEN')->orderBy('MAPA_ID');
    }

    public function cita(): BelongsTo
    {
        return $this->belongsTo(Cita::class, 'CITA_ID', 'CITA_ID');
    }
}

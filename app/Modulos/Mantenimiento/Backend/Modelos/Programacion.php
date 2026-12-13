<?php

namespace App\Modulos\Mantenimiento\Backend\Modelos;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Activos\Backend\Modelos\OrdenTrabajo;
use App\Modulos\Mantenimiento\Backend\Servicios\ProgramadorServicio;
use Illuminate\Database\Eloquent\Model;

/**
 * Estado calculado de cada rutina en cada equipo (lo escribe Programador::recalcular).
 * Sin traza ni auditoría: se recalcula cada hora.
 */
class Programacion extends Model
{
    protected $table = 'MTTO_PROGRAMACION';

    protected $primaryKey = 'MTPR_ID';

    public $timestamps = false;

    public const ESTADOS = ['VENCIDO', 'PROXIMO', 'AL DIA', 'SIN DATOS'];

    public const COLORES = ['VENCIDO' => '#be222a', 'PROXIMO' => '#996b00', 'AL DIA' => '#008358', 'SIN DATOS' => '#6d7580'];

    protected $guarded = ['MTPR_ID'];

    protected $casts = [
        'MTPR_ULTIMAFECHA' => 'date',
        'MTPR_PROXIMAFECHA' => 'date',
        'MTPR_ULTIMALECTURA' => 'float',
        'MTPR_PROXIMALECTURA' => 'float',
        'MTPR_FALTALECTURA' => 'float',
        'MTPR_FALTADIAS' => 'integer',
        'MTPR_PORCENTAJE' => 'float',
        'MTPR_ESTIMADA' => 'boolean',
        'MTPR_CALCULADO' => 'datetime',
    ];

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'MTPL_ID', 'MTPL_ID');
    }

    public function equipo()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_ID', 'ACFI_ID');
    }

    public function orden()
    {
        return $this->belongsTo(OrdenTrabajo::class, 'ORTR_ID', 'ORTR_ID');
    }

    /** «Faltan 12 h · 5 días» / «Vencido hace 30 h» (texto para tableros y correos). */
    public function getFaltaTextoAttribute(): string
    {
        return ProgramadorServicio::textoFalta($this);
    }
}

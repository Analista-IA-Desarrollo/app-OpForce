<?php

namespace App\Modulos\Mantenimiento\Backend\Modelos;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use Illuminate\Database\Eloquent\Model;

/**
 * Lectura de horómetro (HORAS) u odómetro (KM). Llega sola desde la operación
 * (viajes, tanqueos, apuntamientos, checklist) o a mano. Sin auditoría por volumen;
 * la traza dice quién/qué la registró. Solo las VALIDA cuentan para el plan.
 */
class Lectura extends Model
{
    protected $table = 'MTTO_LECTURAS';

    protected $primaryKey = 'MTLE_ID';

    const CREATED_AT = 'MTLE_FECHACREADO';

    const UPDATED_AT = 'MTLE_FECHAMODIFICADO';

    public const ORIGENES = ['FLUVIAL', 'TANQUEO', 'PREOPERACIONAL', 'APUNTAMIENTO', 'CHECKLIST', 'OT', 'MANUAL', 'INDEGA'];

    public const ESTADOS = ['VALIDA', 'ADVERTENCIA', 'DESCARTADA'];

    protected $guarded = ['MTLE_ID'];

    protected $casts = ['MTLE_FECHA' => 'datetime', 'MTLE_VALOR' => 'float', 'MTLE_ORIGENID' => 'integer'];

    protected static function booted()
    {
        static::creating(function ($m) {
            $m->MTLE_CREADOPOR ??= auth()->user()->username ?? 'SISTEMA';
        });
        static::updating(function ($m) {
            $m->MTLE_MODIFICADOPOR = auth()->user()->username ?? 'SISTEMA';
        });
    }

    public function scopeValidas($q)
    {
        return $q->where('MTLE_ESTADO', 'VALIDA');
    }

    public function equipo()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_ID', 'ACFI_ID');
    }
}

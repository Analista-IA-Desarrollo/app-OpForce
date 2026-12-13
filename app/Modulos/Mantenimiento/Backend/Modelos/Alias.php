<?php

namespace App\Modulos\Mantenimiento\Backend\Modelos;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use Illuminate\Database\Eloquent\Model;

/** Enlace de un código de un catálogo operativo (embarcación E001, VEHI_ID, placa de montacargas…) con el equipo. */
class Alias extends Model
{
    protected $table = 'MTTO_ALIAS';

    protected $primaryKey = 'MTAL_ID';

    const CREATED_AT = 'MTAL_FECHACREADO';

    const UPDATED_AT = 'MTAL_FECHAMODIFICADO';

    public const ORIGENES = ['EMBARCACION', 'VEHICULO', 'MONTACARGA', 'RECURSO', 'MUELLE'];

    protected $guarded = ['MTAL_ID'];

    protected static function booted()
    {
        static::creating(function ($m) {
            $m->MTAL_CREADOPOR ??= auth()->user()->username ?? 'SISTEMA';
        });
        static::updating(function ($m) {
            $m->MTAL_MODIFICADOPOR = auth()->user()->username ?? 'SISTEMA';
        });
    }

    public function equipo()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_ID', 'ACFI_ID');
    }
}

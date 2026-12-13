<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;

/** Solicitud a la mesa de servicios TIC. */
class Solicitud extends ModelWithSoftDeletes
{
    protected $table = 'TIC_SOLICITUDES';

    protected $primaryKey = 'TISO_ID';

    protected $filterKey = 'TISO_ID';

    const CREATED_AT = 'TISO_FECHACREADO';

    const UPDATED_AT = 'TISO_FECHAMODIFICADO';

    const DELETED_AT = 'TISO_FECHAELIMINADO';

    protected $guarded = ['TISO_ID'];

    protected $casts = ['TISO_VENCERESPUESTA' => 'datetime', 'TISO_VENCESOLUCION' => 'datetime', 'TISO_FECHAPRIMERARESPUESTA' => 'datetime', 'TISO_FECHARESOLUCION' => 'datetime', 'TISO_FECHACIERRE' => 'datetime', 'TISO_FECHACREADO' => 'datetime', 'TISO_FECHAMODIFICADO' => 'datetime',
        // Plataforma TI (fase 1)
        'TISO_FECHAASIGNADO' => 'datetime', 'TISO_FECHAINICIO' => 'datetime', 'TISO_ALERTARESP' => 'datetime', 'TISO_ALERTASLA' => 'datetime',
        'TISO_ALERTAPREVRESP' => 'datetime', 'TISO_ALERTAPREVSLA' => 'datetime', 'TISO_CAIDADESDE' => 'datetime', 'TISO_CAIDAHASTA' => 'datetime',
        'TISO_REINCIDENTE' => 'boolean', 'TISO_HORAS' => 'float', 'TISO_COSTOHORA' => 'float', 'TISO_COSTO' => 'float',
        // Gestión de usuarios (datos del formulario de Gestión Humana y respuesta de TI)
        'TISO_DATOS' => 'array'];

    public function solicitante()
    {
        return $this->belongsTo(User::class, 'USER_ID', 'id');
    }

    public function asignado()
    {
        return $this->belongsTo(User::class, 'TISO_ASIGNADO', 'id');
    }

    public function notas()
    {
        return $this->hasMany(Nota::class, 'TISO_ID', 'TISO_ID')->orderBy('TISN_FECHACREADO');
    }

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class, 'TIPR_ID', 'TIPR_ID');
    }

    public function relacionado()
    {
        return $this->belongsTo(Solicitud::class, 'TISO_RELACIONADO', 'TISO_ID');
    }

    public function adjuntos()
    {
        return $this->hasMany(Adjunto::class, 'TISO_ID', 'TISO_ID');
    }

    public function equipo()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_ID', 'ACFI_ID');
    }

    /** Código visible: el de la Plataforma TI si se importó (C-0001); si no, TIC-##### (D6). */
    public function getCodigoAttribute(): string
    {
        return $this->TISO_CODIGOPTI ?: 'TIC-'.str_pad((string) $this->TISO_ID, 5, '0', STR_PAD_LEFT);
    }

    /** Abierta = todavía le toca a alguien hacer algo. */
    public function getAbiertaAttribute(): bool
    {
        return in_array($this->TISO_ESTADO, ['nueva', 'asignada', 'en_curso', 'en_espera'], true);
    }
}

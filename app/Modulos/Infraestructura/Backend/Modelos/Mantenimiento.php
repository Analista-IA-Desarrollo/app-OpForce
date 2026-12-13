<?php

namespace App\Modulos\Infraestructura\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;

/** Mantenimiento preventivo de un equipo de TI (programado o hecho). */
class Mantenimiento extends ModelWithSoftDeletes
{
    protected $table = 'INFRA_MANTENIMIENTOS';

    protected $primaryKey = 'INMA_ID';

    protected $filterKey = 'INMA_ID';

    const CREATED_AT = 'INMA_FECHACREADO';

    const UPDATED_AT = 'INMA_FECHAMODIFICADO';

    const DELETED_AT = 'INMA_FECHAELIMINADO';

    protected $guarded = ['INMA_ID'];

    protected $casts = ['INMA_PROGRAMADA' => 'date', 'INMA_HECHA' => 'date', 'INMA_ACTAENVIADA' => 'datetime', 'INMA_ACTADATOS' => 'array', 'INMA_COSTOHORA' => 'float', 'INMA_COSTO' => 'float'];

    public function equipo()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_ID', 'ACFI_ID');
    }

    public function archivos()
    {
        return $this->hasMany(MantenimientoArchivo::class, 'INMA_ID', 'INMA_ID');
    }

    public function responsable()
    {
        return $this->belongsTo(User::class, 'INMA_RESPONSABLE', 'id');
    }

    /** Código visible: el de la Plataforma TI si se importó (MT-0001); si no, MT-{id}. */
    public function getCodigoAttribute(): string
    {
        return $this->INMA_CODIGOPTI ?: 'MT-'.str_pad((string) $this->INMA_ID, 4, '0', STR_PAD_LEFT);
    }
}

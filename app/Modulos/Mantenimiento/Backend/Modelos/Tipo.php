<?php

namespace App\Modulos\Mantenimiento\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Activos\Backend\Modelos\ActivoGrupo;

/** Tipo de equipo de la biblioteca (motor fuera de borda 4T, bus diésel, guadaña…). */
class Tipo extends ModelWithSoftDeletes
{
    protected $table = 'MTTO_TIPOS';

    protected $primaryKey = 'MTTI_ID';

    protected $filterKey = 'MTTI_CLAVE';

    const CREATED_AT = 'MTTI_FECHACREADO';

    const UPDATED_AT = 'MTTI_FECHAMODIFICADO';

    const DELETED_AT = 'MTTI_FECHAELIMINADO';

    protected $guarded = ['MTTI_ID'];

    protected $casts = [
        'MTTI_CAMPOS' => 'array',
        'MTTI_ACTIVO' => 'boolean',
        'MTTI_VIDAUTIL' => 'integer',
        'MTTI_VIDAUTILHORAS' => 'integer',
    ];

    public static function porClave(string $clave): ?self
    {
        return static::query()->where('MTTI_CLAVE', $clave)->first();
    }

    public function grupo()
    {
        return $this->belongsTo(ActivoGrupo::class, 'ACGR_ID', 'ACGR_ID');
    }

    /** Plantillas de rutinas del tipo (planes sin equipo). */
    public function plantillas()
    {
        return $this->hasMany(Plan::class, 'MTTI_ID', 'MTTI_ID')->whereNull('ACFI_ID')->orderBy('MTPL_ORDEN')->orderBy('MTPL_ID');
    }

    public function equipos()
    {
        return $this->hasMany(ActivoFicha::class, 'MTTI_ID', 'MTTI_ID');
    }
}

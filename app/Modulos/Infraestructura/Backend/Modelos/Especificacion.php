<?php

namespace App\Modulos\Infraestructura\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;

/** Ficha técnica de un equipo de TI (1 a 1 con la hoja de vida del activo). */
class Especificacion extends ModelWithSoftDeletes
{
    protected $table = 'INFRA_ESPECIFICACIONES';

    protected $primaryKey = 'INES_ID';

    protected $filterKey = 'INES_ID';

    const CREATED_AT = 'INES_FECHACREADO';

    const UPDATED_AT = 'INES_FECHAMODIFICADO';

    const DELETED_AT = 'INES_FECHAELIMINADO';

    protected $guarded = ['INES_ID'];

    protected $casts = ['INES_RAMGB' => 'float', 'INES_DISCOGB' => 'float', 'INES_ANTIVIRUS' => 'boolean', 'INES_FECHAINGRESO' => 'date'];

    public function equipo()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_ID', 'ACFI_ID');
    }

    public function historial()
    {
        return $this->hasMany(Historial::class, 'ACFI_ID', 'ACFI_ID')->orderBy('INHI_FECHA');
    }

    public function mantenimientos()
    {
        return $this->hasMany(Mantenimiento::class, 'ACFI_ID', 'ACFI_ID');
    }

    /** Busca por el código de la Plataforma TI (EQ-0001, el de los QR impresos) o por el código de OpForce (TI-0001). */
    public static function porCodigo(string $codigo): ?self
    {
        $codigo = strtoupper(trim($codigo));

        return static::query()->where('INES_CODIGOPTI', $codigo)->first()
            ?? static::query()->whereIn('ACFI_ID', ActivoFicha::query()->select('ACFI_ID')->where('ACFI_CODIGO', $codigo))->first();
    }
}

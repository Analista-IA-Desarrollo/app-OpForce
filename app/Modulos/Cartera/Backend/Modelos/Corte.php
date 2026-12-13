<?php

namespace App\Modulos\Cartera\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Cartera\Backend\Servicios\DatosServicio;

/** Un Excel de cartera subido. Solo uno está activo: el que muestra el dashboard. */
class Corte extends ModelWithSoftDeletes
{
    protected $table = 'FIN_CARTERA_CORTES';

    protected $primaryKey = 'FICC_ID';

    protected $filterKey = 'FICC_ID';

    const CREATED_AT = 'FICC_FECHACREADO';

    const UPDATED_AT = 'FICC_FECHAMODIFICADO';

    const DELETED_AT = 'FICC_FECHAELIMINADO';

    protected $guarded = ['FICC_ID'];

    protected $casts = ['FICC_FECHACORTE' => 'date', 'FICC_ACTIVO' => 'boolean', 'FICC_FILAS' => 'integer'];

    public function documentos()
    {
        return $this->hasMany(Documento::class, 'FICC_ID', 'FICC_ID');
    }

    public static function activo(?string $empresa = null): ?self
    {
        return static::where('FICC_ACTIVO', true)->where('FICC_EMPRESA', $empresa ?: config('cartera.empresa_defecto'))->orderByDesc('FICC_ID')->first();
    }

    /** Datos de la empresa de este corte (config/cartera.php → empresas). */
    public function empresa(): array
    {
        return DatosServicio::empresa($this->FICC_EMPRESA);
    }
}

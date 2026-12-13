<?php

namespace App\Modulos\Tesoreria\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Tipo de archivo que Tesorería puede cargar (p. ej. «Auxiliar contable SAP») y el mapeo de sus columnas. */
class Fuente extends ModelWithSoftDeletes
{
    protected $table = 'FIN_FUENTES';

    protected $primaryKey = 'FIFU_ID';

    protected $filterKey = 'FIFU_ID';

    const CREATED_AT = 'FIFU_FECHACREADO';

    const UPDATED_AT = 'FIFU_FECHAMODIFICADO';

    const DELETED_AT = 'FIFU_FECHAELIMINADO';

    protected $guarded = ['FIFU_ID'];

    protected $casts = ['FIFU_COLUMNAS' => 'array', 'FIFU_ACTIVO' => 'boolean'];

    public static function porClave(string $clave): ?self
    {
        return static::where('FIFU_CLAVE', $clave)->first();
    }

    public function cargas()
    {
        return $this->hasMany(Carga::class, 'FIFU_ID', 'FIFU_ID');
    }
}

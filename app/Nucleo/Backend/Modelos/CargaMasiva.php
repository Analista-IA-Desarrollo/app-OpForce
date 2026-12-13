<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Un Excel subido en Sistema › Cargas masivas. */
class CargaMasiva extends ModelWithSoftDeletes
{
    public static $auditingDisabled = true;

    protected $table = 'CARGAS_MASIVAS';

    protected $primaryKey = 'CAMA_ID';

    const CREATED_AT = 'CAMA_FECHACREADO';

    const UPDATED_AT = 'CAMA_FECHAMODIFICADO';

    const DELETED_AT = 'CAMA_FECHAELIMINADO';

    protected $fillable = ['CAMA_TIPO', 'CAMA_TITULO', 'CAMA_ARCHIVO', 'CAMA_FILAS', 'CAMA_CREADOS', 'CAMA_ACTUALIZADOS', 'CAMA_OMITIDOS', 'CAMA_ERRORES',
        'CAMA_COLUMNAS', 'CAMA_DETALLE', 'CAMA_USUARIONOMBRE'];

    protected $casts = ['CAMA_COLUMNAS' => 'array', 'CAMA_DETALLE' => 'array'];

    public static function rules($id = 0)
    {
        return [];
    }
}

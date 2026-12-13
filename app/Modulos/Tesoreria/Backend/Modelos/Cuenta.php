<?php

namespace App\Modulos\Tesoreria\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Plan de cuentas de Tesorería (antes hoja PARAMETROS): cuenta contable → Grupo 1..4. */
class Cuenta extends ModelWithSoftDeletes
{
    protected $table = 'FIN_CUENTAS';

    protected $primaryKey = 'FICU_ID';

    protected $filterKey = 'FICU_ID';

    const CREATED_AT = 'FICU_FECHACREADO';

    const UPDATED_AT = 'FICU_FECHAMODIFICADO';

    const DELETED_AT = 'FICU_FECHAELIMINADO';

    protected $guarded = ['FICU_ID'];

    protected $casts = ['FICU_ACTIVO' => 'boolean'];

    public static function rules($id = null): array
    {
        return [
            'FICU_CUENTA' => 'required|string|max:20|unique:FIN_CUENTAS,FICU_CUENTA'.($id ? ','.$id.',FICU_ID' : ''),
            'FICU_NOMBRE' => 'nullable|string|max:200',
            'FICU_GRUPO1' => 'nullable|string|max:120',
            'FICU_GRUPO2' => 'nullable|string|max:120',
            'FICU_GRUPO3' => 'nullable|string|max:120',
            'FICU_GRUPO4' => 'nullable|string|max:120',
        ];
    }
}

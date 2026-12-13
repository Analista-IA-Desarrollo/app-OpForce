<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcProducto extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_PRODUCTOS';

    protected $primaryKey = 'PROD_ID';

    protected $filterKey = 'PROD_NOMBRE';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PROD_FECHACREADO';

    const UPDATED_AT = 'PROD_FECHAMODIFICADO';

    const DELETED_AT = 'PROD_FECHAELIMINADO';

    protected $fillable = [
        'PROD_NOMBRE',
        'PROD_DESCRIPCION',
        'PROD_TEMPERATURA_OBJETIVO',
        'PROD_ESTADO',
        'PROD_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'PROD_NOMBRE' => ['required', 'string', 'max:300'],
            'PROD_DESCRIPCION' => ['required', 'string', 'max:300'],
            'PROD_TEMPERATURA_OBJETIVO' => ['nullable', 'numeric'],
            'PROD_ESTADO' => ['required', 'in:ACTIVO,INACTIVO'],
            'PROD_OBSERVACIONES' => ['nullable', 'string', 'max:300'],
        ];

        return $rules;
    }
}

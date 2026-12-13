<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcCargueProducto extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_CARGUES_PRODUCTOS';

    protected $primaryKey = 'CPRO_ID';

    protected $filterKey = 'CPRO_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'CPRO_FECHACREADO';

    const UPDATED_AT = 'CPRO_FECHAMODIFICADO';

    const DELETED_AT = 'CPRO_FECHAELIMINADO';

    protected $fillable = [
        'CARG_ID',
        'PROD_ID',
        'CPRO_CANTIDAD',
        'CPRO_OBSERVACIONES',

    ];

    public function lotes()
    {
        return $this->hasMany(
            CcLote::class,
            'CPRO_ID',
            'CPRO_ID'
        );
    }

    public function cargue()
    {
        return $this->belongsTo(
            CcCargue::class,
            'CARG_ID',
            'CARG_ID'
        );
    }

    public function producto()
    {
        return $this->belongsTo(
            CcProducto::class,
            'PROD_ID',
            'PROD_ID'
        );
    }

    public static function rules($id = 0)
    {
        $rules = [
            'CARG_ID' => ['required', 'numeric'],
            'PROD_ID' => ['required', 'numeric'],
            'CPRO_CANTIDAD' => ['required', 'integer'],
            'CPRO_OBSERVACIONES' => ['nullable', 'string', 'max:300'],
        ];

        return $rules;
    }
}

<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcPlanta extends ModelWithSoftDeletes
{
    use HasFactory;

    protected $table = 'CC_PLANTAS';

    protected $primaryKey = 'PLNT_ID';

    protected $filterKey = 'PLNT_NOMBRE';

    const CREATED_AT = 'PLNT_FECHACREADO';

    const UPDATED_AT = 'PLNT_FECHAMODIFICADO';

    const DELETED_AT = 'PLNT_FECHAELIMINADO';

    protected $fillable = [
        'PLNT_CODIGO',
        'PLNT_NOMBRE',
        'PLNT_ESTADO',
        'PLNT_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'PLNT_CODIGO' => [
                'required',
                'string',
                'max:20',
                static::unique($id, 'PLNT_CODIGO'),
            ],

            'PLNT_NOMBRE' => [
                'required',
                'string',
                'max:100',
                static::unique($id, 'PLNT_NOMBRE'),
            ],

            'PLNT_ESTADO' => [
                'required',
                'in:ACTIVO,INACTIVO',
            ],

            'PLNT_OBSERVACIONES' => [
                'nullable',
                'string',
                'max:300',
            ],
        ];
    }
}

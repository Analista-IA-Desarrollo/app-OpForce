<?php

namespace App\Modulos\Personal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Cargo extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'CARGOS';

    protected $primaryKey = 'CARG_ID';

    protected $filterKey = 'CARG_DESCRIPCION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'CARG_FECHACREADO';

    const UPDATED_AT = 'CARG_FECHAMODIFICADO';

    const DELETED_AT = 'CARG_FECHAELIMINADO';

    protected $fillable = [
        'CARG_DESCRIPCION',
        'CARG_MANEJAPERSONAL',
        'CARG_COLOR',
        'CARG_OBSERVACIONES',
    ];

    protected $noUppercase = [
        'CARG_COLOR',
    ];

    public static function rules($id = 0)
    {
        return [
            'CARG_DESCRIPCION' => ['max:100'],
            'CARG_MANEJAPERSONAL' => ['in:true,false,1,0,ON,OFF'],
            'CARG_COLOR' => ['max:50', 'nullable'],
            'CARG_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function terceros()
    {
        $foreingKey = 'CARG_ID';

        return $this->hasMany(Tercero::class, $foreingKey);
    }
}

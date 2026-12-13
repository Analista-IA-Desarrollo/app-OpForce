<?php

namespace App\Modulos\Personal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Periodo extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'PERIODOS';

    protected $primaryKey = 'PERI_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PERI_FECHACREADO';

    const UPDATED_AT = 'PERI_FECHAMODIFICADO';

    const DELETED_AT = 'PERI_FECHAELIMINADO';

    protected $fillable = [
        'PERI_DESCRIPCION',
        'PERI_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'PERI_DESCRIPCION' => 'required|max:300|'.static::unique($id, 'PERI_DESCRIPCION'),
            'PERI_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function periodosnominas()
    {
        $foreingKey = 'PERI_ID';

        return $this->hasMany(PeriodoNomina::class, $foreingKey);
    }
}

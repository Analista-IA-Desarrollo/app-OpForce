<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;

class Gerencia extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'GERENCIAS';

    protected $primaryKey = 'GERE_ID';

    protected $filterKey = 'GERE_DESCRIPCION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'GERE_FECHACREADO';

    const UPDATED_AT = 'GERE_FECHAMODIFICADO';

    const DELETED_AT = 'GERE_FECHAELIMINADO';

    protected $fillable = [
        'GERE_DESCRIPCION',
        'GERE_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'GERE_DESCRIPCION' => ['required', 'max:100'],
            'GERE_OBSERVACIONES' => ['max:300', 'nullable'],
            'empleadores' => ['array'],
        ];

        return $rules;
    }

    /*
     * Relación EMPLEADORES-GERENCIAS (muchos a muchos).
     */
    public function empleadores()
    {
        $foreingKey = 'GERE_ID';
        $otherKey = 'EMPL_ID';

        return $this->belongsToMany(Empleador::class, 'EMPLEADORES_GERENCIAS', $foreingKey, $otherKey);
    }

    /*
     * Relación users-GERENCIAS (muchos a muchos).
     */
    public function users()
    {
        $foreingKey = 'GERE_ID';
        $otherKey = 'USER_ID';

        return $this->belongsToMany(User::class, 'USUARIOS_GERENCIAS', $foreingKey, $otherKey);
    }
}

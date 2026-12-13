<?php

namespace App\Modulos\Personal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Nucleo\Backend\Modelos\Empleador;

class Grupo extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'GRUPOS';

    protected $primaryKey = 'GRUP_ID';

    protected $filterKey = 'GRUP_DESCRIPCION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'GRUP_FECHACREADO';

    const UPDATED_AT = 'GRUP_FECHAMODIFICADO';

    const DELETED_AT = 'GRUP_FECHAELIMINADO';

    protected $fillable = [
        'GRUP_CODIGO',
        'GRUP_DESCRIPCION',
        'GRUP_COLOR',
        'GRUP_TIPO',
        'GRUP_ESTADO',
        'EMPL_ID',
        'GRUP_OBSERVACIONES',
    ];

    // Constantes para referenciar el grupo - SIN GRUPO ASIGNADO
    const SIN_GRUPO = 58;

    public static function rules($id = 0)
    {
        return [
            'GRUP_CODIGO' => ['required', 'max:300', 'unique:GRUPOS,GRUP_CODIGO,'.$id.',GRUP_ID'],
            'GRUP_DESCRIPCION' => ['required', 'max:300', 'unique:GRUPOS,GRUP_DESCRIPCION,'.$id.',GRUP_ID'],
            'GRUP_COLOR' => ['max:100'],
            'GRUP_TIPO' => ['required', 'max:50'],
            'GRUP_ESTADO' => ['required', 'max:10'],
            'GRUP_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function scopeActivos($query)
    {
        return $query->where('GRUP_ESTADO', '!=', 'INACTIVO');
    }

    /*
     * Relación EMPLEADORES-GRUPOS (muchos a muchos).
     */
    public function empleadores()
    {
        $foreingKey = 'GRUP_ID';
        $otherKey = 'EMPL_ID';

        return $this->belongsToMany(Empleador::class, 'EMPLEADORES_GRUPOS', $foreingKey, $otherKey);
    }
}

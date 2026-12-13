<?php

namespace App\Modulos\Personal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Nucleo\Backend\Modelos\Empleador;

class Turno extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TURNOS';

    protected $primaryKey = 'TURN_ID';

    protected $filterKey = 'TURN_DESCRIPCION';

    // Constantes para referenciar el turno - SIN TURNO ASIGNADO
    const SIN_TURNO = 47;

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TURN_FECHACREADO';

    const UPDATED_AT = 'TURN_FECHAMODIFICADO';

    const DELETED_AT = 'TURN_FECHAELIMINADO';

    protected $fillable = [
        'TURN_DESCRIPCION',
        'TURN_OBSERVACIONES',
        'TURN_CODIGO',
        'TURN_HORAINICIOPI',
        'TURN_HORAFINALPI',
        'TURN_HORAINICIOSI',
        'TURN_HORAFINALSI',
        'TURN_HORAINICIOTI',
        'TURN_HORAFINALTI',
        'TURN_TIPOTURNO',
        'TURN_COLOR',
    ];

    protected $noUppercase = [
        'TURN_COLOR',
    ];

    public static function rules($id = 0)
    {
        return [
            'TURN_DESCRIPCION' => ['required', 'max:300', 'unique:TURNOS,TURN_DESCRIPCION,'.$id.',TURN_ID'],
            'TURN_CODIGO' => ['required', 'max:10'],
            'TURN_HORAINICIOPI' => ['required'],
            'TURN_HORAFINALPI' => ['required'],
            'TURN_CODIGO' => ['required', 'max:10'],
            'TURN_OBSERVACIONES' => ['max:300'],
            'TURN_TIPOTURNO' => ['max:20'],
            'TURN_COLOR' => ['max:50'],
        ];
    }

    /*
     * Relación EMPLEADORES-TURNOS (muchos a muchos).
     */
    public function empleadores()
    {
        $foreingKey = 'TURN_ID';
        $otherKey = 'EMPL_ID';

        return $this->belongsToMany(Empleador::class, 'EMPLEADORES_TURNOS', $foreingKey, $otherKey);
    }
}

<?php

namespace App\Modulos\Personal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class AsistenciaEmpleado extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'ASISTENCIASEMPLEADOS';

    protected $primaryKey = 'ASEM_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ASEM_FECHACREADO';

    const UPDATED_AT = 'ASEM_FECHAMODIFICADO';

    const DELETED_AT = 'ASEM_FECHAELIMINADO';

    protected $fillable = [
        'GRUP_ID',
        'TURN_ID',
        'CONT_ID',
        'PENO_ID',
        'ASEM_FECHA',
        'ASEM_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'GRUP_ID' => ['required'],
            'TURN_ID' => ['required'],
            'CONT_ID' => ['required'],
            'PENO_ID' => ['required'],
            'ASEM_FECHA' => ['required'],
            'ASEM_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function grupo()
    {
        $foreingKey = 'GRUP_ID';

        return $this->belongsTo(Grupo::class, $foreingKey);
    }

    public function turno()
    {
        $foreingKey = 'TURN_ID';

        return $this->belongsTo(Turno::class, $foreingKey);
    }

    public function contrato()
    {
        $foreingKey = 'CONT_ID';

        return $this->belongsTo(Contrato::class, $foreingKey);
    }

    public function periodonomina()
    {
        $foreingKey = 'PENO_ID';

        return $this->belongsTo(PeriodoNomina::class, $foreingKey);
    }
}

<?php

namespace App\Modulos\Mantenimiento\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;

/** Ficha técnica del equipo de mantenimiento (1 a 1 con ACTIVOS_FICHAS). */
class Especificacion extends ModelWithSoftDeletes
{
    protected $table = 'MTTO_ESPECIFICACIONES';

    protected $primaryKey = 'MTES_ID';

    protected $filterKey = 'ACFI_ID';

    const CREATED_AT = 'MTES_FECHACREADO';

    const UPDATED_AT = 'MTES_FECHAMODIFICADO';

    const DELETED_AT = 'MTES_FECHAELIMINADO';

    protected $guarded = ['MTES_ID'];

    protected $casts = ['MTES_DATOS' => 'array', 'MTES_ANIO' => 'integer'];

    /** Columnas propias; lo demás de MTTI_CAMPOS va en MTES_DATOS. */
    public const COLUMNAS = ['placa' => 'MTES_PLACA', 'matricula' => 'MTES_MATRICULA', 'motor_marca' => 'MTES_MOTORMARCA',
        'motor_modelo' => 'MTES_MOTORMODELO', 'motor_serial' => 'MTES_MOTORSERIAL', 'potencia' => 'MTES_POTENCIA',
        'combustible' => 'MTES_COMBUSTIBLE', 'anio' => 'MTES_ANIO'];

    public function equipo()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_ID', 'ACFI_ID');
    }

    /** Valor de una especificación por su clave (columna o MTES_DATOS). */
    public function dato(string $clave)
    {
        $col = static::COLUMNAS[$clave] ?? null;

        return $col ? $this->{$col} : ($this->MTES_DATOS[$clave] ?? null);
    }
}

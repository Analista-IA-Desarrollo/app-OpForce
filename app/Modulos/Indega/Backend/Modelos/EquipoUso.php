<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Uso de un equipo en el turno: a quién se asignó, horómetro al recibir y al entregar, horas y falla reportada.
 */
class EquipoUso extends ModeloIndega
{
    protected $table = 'IDG_EQUIPOS_USOS';

    protected $primaryKey = 'EQUS_ID';

    protected $filterKey = 'EQUI_ID';

    const CREATED_AT = 'EQUS_FECHACREADO';

    const UPDATED_AT = 'EQUS_FECHAMODIFICADO';

    const DELETED_AT = 'EQUS_FECHAELIMINADO';

    protected $fillable = ['EQUI_ID', 'PERS_ID', 'EQUS_INICIO', 'EQUS_FIN', 'EQUS_HOROMETROINICIO', 'EQUS_HOROMETROFIN', 'EQUS_HORAS', 'EQUS_FALLA',
        'EQUS_FALLAAT', 'EQUS_OT', 'EQUS_ASIGNADOPOR'];

    protected $casts = [
        'EQUS_INICIO' => 'datetime',
        'EQUS_FIN' => 'datetime',
        'EQUS_HOROMETROINICIO' => 'float',
        'EQUS_HOROMETROFIN' => 'float',
        'EQUS_HORAS' => 'float',
        'EQUS_FALLAAT' => 'datetime',
    ];

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipo::class, 'EQUI_ID', 'EQUI_ID');
    }

    public function persona(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'PERS_ID', 'PERS_ID');
    }
}

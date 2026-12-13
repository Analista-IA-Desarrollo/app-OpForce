<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;

/** Mensaje, nota interna o cambio de estado de una solicitud TIC. */
class Nota extends ModelWithSoftDeletes
{
    protected $table = 'TIC_SOLICITUDES_NOTAS';

    protected $primaryKey = 'TISN_ID';

    protected $filterKey = 'TISN_ID';

    const CREATED_AT = 'TISN_FECHACREADO';

    const UPDATED_AT = 'TISN_FECHAMODIFICADO';

    const DELETED_AT = 'TISN_FECHAELIMINADO';

    protected $guarded = ['TISN_ID'];

    protected $casts = ['TISN_FECHACREADO' => 'datetime'];

    /** Eventos que antes se reconocían por el texto (Plataforma TI): «Reabierto:», «Solución:», «Cierre automático:», «Asignación automática a». */
    public const EVENTOS = ['reapertura', 'solucion', 'cierre-auto', 'asignacion-auto'];

    public function solicitud()
    {
        return $this->belongsTo(Solicitud::class, 'TISO_ID', 'TISO_ID');
    }

    public function autor()
    {
        return $this->belongsTo(User::class, 'USER_ID', 'id');
    }
}

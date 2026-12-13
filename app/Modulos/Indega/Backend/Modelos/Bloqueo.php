<?php

namespace App\Modulos\Indega\Backend\Modelos;

/**
 * Bloqueo de un SKU, un marbete o un camión (calidad, retiro, comercial). Mientras BLOQ_HASTA es null
 * lo bloqueado no entra a la cola, no se puede armar y el camión no puede salir.
 */
class Bloqueo extends ModeloIndega
{
    protected $table = 'IDG_BLOQUEOS';

    protected $primaryKey = 'BLOQ_ID';

    protected $filterKey = 'BLOQ_VALOR';

    const CREATED_AT = 'BLOQ_FECHACREADO';

    const UPDATED_AT = 'BLOQ_FECHAMODIFICADO';

    const DELETED_AT = 'BLOQ_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'BLOQ_TIPO', 'BLOQ_VALOR', 'BLOQ_ETIQUETA', 'BLOQ_CATEGORIA', 'BLOQ_MOTIVO', 'BLOQ_DESDE', 'BLOQ_HASTA', 'BLOQ_POR',
        'BLOQ_LEVANTADOPOR', 'BLOQ_NOTALEVANTE'];

    protected $casts = [
        'BLOQ_DESDE' => 'datetime',
        'BLOQ_HASTA' => 'datetime',
    ];
}

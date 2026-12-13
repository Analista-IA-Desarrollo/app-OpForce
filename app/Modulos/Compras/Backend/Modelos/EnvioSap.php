<?php

namespace App\Modulos\Compras\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Envío de una orden de compra a SAP. */
class EnvioSap extends ModelWithSoftDeletes
{
    protected $table = 'CMP_SAP_ENVIOS';

    protected $primaryKey = 'SAPE_ID';

    protected $filterKey = 'SAPE_ID';

    const CREATED_AT = 'SAPE_FECHACREADO';

    const UPDATED_AT = 'SAPE_FECHAMODIFICADO';

    const DELETED_AT = 'SAPE_FECHAELIMINADO';

    protected $guarded = ['SAPE_ID'];

    protected $casts = ['SAPE_DOCUMENTO' => 'array', 'SAPE_RESPUESTA' => 'array', 'SAPE_FECHAENVIADO' => 'datetime'];

    public const ESTADOS = [
        'pendiente' => ['Pendiente', 'warn', 'fas fa-hourglass-half'],
        'enviando' => ['Enviando', 'info', 'fas fa-spinner'],
        'enviado' => ['En SAP', 'ok', 'fas fa-circle-check'],
        'error' => ['Con error', 'crit', 'fas fa-triangle-exclamation'],
    ];

    public function orden()
    {
        return $this->belongsTo(Orden::class, 'OCOM_ID', 'OCOM_ID');
    }
}

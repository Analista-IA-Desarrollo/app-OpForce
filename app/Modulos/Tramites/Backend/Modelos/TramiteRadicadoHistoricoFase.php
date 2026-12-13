<?php

namespace App\Modulos\Tramites\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class TramiteRadicadoHistoricoFase extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TRAMITESRADICADOS_HISTORICOFASES';

    protected $primaryKey = 'TRHF_ID';

    protected $filterKey = null;

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TRHF_FECHACREADO';

    const UPDATED_AT = 'TRHF_FECHAMODIFICADO';

    const DELETED_AT = 'TRHF_FECHAELIMINADO';

    protected $fillable = [
        'TRRA_ID',
        'TRFA_ID',
    ];

    public static function rules($id = 0)
    {
        return [
            'TRRA_ID' => 'required',
            'TRFA_ID' => 'required',
        ];
    }

    public function tramiteradicado()
    {
        $foreingKey = 'TRRA_ID';

        return $this->belongsTo(TramiteRadicado::class, $foreingKey);
    }

    public function tramitefase()
    {
        $foreingKey = 'TRFA_ID';

        return $this->belongsTo(TramiteFase::class, $foreingKey);
    }
}

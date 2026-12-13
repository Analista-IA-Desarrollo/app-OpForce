<?php

namespace App\Modulos\Tramites\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Personal\Backend\Modelos\Tercero;

class TramiteAutorizador extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TRAMITESAUTORIZADORES';

    protected $primaryKey = 'TRAU_ID';

    protected $filterKey = 'TRAU_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TRAU_FECHACREADO';

    const UPDATED_AT = 'TRAU_FECHAMODIFICADO';

    const DELETED_AT = 'TRAU_FECHAELIMINADO';

    protected $fillable = [
        'TRFA_ID',
        'TERC_ID',
        'TRAU_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'TRFA_ID' => ['numeric', 'required'],
            'TERC_ID' => ['numeric', 'required'],
            'TRAU_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function tramitefase()
    {
        $foreingKey = 'TRFA_ID';

        return $this->belongsTo(TramiteFase::class, $foreingKey);
    }

    public function tercero()
    {
        $foreingKey = 'TERC_ID';

        return $this->belongsTo(Tercero::class, $foreingKey);
    }
}

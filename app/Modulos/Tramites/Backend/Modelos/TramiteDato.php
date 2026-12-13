<?php

namespace App\Modulos\Tramites\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class TramiteDato extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TRAMITESDATOS';

    protected $primaryKey = 'TRDA_ID';

    protected $filterKey = 'TRDA_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TRDA_FECHACREADO';

    const UPDATED_AT = 'TRDA_FECHAMODIFICADO';

    const DELETED_AT = 'TRDA_FECHAELIMINADO';

    protected $fillable = [
        'TRAM_ID',
        'TRRA_ID',
        'TRFA_ID',
        'TRCA_ID',
        'TRDA_VALOR',
    ];

    public static function rules($id = 0)
    {
        return [
            'TRAM_ID' => ['numeric', 'required'],
            'TRRA_ID' => ['numeric', 'required'],
            'TRFA_ID' => ['numeric', 'required'],
            'TRCA_ID' => ['numeric', 'required'],
            'TRDA_VALOR' => ['max:1000', 'required'],
        ];
    }

    public function tramite()
    {
        $foreingKey = 'TRAM_ID';

        return $this->belongsTo(Tramite::class, $foreingKey);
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

    public function tramitecampo()
    {
        $foreingKey = 'TRCA_ID';

        return $this->belongsTo(TramiteCampo::class, $foreingKey);
    }
}

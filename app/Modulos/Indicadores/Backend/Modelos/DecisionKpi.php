<?php

namespace App\Modulos\Indicadores\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/**
 * Decisión tomada desde el Cuadro de mando: acción, responsable y plazo, con el valor del indicador al decidir y al
 * cerrar (ciclo PDCA). Reglas en Servicios/Metas/ReglasMetas y TableroMetasServicio.
 */
class DecisionKpi extends ModelWithSoftDeletes
{
    protected $table = 'IND_DECISIONES';

    protected $primaryKey = 'DEKP_ID';

    const CREATED_AT = 'DEKP_FECHACREADO';

    const UPDATED_AT = 'DEKP_FECHAMODIFICADO';

    const DELETED_AT = 'DEKP_FECHAELIMINADO';

    const ESTADOS = ['abierta', 'cumplida', 'descartada'];

    protected $fillable = ['DEKP_KPI', 'DEKP_AREA', 'DEKP_PERSPECTIVA', 'DEKP_NIVEL', 'DEKP_INDICADOR', 'DEKP_VALOR', 'DEKP_META', 'DEKP_PERIODO',
        'DEKP_ACCION', 'DEKP_RESPONSABLE', 'DEKP_PLAZO', 'DEKP_ESTADO', 'DEKP_RESULTADO', 'DEKP_VALORCIERRE', 'DEKP_DECIDIDOPOR', 'DEKP_CERRADOPOR',
        'DEKP_CERRADOAT'];

    protected $casts = ['DEKP_VALOR' => 'float', 'DEKP_VALORCIERRE' => 'float', 'DEKP_PLAZO' => 'date', 'DEKP_CERRADOAT' => 'datetime',
        'DEKP_FECHACREADO' => 'datetime'];

    public static function rules($id = 0)
    {
        return [];
    }
}

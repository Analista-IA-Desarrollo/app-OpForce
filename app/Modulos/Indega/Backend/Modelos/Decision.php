<?php

namespace App\Modulos\Indega\Backend\Modelos;

/**
 * Decisión tomada desde el tablero de indicadores: acción, responsable y plazo, con el valor del indicador al decidir
 * y al cerrar. Reglas en Servicios/Analisis/ReglasDecision y DecisionesServicio.
 */
class Decision extends ModeloIndega
{
    protected $table = 'IDG_DECISIONES';

    protected $primaryKey = 'DECI_ID';

    const CREATED_AT = 'DECI_FECHACREADO';

    const UPDATED_AT = 'DECI_FECHAMODIFICADO';

    const DELETED_AT = 'DECI_FECHAELIMINADO';

    const ESTADOS = ['abierta', 'cumplida', 'descartada'];

    const NIVELES = ['turno' => 'Turno', 'dia' => 'Día', 'semana' => 'Semana'];

    protected $fillable = ['BODE_ID', 'DECI_KPI', 'DECI_EJE', 'DECI_NIVEL', 'DECI_INDICADOR', 'DECI_VALOR', 'DECI_META', 'DECI_PERIODO', 'DECI_ACCION',
        'DECI_RESPONSABLE', 'DECI_PLAZO', 'DECI_ESTADO', 'DECI_RESULTADO', 'DECI_VALORCIERRE', 'DECI_DECIDIDOPOR', 'DECI_CERRADOPOR', 'DECI_CERRADOAT'];

    protected $casts = ['DECI_VALOR' => 'float', 'DECI_VALORCIERRE' => 'float', 'DECI_PLAZO' => 'date', 'DECI_CERRADOAT' => 'datetime'];
}

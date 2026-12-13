<?php

namespace App\Modulos\Indega\Backend\Modelos;

/**
 * Movimiento de envases retornables (salida con el manifiesto, retorno al descargar o ajuste).
 * Saldo por ruta, cliente y tipo = salidas − retornos ± ajustes.
 */
class MovimientoEnvase extends ModeloIndega
{
    protected $table = 'IDG_ENVASES';

    protected $primaryKey = 'ENVA_ID';

    protected $filterKey = 'ENVA_ENVASE';

    const CREATED_AT = 'ENVA_FECHACREADO';

    const UPDATED_AT = 'ENVA_FECHAMODIFICADO';

    const DELETED_AT = 'ENVA_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'ENVA_MOVIMIENTO', 'ENVA_ENVASE', 'ENVA_CLIENTE', 'ENVA_RUTA', 'ENVA_CANTIDAD', 'MANI_ID', 'CITA_ID', 'ENVA_FECHA',
        'ENVA_NOTA', 'ENVA_POR'];

    protected $casts = [
        'ENVA_FECHA' => 'datetime',
        'ENVA_CANTIDAD' => 'integer',
    ];
}

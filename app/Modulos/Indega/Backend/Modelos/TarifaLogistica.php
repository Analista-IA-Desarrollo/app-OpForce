<?php

namespace App\Modulos\Indega\Backend\Modelos;

/**
 * Tarifa de un servicio logístico (caja movida, pallet armado, kit, cargue, hora extra) para un cliente, con vigencia.
 */
class TarifaLogistica extends ModeloIndega
{
    protected $table = 'IDG_TARIFAS';

    protected $primaryKey = 'IDTA_ID';

    protected $filterKey = 'IDTA_CLIENTE';

    const CREATED_AT = 'IDTA_FECHACREADO';

    const UPDATED_AT = 'IDTA_FECHAMODIFICADO';

    const DELETED_AT = 'IDTA_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'CLIE_ID', 'IDTA_CLIENTE', 'IDTA_SERVICIO', 'IDTA_VALOR', 'IDTA_DESDE', 'IDTA_HASTA', 'IDTA_NOTA'];

    protected $casts = [
        'IDTA_VALOR' => 'float',
        'IDTA_DESDE' => 'date',
        'IDTA_HASTA' => 'date',
    ];
}

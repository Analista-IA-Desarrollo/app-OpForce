<?php

namespace App\Modulos\Facturacion\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/**
 * Un servicio de otro módulo (hoy la bodega de Indega) cobrado en una prefactura: un día, un servicio, un sitio.
 * Lo crea ServiciosPrefacturaServicio::ligar al crear la prefactura; se borra (lógico) al anularla o rechazarla.
 */
class PrefacturaLinea extends ModelWithSoftDeletes
{
    protected $table = 'PREFACTURAS_LINEAS';

    protected $primaryKey = 'PRLI_ID';

    protected $filterKey = 'PRLI_ID';

    const CREATED_AT = 'PRLI_FECHACREADO';

    const UPDATED_AT = 'PRLI_FECHAMODIFICADO';

    const DELETED_AT = 'PRLI_FECHAELIMINADO';

    protected $fillable = ['PRFA_ID', 'CLIE_ID', 'PRLI_FUENTE', 'PRLI_REFERENCIA', 'PRLI_REFERENCIATEXTO', 'PRLI_FECHA', 'PRLI_SERVICIO',
        'PRLI_DESCRIPCION', 'PRLI_UNIDAD', 'PRLI_CANTIDAD', 'PRLI_TARIFA', 'PRLI_VALOR'];

    protected $casts = [
        'PRLI_FECHA' => 'date:Y-m-d',
        'PRLI_CANTIDAD' => 'float',
        'PRLI_TARIFA' => 'float',
        'PRLI_VALOR' => 'float',
    ];

    public function prefactura()
    {
        return $this->belongsTo(Prefactura::class, 'PRFA_ID');
    }
}

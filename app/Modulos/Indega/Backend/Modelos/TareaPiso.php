<?php

namespace App\Modulos\Indega\Backend\Modelos;

/**
 * Tarea que un rol le deja a otro en el piso (hoy: reubicar producto). La crean el contador o la clasificación de
 * una devolución; la cumplen el patinador o el montacarguista. Reglas en Servicios/Inventario/TareasPisoServicio.
 */
class TareaPiso extends ModeloIndega
{
    protected $table = 'IDG_TAREAS_PISO';

    protected $primaryKey = 'TAPI_ID';

    const CREATED_AT = 'TAPI_FECHACREADO';

    const UPDATED_AT = 'TAPI_FECHAMODIFICADO';

    const DELETED_AT = 'TAPI_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'TAPI_TIPO', 'TAPI_ORIGEN', 'TAPI_REF', 'TAPI_PARA', 'TAPI_SKU', 'TAPI_LOTE', 'TAPI_CANTIDAD', 'TAPI_DESDE',
        'TAPI_HACIA', 'TAPI_MUEVE', 'TAPI_ESTADO', 'TAPI_NOTA', 'TAPI_PEDIDOPOR', 'TAPI_HECHA', 'TAPI_CERRADOPOR', 'TAPI_CERRADOAT', 'KARD_ID', 'COCI_ID'];

    protected $casts = ['TAPI_CANTIDAD' => 'integer', 'TAPI_HECHA' => 'integer', 'TAPI_MUEVE' => 'boolean', 'TAPI_CERRADOAT' => 'datetime'];
}

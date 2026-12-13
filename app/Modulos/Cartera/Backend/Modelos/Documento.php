<?php

namespace App\Modulos\Cartera\Backend\Modelos;

use Illuminate\Database\Eloquent\Model;

/** Una fila de la hoja «Cartera»: factura, nota crédito o comprobante de un cliente. */
class Documento extends Model
{
    protected $table = 'FIN_CARTERA_DOCS';

    protected $primaryKey = 'FICD_ID';

    public $timestamps = false;

    protected $guarded = ['FICD_ID'];

    protected $casts = ['FICD_FCONTAB' => 'date', 'FICD_FVENC' => 'date'];
}

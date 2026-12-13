<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de un conteo cíclico: ubicación + SKU + lote. Se cuenta a ciegas; si no cuadra se cuenta otra vez y, si
 * sigue sin cuadrar, espera aprobación. Al aprobarla se registra un ajuste del kardex (KARD_ID); el stock no se
 * toca aquí. Reglas en Servicios/Inventario/ReglasConteo.
 */
class Conteo extends ModeloIndega
{
    protected $table = 'IDG_CONTEOS';

    protected $primaryKey = 'COCI_ID';

    const CREATED_AT = 'COCI_FECHACREADO';

    const UPDATED_AT = 'COCI_FECHAMODIFICADO';

    const DELETED_AT = 'COCI_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'UBIC_ID', 'COCI_UBICACION', 'COCI_SKU', 'COCI_LOTE', 'COCI_FECHA', 'COCI_ORIGEN', 'COCI_CLASE', 'COCI_ESTADO',
        'COCI_CONTEO1', 'COCI_DIF1', 'COCI_CONTEO2', 'COCI_SISTEMA', 'COCI_COMPROMETIDO', 'COCI_DIFERENCIA', 'COCI_CONTADOPOR', 'COCI_CONTADOAT',
        'COCI_RECONTADOPOR', 'COCI_RECONTADOAT', 'COCI_CERRADOPOR', 'COCI_CERRADOAT', 'COCI_NOTA', 'KARD_ID'];

    protected $casts = ['COCI_CONTEO1' => 'integer', 'COCI_DIF1' => 'integer', 'COCI_CONTEO2' => 'integer', 'COCI_SISTEMA' => 'integer',
        'COCI_COMPROMETIDO' => 'integer', 'COCI_DIFERENCIA' => 'integer', 'COCI_CONTADOAT' => 'datetime', 'COCI_RECONTADOAT' => 'datetime',
        'COCI_CERRADOAT' => 'datetime'];

    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class, 'UBIC_ID', 'UBIC_ID');
    }

    /** Unidades contadas al final (el segundo conteo si lo hubo). */
    public function contado(): ?int
    {
        return $this->COCI_CONTEO2 ?? $this->COCI_CONTEO1;
    }
}

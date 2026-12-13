<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Devolución que vuelve en el camión: cliente, SKU, cantidad y motivo; el supervisor la clasifica.
 * Si es error de despacho se liga al marbete y a su armador (cuenta en calidad). Inventario: entra a DEVOLUCION y, clasificada, va a su familia (apta) o a AVERIAS (MarbetesInventarioServicio).
 */
class Devolucion extends ModeloIndega
{
    protected $table = 'IDG_DEVOLUCIONES';

    protected $primaryKey = 'DEVO_ID';

    protected $filterKey = 'DEVO_SKU';

    const CREATED_AT = 'DEVO_FECHACREADO';

    const UPDATED_AT = 'DEVO_FECHAMODIFICADO';

    const DELETED_AT = 'DEVO_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'CITA_ID', 'MANI_ID', 'MARB_ID', 'PERS_ID', 'DEVO_RUTA', 'DEVO_CAMION', 'DEVO_CLIENTE', 'DEVO_SKU', 'DEVO_DESCRIPCION',
        'DEVO_CANTIDAD', 'DEVO_MOTIVO', 'DEVO_CLASIFICACION', 'DEVO_CLASIFICADOPOR', 'DEVO_CLASIFICADOAT', 'DEVO_REPORTADOAT',
        'DEVO_FECHA', 'DEVO_NOTA'];

    protected $casts = [
        'DEVO_CLASIFICADOAT' => 'datetime',
        'DEVO_REPORTADOAT' => 'datetime',
        'DEVO_FECHA' => 'datetime',
    ];

    public function marbete(): BelongsTo
    {
        return $this->belongsTo(Marbete::class, 'MARB_ID', 'MARB_ID');
    }
}

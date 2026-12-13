<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ubicación del WMS (WMS-FASE1 §2.2): una posición física de la bodega con código AREA-PASILLO-NIVEL-POSICION
 * y QR «UBI:<código>» (el prefijo la distingue del QR de familia que escanea el armador).
 */
class Ubicacion extends ModeloIndega
{
    protected $table = 'IDG_UBICACIONES';

    protected $primaryKey = 'UBIC_ID';

    const CREATED_AT = 'UBIC_FECHACREADO';

    const UPDATED_AT = 'UBIC_FECHAMODIFICADO';

    const DELETED_AT = 'UBIC_FECHAELIMINADO';

    const TIPOS = ['picking' => 'Picking', 'reserva' => 'Reserva', 'piso' => 'Piso', 'recepcion' => 'Recepción', 'despacho' => 'Despacho', 'averias' => 'Averías'];

    const ESTADOS = ['activa', 'bloqueada', 'inactiva'];

    protected $fillable = ['BODE_ID', 'UBIC_CODIGO', 'UBIC_AREA', 'UBIC_PASILLO', 'UBIC_NIVEL', 'UBIC_POSICION', 'UBIC_TIPO', 'UBIC_ESTADO',
        'UBIC_CAPACIDAD', 'UBIC_SKUFIJO', 'FAMI_ID'];

    protected $casts = ['UBIC_CAPACIDAD' => 'integer'];

    public function familia(): BelongsTo
    {
        return $this->belongsTo(Familia::class, 'FAMI_ID', 'FAMI_ID');
    }

    public function paraVista(): array
    {
        return [
            'id' => $this->UBIC_ID,
            'codigo' => $this->UBIC_CODIGO,
            'area' => $this->UBIC_AREA,
            'pasillo' => $this->UBIC_PASILLO,
            'nivel' => $this->UBIC_NIVEL,
            'posicion' => $this->UBIC_POSICION,
            'tipo' => $this->UBIC_TIPO,
            'estado' => $this->UBIC_ESTADO,
            'capacidad' => $this->UBIC_CAPACIDAD,
            'skuFijo' => $this->UBIC_SKUFIJO,
            'familiaId' => $this->FAMI_ID,
            'familia' => $this->relationLoaded('familia') ? $this->familia?->FAMI_CODIGO : null,
        ];
    }
}

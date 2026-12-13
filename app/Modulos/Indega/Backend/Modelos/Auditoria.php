<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Auditoría de un pallet armado (muestra elegida al terminar el marbete): OK o los errores encontrados.
 * Un pallet con error no deja cerrar el manifiesto hasta corregirlo y cuenta en la calidad del armador.
 */
class Auditoria extends ModeloIndega
{
    protected $table = 'IDG_AUDITORIAS';

    protected $primaryKey = 'AUDI_ID';

    protected $filterKey = 'MARB_ID';

    const CREATED_AT = 'AUDI_FECHACREADO';

    const UPDATED_AT = 'AUDI_FECHAMODIFICADO';

    const DELETED_AT = 'AUDI_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'MARB_ID', 'PERS_ID', 'AUDI_AUDITOR', 'AUDI_AUDITORNOMBRE', 'AUDI_RESULTADO', 'AUDI_ERRORES', 'AUDI_NOTA',
        'AUDI_FECHA', 'AUDI_CORREGIDOAT', 'AUDI_CORREGIDOPOR'];

    protected $casts = [
        'AUDI_ERRORES' => 'array',
        'AUDI_FECHA' => 'datetime',
        'AUDI_CORREGIDOAT' => 'datetime',
    ];

    public function marbete(): BelongsTo
    {
        return $this->belongsTo(Marbete::class, 'MARB_ID', 'MARB_ID');
    }
}

<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Equipo que trabaja en la bodega (montacargas, patinador, batería). El equipo es la ficha de Mantenimiento
 * (ACFI_ID): su nombre, su tipo, su plan, sus lecturas y su estado viven allá. Aquí solo la placa con que lo
 * conoce el piso, su uso en la bodega (EQUI_TIPO) y quién lo usa en el turno.
 */
class Equipo extends ModeloIndega
{
    protected $table = 'IDG_EQUIPOS';

    protected $primaryKey = 'EQUI_ID';

    protected $filterKey = 'EQUI_CODIGO';

    const CREATED_AT = 'EQUI_FECHACREADO';

    const UPDATED_AT = 'EQUI_FECHAMODIFICADO';

    const DELETED_AT = 'EQUI_FECHAELIMINADO';

    protected $fillable = ['BODE_ID', 'EQUI_CODIGO', 'EQUI_TIPO', 'ACFI_ID', 'EQUI_ACTIVO'];

    protected $casts = [
        'EQUI_ACTIVO' => 'boolean',
    ];

    public function bodega(): BelongsTo
    {
        return $this->belongsTo(Bodega::class, 'BODE_ID', 'BODE_ID');
    }

    public function usos(): HasMany
    {
        return $this->hasMany(EquipoUso::class, 'EQUI_ID', 'EQUI_ID');
    }

    /** Uso abierto (asignado ahora), si lo hay. */
    public function usoAbierto(): ?EquipoUso
    {
        return $this->usos()->whereNull('EQUS_FIN')->latest('EQUS_INICIO')->first();
    }
}

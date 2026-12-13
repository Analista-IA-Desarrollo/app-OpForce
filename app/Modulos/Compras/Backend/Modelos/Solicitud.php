<?php

namespace App\Modulos\Compras\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Compras\Backend\Servicios\ComprasServicio;
use App\Nucleo\Backend\Modelos\Empleador;

class Solicitud extends ModelWithSoftDeletes
{
    protected $table = 'CMP_SOLICITUDES';

    protected $primaryKey = 'SOLI_ID';

    protected $filterKey = 'SOLI_ID';

    const CREATED_AT = 'SOLI_FECHACREADO';

    const UPDATED_AT = 'SOLI_FECHAMODIFICADO';

    const DELETED_AT = 'SOLI_FECHAELIMINADO';

    protected $guarded = ['SOLI_ID'];

    protected $casts = ['SOLI_ARCHIVADO' => 'boolean', 'SOLI_COMPRADIRECTA' => 'boolean', 'SOLI_FECHAREQUERIDA' => 'date', 'SOLI_FECHAARCHIVADO' => 'datetime', 'SOLI_FECHACREADO' => 'datetime', 'SOLI_FECHAMODIFICADO' => 'datetime'];

    public function items()
    {
        return $this->hasMany(Item::class, 'SOLI_ID', 'SOLI_ID')->orderBy('SITE_ID');
    }

    public function notas()
    {
        return $this->hasMany(Nota::class, 'SOLI_ID', 'SOLI_ID')->orderByDesc('NOTA_FECHACREADO');
    }

    public function archivos()
    {
        return $this->hasMany(Archivo::class, 'SOLI_ID', 'SOLI_ID');
    }

    public function empresa()
    {
        return $this->belongsTo(Empleador::class, 'EMPL_ID', 'EMPL_ID');
    }

    public function getCodigoAttribute(): string
    {
        return 'SOL-'.str_pad((string) $this->SOLI_NUMERO, 4, '0', STR_PAD_LEFT);
    }

    /** Etapa derivada de los ítems: pendiente | armando | en_pedido | finalizada | cancelada */
    public function getEtapaAttribute(): string
    {
        return ComprasServicio::etapa($this);
    }

    public function valor(): float
    {
        return (float) $this->items->sum(fn ($i) => $i->SITE_CANTIDAD * $i->precioEstimado());
    }
}

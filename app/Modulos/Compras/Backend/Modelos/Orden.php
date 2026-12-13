<?php

namespace App\Modulos\Compras\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Orden extends ModelWithSoftDeletes
{
    protected $table = 'CMP_ORDENES';

    protected $primaryKey = 'OCOM_ID';

    protected $filterKey = 'OCOM_ID';

    const CREATED_AT = 'OCOM_FECHACREADO';

    const UPDATED_AT = 'OCOM_FECHAMODIFICADO';

    const DELETED_AT = 'OCOM_FECHAELIMINADO';

    protected $guarded = ['OCOM_ID'];

    protected $casts = ['OCOM_VALOR' => 'float'];

    public function items()
    {
        return $this->hasMany(Item::class, 'OCOM_ID', 'OCOM_ID');
    }

    public function envioSap()
    {
        return $this->hasOne(EnvioSap::class, 'OCOM_ID', 'OCOM_ID');
    }

    public function getCodigoAttribute(): string
    {
        return 'OC-'.str_pad((string) $this->OCOM_NUMERO, 4, '0', STR_PAD_LEFT);
    }
}

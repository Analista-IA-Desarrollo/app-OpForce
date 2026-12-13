<?php

namespace App\Modulos\Informes\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Cartera\Backend\Servicios\DatosServicio;

/** Informe gerencial de estados financieros de una empresa en un periodo. */
class Informe extends ModelWithSoftDeletes
{
    protected $table = 'FIN_INFORMES';

    protected $primaryKey = 'FIIN_ID';

    protected $filterKey = 'FIIN_ID';

    const CREATED_AT = 'FIIN_FECHACREADO';

    const UPDATED_AT = 'FIIN_FECHAMODIFICADO';

    const DELETED_AT = 'FIIN_FECHAELIMINADO';

    protected $guarded = ['FIIN_ID'];

    protected $casts = ['FIIN_DATOS' => 'array', 'FIIN_PERIODO' => 'date'];

    public function empresa(): array
    {
        return DatosServicio::empresa($this->FIIN_EMPRESA);
    }
}

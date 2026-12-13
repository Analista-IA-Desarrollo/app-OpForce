<?php

namespace App\Modulos\Cartera\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/** Estado de pago y observación de un documento (por referencia; se conserva entre cortes). */
class Estado extends ModelWithSoftDeletes
{
    public const FACTURAS = ['PENDIENTE' => 'Pendiente', 'PAGADO' => 'Pagado', 'PARCIAL' => 'Pago parcial', 'NC' => 'NC aplicada'];

    public const NOTAS = ['PENDIENTE' => 'Pendiente', 'DESCONTADO' => 'Descontada', 'PARCIAL' => 'Desc. parcial', 'ANULADO' => 'Anulada'];

    protected $table = 'FIN_CARTERA_ESTADOS';

    protected $primaryKey = 'FICE_ID';

    protected $filterKey = 'FICE_ID';

    const CREATED_AT = 'FICE_FECHACREADO';

    const UPDATED_AT = 'FICE_FECHAMODIFICADO';

    const DELETED_AT = 'FICE_FECHAELIMINADO';

    protected $guarded = ['FICE_ID'];
}

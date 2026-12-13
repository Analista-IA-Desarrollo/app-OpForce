<?php

namespace App\Modulos\Inventario\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class ProductoCategoria extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'PRODUCTOS_CATEGORIAS';

    protected $primaryKey = 'PRCA_ID';

    protected $filterKey = 'PRCA_DESCRIPCION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PRCA_FECHACREADO';

    const UPDATED_AT = 'PRCA_FECHAMODIFICADO';

    const DELETED_AT = 'PRCA_FECHAELIMINADO';

    protected $fillable = [
        'PRCA_DESCRIPCION',
        'PRCA_ICON',
        'PRCA_COLOR',
        'PRCA_SINSTOCK',
        'PRCA_OBSERVACIONES',
        'PRCA_PERMITESALIDAS',
    ];

    protected $noUppercase = [
        'PRCA_ICON',
        'PRCA_COLOR',
    ];

    public static function rules($id = 0)
    {
        return [
            'PRCA_DESCRIPCION' => 'required|max:50|'.static::unique($id, 'PRCA_DESCRIPCION'),
            'PRCA_ICON' => ['required'],
            'PRCA_COLOR' => ['max:50', 'nullable'],
            'PRCA_SINSTOCK' => ['nullable'],
            'PRCA_OBSERVACIONES' => ['max:300', 'nullable'],
            'PRCA_PERMITESALIDAS' => ['nullable'],
        ];
    }

    public function productos()
    {
        $foreingKey = 'PRCA_ID';

        return $this->hasMany(Producto::class, $foreingKey);
    }
}

<?php

namespace App\Modulos\Inventario\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Producto extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'PRODUCTOS';

    protected $primaryKey = 'PROD_ID';

    protected $filterKey = 'PROD_CODIGOSAP';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PROD_FECHACREADO';

    const UPDATED_AT = 'PROD_FECHAMODIFICADO';

    const DELETED_AT = 'PROD_FECHAELIMINADO';

    protected $noUppercase = ['PROD_IMAGEN'];

    // protected $appends = ['total_stock',];

    protected $fillable = [
        'PROD_DESCRIPCION',
        'PROD_ESTADO',
        'PROD_PRECIO',
        'PROD_IMAGEN',
        'PRCA_ID',
        'PROD_OBSERVACIONES',
        'PROD_CODIGOSAP',
    ];

    public static function rules($id = 0)
    {
        return [
            'PROD_DESCRIPCION' => 'required|max:300|'.static::unique($id, 'PROD_DESCRIPCION'),
            'PROD_ESTADO' => ['required'],
            'PROD_PRECIO' => ['numeric', 'required'],
            'PROD_IMAGEN' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5024'],
            'PRCA_ID' => ['numeric', 'required'],
            'PROD_OBSERVACIONES' => ['max:300', 'nullable'],
            'PROD_CODIGOSAP' => 'required|max:50|'.static::unique($id, 'PROD_CODIGOSAP'),
        ];
    }

    public function inventarios()
    {
        $foreingKey = 'PROD_ID';

        return $this->hasMany(Inventario::class, $foreingKey);
    }

    public function salidas()
    {
        $foreingKey = 'PROD_ID';

        return $this->hasMany(Salida::class, $foreingKey);
    }

    public function categoria()
    {
        $foreingKey = 'PRCA_ID';

        return $this->belongsTo(ProductoCategoria::class, $foreingKey);
    }
}

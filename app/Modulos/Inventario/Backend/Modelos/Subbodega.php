<?php

namespace App\Modulos\Inventario\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class Subbodega extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'SUBBODEGAS';

    protected $primaryKey = 'SUBB_ID';

    protected $filterKey = 'SUBB_NOMBRE';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'SUBB_FECHACREADO';

    const UPDATED_AT = 'SUBB_FECHAMODIFICADO';

    const DELETED_AT = 'SUBB_FECHAELIMINADO';

    protected $noUppercase = ['SUBB_IMAGEN'];

    // protected $appends = ['total_stock',];

    protected $fillable = [
        'SUBB_NOMBRE',
        'BODE_ID',
        'SUBB_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'SUBB_NOMBRE' => 'required|max:300|'.static::unique($id, 'SUBB_NOMBRE'),
            'BODE_ID' => ['numeric', 'required'],
            'SUBB_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function bodega()
    {
        $foreingKey = 'BODE_ID';

        return $this->belongsTo(Bodega::class, $foreingKey);
    }

    public function salidas()
    {
        $foreingKey = 'SUBB_ID';

        return $this->hasMany(Salida::class, $foreingKey);
    }
}

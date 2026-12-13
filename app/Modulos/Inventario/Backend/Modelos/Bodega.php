<?php

namespace App\Modulos\Inventario\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Nucleo\Backend\Modelos\Empleador;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Bodega extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'BODEGAS';

    protected $primaryKey = 'BODE_ID';

    protected $filterKey = 'BODE_NOMBRE';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'BODE_FECHACREADO';

    const UPDATED_AT = 'BODE_FECHAMODIFICADO';

    const DELETED_AT = 'BODE_FECHAELIMINADO';

    protected $fillable = [
        'BODE_NOMBRE',
        'EMPL_ID',
        'BODE_OBSERVACIONES',
        'BODE_PERMITESALIDAS',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'BODE_NOMBRE' => ['required', 'max:50', static::unique($id, 'BODE_NOMBRE')],
            'EMPL_ID' => ['numeric', 'required'],
            'BODE_OBSERVACIONES' => ['max:300'],
        ];

        return $rules;
    }

    public function empleador()
    {
        $foreingKey = 'EMPL_ID';

        return $this->belongsTo(Empleador::class, $foreingKey);
    }

    public function inventarios()
    {
        $foreingKey = 'BODE_ID';

        return $this->hasMany(Inventario::class, $foreingKey);
    }

    public function salidas()
    {
        $foreingKey = 'BODE_ID';

        return $this->hasMany(Salida::class, $foreingKey);
    }

    public function subbodegas()
    {
        $foreingKey = 'SUBB_ID';

        return $this->hasMany(Subbodega::class, $foreingKey);
    }
}

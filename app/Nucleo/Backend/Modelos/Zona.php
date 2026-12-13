<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Zona extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'ZONAS';

    protected $primaryKey = 'ZONA_ID';

    protected $filterKey = 'ZONA_DESCRIPCION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ZONA_FECHACREADO';

    const UPDATED_AT = 'ZONA_FECHAMODIFICADO';

    const DELETED_AT = 'ZONA_FECHAELIMINADO';

    protected $fillable = [
        'ZONA_DESCRIPCION',
        'CIUD_ID',
        'CLIE_ID',
        'ZONA_TIPO',
        'ZONA_COLOR',
        'ZONA_UBICACION',
        'ZONA_LUGARTRABAJO',
        'ZONA_LUGARESPECIFICO',
        'ZONA_AREA',
        'ZONA_OBSERVACIONES',
    ];

    protected $noUppercase = [
        'ZONA_COLOR',
    ];

    public static function rules($id = 0)
    {
        return [
            'ZONA_DESCRIPCION' => ['max:100', static::unique($id, 'ZONA_DESCRIPCION')],
            'CIUD_ID' => ['required'],
            'CLIE_ID' => ['required'],
            'ZONA_TIPO' => ['max:50', 'required', 'in:'.getGlobalParameter('TIPOS_ZONAS', null)],
            'ZONA_COLOR' => ['max:50', 'nullable'],
            'ZONA_UBICACION' => ['max:50', 'required'],
            'ZONA_LUGARTRABAJO' => ['max:50', 'required'],
            'ZONA_LUGARESPECIFICO' => ['max:50', 'required'],
            'ZONA_AREA' => ['max:50', 'required'],
            'ZONA_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function ciudad()
    {
        $foreingKey = 'CIUD_ID';

        return $this->belongsTo(Ciudad::class, $foreingKey);
    }

    public function cliente()
    {
        $foreingKey = 'CLIE_ID';

        return $this->belongsTo(Cliente::class, $foreingKey);
    }
}

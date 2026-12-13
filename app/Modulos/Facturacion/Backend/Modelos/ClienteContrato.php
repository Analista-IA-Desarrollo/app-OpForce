<?php

namespace App\Modulos\Facturacion\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Nucleo\Backend\Modelos\Cliente;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ClienteContrato extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CLIENTESCONTRATOS';

    protected $primaryKey = 'CLCO_ID';

    protected $filterKey = 'CLCO_CODIGO';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'CLCO_FECHACREADO';

    const UPDATED_AT = 'CLCO_FECHAMODIFICADO';

    const DELETED_AT = 'CLCO_FECHAELIMINADO';

    protected $casts = [
        'CLCO_FECHACELEBRACION' => 'date:Y-m-d',
        'CLCO_FECHAINICIO' => 'date:Y-m-d',
        'CLCO_FECHAFIN' => 'date:Y-m-d',
    ];

    protected $fillable = [
        'CLIE_ID',
        'CLCO_CODIGO',
        'CLCO_FECHACELEBRACION',
        'CLCO_FECHAINICIO',
        'CLCO_FECHAFIN',
        'CLCO_OBSERVACIONES',
        'CLCO_EMAILNOTIFICACION',
    ];

    protected $noUppercase = [
        'CLCO_EMAILNOTIFICACION',
    ];

    public static function rules($id = 0)
    {
        return [
            'CLIE_ID' => ['required', 'max:50'],
            'CLCO_CODIGO' => ['required'],
            'CLCO_FECHACELEBRACION' => ['required', 'date'],
            'CLCO_FECHAINICIO' => ['required', 'date'],
            'CLCO_FECHAFIN' => ['nullable', 'date'],
            'CLCO_OBSERVACIONES' => ['nullable', 'max:300'],
            'CLCO_EMAILNOTIFICACION' => ['nullable', 'max:100'],
        ];
    }

    public function cliente()
    {
        $foreingKey = 'CLIE_ID';

        return $this->belongsTo(Cliente::class, $foreingKey);
    }

    public function tarifas()
    {
        $foreingKey = 'CLCO_ID';

        return $this->hasMany(Tarifa::class, $foreingKey);
    }
}

<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcCargue extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_CARGUES';

    protected $primaryKey = 'CARG_ID';

    protected $filterKey = 'CARG_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'CARG_FECHACREADO';

    const UPDATED_AT = 'CARG_FECHAMODIFICADO';

    const DELETED_AT = 'CARG_FECHAELIMINADO';

    protected $fillable = [
        'VEHI_ID',
        'TERC_ID',
        'MUEL_ID',
        'CARG_TIPO_ACTIVIDAD',
        'CLIENTE_ID',
        'CARG_DESTINO',
        'CARG_BULTOS_PACTADOS',
        'CARG_BULTOS_REALES',
        'CARG_PESO_REAL_KG',
        'CARG_BULTOS_FALTANTES',
        'CARG_BULTOS_SOBRANTES',
        'CARG_FECHA',
        'CARG_HORAINICIOCARGUE',
        'CARG_HORAFINCARGUE',
        'CARG_ESTADO',
        'CARG_OBSERVACIONES',

    ];

    public function auxiliares()
    {
        return $this->hasMany(
            CcCargueAuxiliar::class,
            'CARG_ID',
            'CARG_ID'
        );
    }

    public function checklist()
    {
        return $this->hasOne(
            CcChecklist::class,
            'CARG_ID',
            'CARG_ID'
        );
    }

    public static function rules($id = 0)
    {
        $rules = [
            'VEHI_ID' => ['required', 'numeric'],
            'TERC_ID' => ['required', 'numeric'],
            'CLIENTE_ID' => ['required', 'integer'],
            'CARG_DESTINO' => ['nullable', 'string', 'max:255'],
            'MUEL_ID' => ['required', 'numeric'],

            'PRODUCTOS' => ['required', 'array', 'min:1'],
            'PRODUCTOS.*.PROD_ID' => ['required', 'integer', 'distinct'],
            'PRODUCTOS.*.CPRO_CANTIDAD' => ['required', 'integer', 'min:1'],

            'CARG_BULTOS_PACTADOS' => ['nullable', 'integer'],
            'CARG_BULTOS_REALES' => ['nullable', 'integer'],
            'CARG_PESO_REAL_KG' => ['nullable', 'numeric', 'min:0'],
            'CARG_BULTOS_FALTANTES' => ['required', 'integer'],
            'CARG_BULTOS_SOBRANTES' => ['required', 'integer'],

            'CARG_FECHA' => ['required', 'date'],
            'CARG_HORAINICIOCARGUE' => ['required', 'date'],
            'CARG_HORAFINCARGUE' => ['nullable', 'date'],
            'CARG_TIPO_ACTIVIDAD' => ['required', 'string', 'in:CARGUE,DESCARGUE,RE-ESTIBADO,POLAR,MOVIMIENTO DE PRODUCTO TERMINADO'],
            'CARG_ESTADO' => ['required', 'string', 'max:50'],
            'CARG_OBSERVACIONES' => ['nullable', 'string', 'max:300'],

            'AUXILIARES' => ['required', 'array', 'min:1', 'max:12'],
            'AUXILIARES.*' => ['required', 'integer', 'distinct'],
        ];

        return $rules;
    }
}

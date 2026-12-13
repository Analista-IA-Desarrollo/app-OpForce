<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcMuestraTemperatura extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_MUESTRAS_TEMPERATURAS';

    protected $primaryKey = 'MTEM_ID';

    protected $filterKey = 'MTEM_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'MTEM_FECHACREADO';

    const UPDATED_AT = 'MTEM_FECHAMODIFICADO';

    const DELETED_AT = 'MTEM_FECHAELIMINADO';

    protected $fillable = [
        'PTDE_ID',
        'MTEM_NUMERO',
        'MTEM_TEMPERATURA',
        'MTEM_DESCRIPCION',

    ];

    public function detalle()
    {
        return $this->belongsTo(
            CcPerfilTemperaturaDetalle::class,
            'PTDE_ID',
            'PTDE_ID'
        );
    }

    public static function rules($id = 0)
    {
        $rules = [
            'PTDE_ID' => ['required', 'numeric'],
            'MTEM_NUMERO' => ['required', 'integer'],
            'MTEM_TEMPERATURA' => ['required', 'numeric'],
            'MTEM_DESCRIPCION' => ['nullable', 'string', 'max:300'],
        ];

        return $rules;
    }
}

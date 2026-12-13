<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcMuelle extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_MUELLES';

    protected $primaryKey = 'MUEL_ID';

    protected $filterKey = 'MUEL_NOMBRE';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'MUEL_FECHACREADO';

    const UPDATED_AT = 'MUEL_FECHAMODIFICADO';

    const DELETED_AT = 'MUEL_FECHAELIMINADO';

    // Generación automática del código y trazabilidad
    protected static function booted()
    {
        static::creating(function ($muelle) {

            // Generar código automático
            $ultimoCodigo = static::where('MUEL_CODIGO', 'like', 'M%')
                ->get(['MUEL_CODIGO'])
                ->map(function ($item) {
                    return (int) substr($item->MUEL_CODIGO, 1);
                })
                ->max();

            $numero = ($ultimoCodigo ?? 0) + 1;

            $muelle->MUEL_CODIGO = 'M'.str_pad($numero, 4, '0', STR_PAD_LEFT);

            // Trazabilidad
            $muelle->MUEL_CREADOPOR = auth()->check()
                ? auth()->user()->username
                : 'SYSTEM';

            return true;
        });

        static::updating(function ($muelle) {

            $muelle->MUEL_MODIFICADOPOR = auth()->check()
                ? auth()->user()->username
                : 'SYSTEM';

            return true;
        });
    }

    protected $fillable = [
        'MUEL_CODIGO',
        'MUEL_NOMBRE',
        'MUEL_ESTADO',
        'PLNT_ID',

    ];

    public static function rules($id = 0)
    {
        $rules = [
            'MUEL_CODIGO' => ['nullable', 'string', 'max:50'],
            'MUEL_NOMBRE' => ['required', 'string', 'max:100', static::unique($id, 'MUEL_NOMBRE')],
            'MUEL_ESTADO' => ['required', 'in:ACTIVO,INACTIVO'],
            'PLNT_ID' => ['nullable', 'integer'],
        ];

        return $rules;
    }
}

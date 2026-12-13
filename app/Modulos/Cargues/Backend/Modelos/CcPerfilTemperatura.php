<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcPerfilTemperatura extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_PERFILES_TEMPERATURAS';

    protected $primaryKey = 'PETE_ID';

    protected $filterKey = 'PETE_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PETE_FECHACREADO';

    const UPDATED_AT = 'PETE_FECHAMODIFICADO';

    const DELETED_AT = 'PETE_FECHAELIMINADO';

    // El encabezado solo guarda lo que aplica a TODO el perfil (igual
    // que en la hoja de papel: Planta/Bodega/Descripción se escriben
    // una sola vez). Cada línea de Fecha/Producto/Lote/Muestras vive en
    // CC_PERFILES_TEMPERATURAS_DETALLES (ver detalles()).
    protected $fillable = [
        'PLNT_ID',
        'PETE_BODEGA',
        'PETE_DESCRIPCION',

    ];

    public function planta()
    {
        return $this->belongsTo(
            CcPlanta::class,
            'PLNT_ID',
            'PLNT_ID'
        );
    }

    public function detalles()
    {
        return $this->hasMany(
            CcPerfilTemperaturaDetalle::class,
            'PETE_ID',
            'PETE_ID'
        )->orderBy('PTDE_FECHA')->orderBy('PTDE_ID');
    }

    public static function rules($id = 0)
    {
        $rules = [
            'PLNT_ID' => ['required', 'integer'],
            'PETE_BODEGA' => ['nullable', 'string', 'max:150'],
            'PETE_DESCRIPCION' => ['nullable', 'string', 'max:300'],
        ];

        return $rules;
    }
}

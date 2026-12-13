<?php

namespace App\Modulos\Personal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class PeriodoNomina extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'PERIODOSNOMINAS';

    protected $primaryKey = 'PENO_ID';

    protected $filterKey = 'PENO_DESCRIPCION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PENO_FECHACREADO';

    const UPDATED_AT = 'PENO_FECHAMODIFICADO';

    const DELETED_AT = 'PENO_FECHAELIMINADO';

    protected $casts = [
        'PENO_FECHADESDE' => 'date:Y-m-d',
        'PENO_FECHAHASTA' => 'date:Y-m-d',
        'PENO_FECHALIMITE' => 'date:Y-m-d',
    ];

    protected $fillable = [
        'PENO_DESCRIPCION',
        'PERI_ID',
        'PENO_ANO',
        'PENO_FECHADESDE',
        'PENO_FECHAHASTA',
        'PENO_ESTADO',
        'PENO_FECHALIMITE',
        'PENO_OBSERVACIONES',
        'PENO_ENABLED',
    ];

    public static function rules($id = 0)
    {
        return [
            'PENO_DESCRIPCION' => 'required|max:300|'.static::unique($id, 'PENO_DESCRIPCION'),
            'PERI_ID' => ['required'],
            'PENO_ANO' => ['required'],
            'PENO_FECHADESDE' => ['required'],
            'PENO_FECHAHASTA' => ['required'],
            'PENO_ESTADO' => ['required'],
            'PENO_FECHALIMITE' => ['required'],
            'PENO_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function scopeActivos($query)
    {
        return $query
            ->whereIn('PENO_ESTADO', ['ACTIVO', 'CERRADO']);
    }

    public function periodo()
    {
        $foreingKey = 'PERI_ID';

        return $this->belongsTo(Periodo::class, $foreingKey);
    }
}

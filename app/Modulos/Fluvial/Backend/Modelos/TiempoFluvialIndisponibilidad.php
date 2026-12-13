<?php

namespace App\Modulos\Fluvial\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Concerns\SelectorTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TiempoFluvialIndisponibilidad extends ModelWithSoftDeletes
{
    use FiltrosFluviales, HasFactory, SelectorTrait;

    // Nombre de la tabla en la base de datos
    protected $table = 'TIEMPOS_FLUVIALES_INDISPO';

    protected $primaryKey = 'TIFL_ID';

    protected $filterKey = 'TIFL_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TIFL_FECHACREADO';

    const UPDATED_AT = 'TIFL_FECHAMODIFICADO';

    const DELETED_AT = 'TIFL_FECHAELIMINADO';

    protected $casts = [
        'TIFL_FECHA_INICIO' => 'datetime',
        'TIFL_FECHA_FIN' => 'datetime',
    ];

    protected $fillable = [
        'TIFL_FECHA_INICIO',
        'TIFL_FECHA_FIN',
        'TIFL_EMBARCACION',
        'TIFL_CAUSAL_INDISPONIBILIDAD',
        'TIFL_CAUSAL_MANTENIMIENTO',
        'TIFL_MTTO_DOCUMENTO',
        'TIFL_OBSERVACIONES',
    ];

    protected $selectors = [
        'TIFL_EMBARCACION',
        'TIFL_CAUSAL_INDISPONIBILIDAD',
        'TIFL_CAUSAL_MANTENIMIENTO',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'TIFL_FECHA_INICIO' => ['required', 'date'],
            'TIFL_FECHA_FIN' => ['required', 'date', 'after:TIFL_FECHA_INICIO'],
            'TIFL_EMBARCACION' => ['required', 'max:100'],
            'TIFL_CAUSAL_INDISPONIBILIDAD' => ['required', 'max:100'],
            'TIFL_CAUSAL_MANTENIMIENTO' => ['max:100'],
            'TIFL_MTTO_DOCUMENTO' => ['nullable', 'mimetypes:application/pdf', 'max:5120'],
            'TIFL_OBSERVACIONES' => ['nullable', 'max:300'],
        ];

        return $rules;
    }

    public function empleador()
    {
        $foreingKey = 'EMPL_ID';

        return $this->belongsTo(Empleador::class, $foreingKey);
    }
}

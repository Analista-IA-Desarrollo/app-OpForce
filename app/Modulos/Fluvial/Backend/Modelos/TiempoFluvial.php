<?php

namespace App\Modulos\Fluvial\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Fluvial\Backend\Validaciones\Reglas\TiempoFluvialIndisponible;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Concerns\SelectorTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TiempoFluvial extends ModelWithSoftDeletes
{
    use FiltrosFluviales, HasFactory, SelectorTrait;

    // Nombre de la tabla en la base de datos
    protected $table = 'TIEMPOS_FLUVIALES';

    protected $primaryKey = 'TIFL_ID';

    protected $filterKey = 'TIFL_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TIFL_FECHACREADO';

    const UPDATED_AT = 'TIFL_FECHAMODIFICADO';

    const DELETED_AT = 'TIFL_FECHAELIMINADO';

    protected $casts = [
        'TIFL_FECHA_INICIO' => 'datetime',
    ];

    protected $fillable = [
        'TIFL_FECHA_INICIO',
        'TIFL_EMBARCACION',
        'EMPL_ID',
        'TIFL_RUTA',
        'TIFL_PERSONAS',
        'TIFL_SEMOVIENTES',
        'TIFL_MOTOS',
        'TIFL_REMESAS',
        'TIFL_AGRICOLAS',
        'TIFL_CONSTRUCCION',
        'TIFL_METRICA_ANTERIOR',
        'TIFL_METRICA_ACTUAL',
    ];

    protected $selectors = [
        'TIFL_EMBARCACION',
        'TIFL_RUTA',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'TIFL_FECHA_INICIO' => ['required', 'date'],
            'TIFL_EMBARCACION' => ['required', 'max:100', new TiempoFluvialIndisponible],
            'EMPL_ID' => ['required', 'numeric'],
            'TIFL_RUTA' => ['max:100'],
            'TIFL_PERSONAS' => ['numeric'],
            'TIFL_SEMOVIENTES' => ['numeric'],
            'TIFL_MOTOS' => ['numeric'],
            'TIFL_REMESAS' => ['numeric'],
            'TIFL_AGRICOLAS' => ['numeric'],
            'TIFL_CONSTRUCCION' => ['numeric'],
            'TIFL_METRICA_ANTERIOR' => ['numeric'],
            'TIFL_METRICA_ACTUAL' => ['numeric', 'gt:TIFL_METRICA_ANTERIOR'],
        ];

        return $rules;
    }

    /**
     * Retorna la última métrica registrada para el recurso de la orden.
     *
     * @return float
     */
    public function scopeMetricaLast($query, $embarcacion)
    {
        return (float) self::where('TIFL_EMBARCACION', $embarcacion)->max('TIFL_METRICA_ACTUAL') ?? 0;
    }

    public function empleador()
    {
        $foreingKey = 'EMPL_ID';

        return $this->belongsTo(Empleador::class, $foreingKey);
    }
}

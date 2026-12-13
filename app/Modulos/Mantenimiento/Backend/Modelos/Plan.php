<?php

namespace App\Modulos\Mantenimiento\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;

/**
 * Rutina de mantenimiento. Plantilla de la biblioteca = MTTI_ID lleno y ACFI_ID vacío;
 * rutina de un equipo = ACFI_ID lleno (MTPL_ORIGENID = plantilla de la que salió).
 * Se dispara por horas, km o días, lo que ocurra primero.
 */
class Plan extends ModelWithSoftDeletes
{
    protected $table = 'MTTO_PLANES';

    protected $primaryKey = 'MTPL_ID';

    protected $filterKey = 'MTPL_ID';

    const CREATED_AT = 'MTPL_FECHACREADO';

    const UPDATED_AT = 'MTPL_FECHAMODIFICADO';

    const DELETED_AT = 'MTPL_FECHAELIMINADO';

    public const TIPOS = ['PREVENTIVO', 'INSPECCION', 'LEGAL'];

    public const PRIORIDADES = ['ALTA', 'MEDIA', 'BAJA'];

    protected $guarded = ['MTPL_ID'];

    protected $casts = [
        'MTPL_TAREAS' => 'array',
        'MTPL_REPUESTOS' => 'array',
        'MTPL_ACTIVO' => 'boolean',
        'MTPL_CADAHORAS' => 'float',
        'MTPL_CADAKM' => 'float',
        'MTPL_CADADIAS' => 'integer',
        'MTPL_AVISOHORAS' => 'float',
        'MTPL_AVISOKM' => 'float',
        'MTPL_AVISODIAS' => 'integer',
        'MTPL_DURACIONHORAS' => 'float',
        'MTPL_COSTOESTIMADO' => 'float',
    ];

    public static function rules($id = 0)
    {
        return [
            'MTPL_NOMBRE' => ['required', 'max:150'],
            'MTPL_DESCRIPCION' => ['nullable', 'max:500'],
            'MTPL_TIPO' => ['required', 'in:'.implode(',', static::TIPOS)],
            'MTPL_CADAHORAS' => ['nullable', 'numeric', 'min:0.1'],
            'MTPL_CADAKM' => ['nullable', 'numeric', 'min:1'],
            'MTPL_CADADIAS' => ['nullable', 'integer', 'min:1'],
            'MTPL_AVISOHORAS' => ['nullable', 'numeric', 'min:0'],
            'MTPL_AVISOKM' => ['nullable', 'numeric', 'min:0'],
            'MTPL_AVISODIAS' => ['nullable', 'integer', 'min:0'],
            'MTPL_DURACIONHORAS' => ['nullable', 'numeric', 'min:0'],
            'MTPL_COSTOESTIMADO' => ['nullable', 'numeric', 'min:0'],
            'MTPL_PRIORIDAD' => ['nullable', 'in:'.implode(',', static::PRIORIDADES)],
        ];
    }

    public function scopePlantillas($q)
    {
        return $q->whereNotNull('MTTI_ID')->whereNull('ACFI_ID');
    }

    public function scopeDeEquipo($q, int $acfiId)
    {
        return $q->where('ACFI_ID', $acfiId);
    }

    public function tipo()
    {
        return $this->belongsTo(Tipo::class, 'MTTI_ID', 'MTTI_ID');
    }

    public function equipo()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_ID', 'ACFI_ID');
    }

    public function plantilla()
    {
        return $this->belongsTo(Plan::class, 'MTPL_ORIGENID', 'MTPL_ID');
    }

    public function programacion()
    {
        return $this->hasOne(Programacion::class, 'MTPL_ID', 'MTPL_ID');
    }

    public function esPlantilla(): bool
    {
        return $this->ACFI_ID === null;
    }

    /** «Cada 100 h · 12 meses» */
    public function getIntervaloTextoAttribute(): string
    {
        $p = [];
        if ($this->MTPL_CADAHORAS) {
            $p[] = 'cada '.static::numero($this->MTPL_CADAHORAS).' h';
        }
        if ($this->MTPL_CADAKM) {
            $p[] = 'cada '.static::numero($this->MTPL_CADAKM).' km';
        }
        if ($this->MTPL_CADADIAS) {
            $d = (int) $this->MTPL_CADADIAS;
            $p[] = match (true) {
                $d % 365 === 0 => 'cada '.($d / 365).($d === 365 ? ' año' : ' años'),
                $d % 30 === 0 && $d >= 60 => 'cada '.($d / 30).' meses',
                $d === 30 => 'cada mes',
                $d % 7 === 0 => 'cada '.($d / 7 === 1 ? 'semana' : ($d / 7).' semanas'),
                default => 'cada '.$d.($d === 1 ? ' día' : ' días'),
            };
        }

        return $p ? ucfirst(implode(' o ', $p)) : 'Sin intervalo';
    }

    public static function numero($n): string
    {
        return number_format((float) $n, fmod((float) $n, 1) ? 1 : 0, ',', '.');
    }
}

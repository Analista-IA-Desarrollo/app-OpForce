<?php

namespace App\Modulos\Tesoreria\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/**
 * Un archivo subido a Tesorería. La BASE es acumulada del año: la carga nueva de la misma
 * fuente + año + compañía queda «activa» y la anterior pasa a «reemplazada» (sus movimientos se
 * conservan para comparar o restaurar).
 */
class Carga extends ModelWithSoftDeletes
{
    public const PROCESANDO = 'procesando';

    public const ACTIVA = 'activa';

    public const REEMPLAZADA = 'reemplazada';

    public const ERROR = 'error';

    protected $table = 'FIN_CARGAS';

    protected $primaryKey = 'FICA_ID';

    protected $filterKey = 'FICA_ID';

    const CREATED_AT = 'FICA_FECHACREADO';

    const UPDATED_AT = 'FICA_FECHAMODIFICADO';

    const DELETED_AT = 'FICA_FECHAELIMINADO';

    protected $guarded = ['FICA_ID'];

    protected $casts = [
        'FICA_MESES' => 'array', 'FICA_ADVERTENCIAS' => 'array', 'FICA_RESUMEN' => 'array', 'FICA_MAPEO' => 'array',
        'FICA_ACTIVA' => 'boolean', 'FICA_ANIO' => 'integer', 'FICA_FILAS' => 'integer', 'FICA_FILASUTILES' => 'integer',
        'FICA_PROGRESO' => 'integer',
    ];

    public function fuente()
    {
        return $this->belongsTo(Fuente::class, 'FIFU_ID', 'FIFU_ID');
    }

    public function movimientos()
    {
        return $this->hasMany(Movimiento::class, 'FICA_ID', 'FICA_ID');
    }

    /** Carga de la misma fuente, año y compañía inmediatamente anterior (para «comparar con la carga anterior»). */
    public function anterior(): ?self
    {
        return static::where('FIFU_ID', $this->FIFU_ID)->where('FICA_ANIO', $this->FICA_ANIO)
            ->where(fn ($q) => $this->FICA_COMPANIA === null ? $q->whereNull('FICA_COMPANIA') : $q->where('FICA_COMPANIA', $this->FICA_COMPANIA))
            ->whereIn('FICA_ESTADO', [self::ACTIVA, self::REEMPLAZADA])
            ->where('FICA_ID', '<', $this->FICA_ID)->orderByDesc('FICA_ID')->first();
    }

    /** «SIAMO 2026 · carga #12 del 30/10/2026». */
    public function getEtiquetaAttribute(): string
    {
        return trim(($this->FICA_COMPANIA ? $this->FICA_COMPANIA.' ' : '').$this->FICA_ANIO).' · carga #'.$this->FICA_ID
            .($this->FICA_FECHACREADO ? ' del '.$this->FICA_FECHACREADO->format('d/m/Y H:i') : '');
    }
}

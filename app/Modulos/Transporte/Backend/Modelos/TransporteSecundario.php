<?php

namespace App\Modulos\Transporte\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TransporteSecundario extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'TRANSPORTES_SECUNDARIOS';

    protected $primaryKey = 'TRSE_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TRSE_FECHACREADO';

    const UPDATED_AT = 'TRSE_FECHAMODIFICADO';

    const DELETED_AT = 'TRSE_FECHAELIMINADO';

    protected $casts = [
        'TRSE_FECHA_CARGUE' => 'date',
        'TRSE_FECHA_INICIO' => 'datetime',
        'TRSE_FECHA_FIN' => 'datetime',
    ];

    protected $fillable = [
        'TRSE_RUTA',
        'TRSE_ANDEN',
        'TRSE_FECHA_CARGUE',
        'TRSE_FECHA_INICIO',
        'TRSE_FECHA_FIN',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'TRSE_FECHA_CARGUE' => ['required_unless:TRSE_FECHA_CARGUE,null', 'date'],
            'TRSE_RUTA' => ['required_unless:TRSE_FECHA_CARGUE,null', 'max:10',
                // static::uniqueWith($id, ['TRSE_FECHA_CARGUE'])
            ],
            'TRSE_ANDEN' => ['required_unless:TRSE_FECHA_CARGUE,null', 'max:6'],
            'TRSE_FECHA_INICIO' => ['nullable', 'date'],
            'TRSE_FECHA_FIN' => ['nullable', 'date', 'after_or_equal:TRSE_FECHA_INICIO'],
        ];

        return $rules;
    }

    protected static function boot()
    {
        parent::boot();

        static::saving(function ($model) {
            if ($model->TRSE_FECHA_INICIO && $model->TRSE_FECHA_FIN) {
                // Minutos de ingreso a salida (Carbon 3 da signo: inicio→fin es positivo).
                $model->TRSE_TIEMPO = $model->TRSE_FECHA_INICIO->diffInMinutes($model->TRSE_FECHA_FIN);
            }
        });
    }

    public function getClassAttribute()
    {
        $class = '';
        if ($this->TRSE_FECHA_INICIO && ! $this->TRSE_FECHA_FIN) {
            $class = 'warning';
        } elseif ($this->TRSE_FECHA_INICIO && $this->TRSE_FECHA_FIN) {
            $class = 'success';
        }

        return $class;
    }

    /**
     * Agrega los filtros a la consulta con los parámetros recibidos.
     *
     * @return Builder
     */
    public function scopeAddFilters($query, array $filters)
    {
        if (! empty($filters['fechaIni']) && ! empty($filters['fechaFin'])) {
            $query->whereBetween('TRSE_FECHA_CARGUE', [$filters['fechaIni'], $filters['fechaFin']]);
        } else {
            if (! empty($filters['fechaIni'])) {
                $query->where('TRSE_FECHA_CARGUE', '>=', $filters['fechaIni']);
            }

            if (! empty($filters['fechaFin'])) {
                $query->where('TRSE_FECHA_CARGUE', '<=', $filters['fechaFin']);
            }
        }

        return $query;
    }

    public function start()
    {
        $this->update([
            'TRSE_FECHA_INICIO' => now(),
        ]);
    }

    public function finish()
    {
        $this->update([
            'TRSE_FECHA_FIN' => now(),
        ]);
    }
}

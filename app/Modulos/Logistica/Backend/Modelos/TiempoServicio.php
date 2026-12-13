<?php

namespace App\Modulos\Logistica\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Concerns\SelectorTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class TiempoServicio extends ModelWithSoftDeletes
{
    use HasFactory, SelectorTrait;

    // Nombre de la tabla en la base de datos
    protected $table = 'TIEMPOSSERVICIOS';

    protected $primaryKey = 'TISE_ID';

    protected $filterKey = 'TISE_DESCRIPCION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TISE_FECHACREADO';

    const UPDATED_AT = 'TISE_FECHAMODIFICADO';

    const DELETED_AT = 'TISE_FECHAELIMINADO';

    protected $fillable = [
        'EMPL_ID',
        'TERC_ID',
        'TISE_TURNO',
        'TISE_FECHAMEDICION',
        'TISE_INICIOJORNADA',
        'TISE_ANDEN',
        'TISE_VEHICULO',
        'TISE_PROCESO',
        'TISE_ORIGEN',
        'TISE_DESTINO',
        'TISE_FINJORNADA',
        'TISE_METRICA',
        'TISE_PROGRESO',
        'TISE_CALIFICACION',
        'TISE_TIPO_PROCESO',
        'TISE_TIPO_TRANSPORTE',
    ];

    protected $selectors = [
        'TISE_TIPO_PROCESO',
        'TISE_TIPO_TRANSPORTE',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'EMPL_ID' => ['required', 'numeric'],
            'TERC_ID' => ['required', 'numeric'],
            'TISE_TURNO' => ['required', 'max:50'],
            'TISE_FECHAMEDICION' => ['required', 'date'],
            'TISE_INICIOJORNADA' => ['required'],
            'TISE_ANDEN' => ['required', 'max:50'],
            'TISE_VEHICULO' => ['required', 'max:50'],
            'TISE_PROCESO' => ['required', 'max:50'],
            'TISE_ORIGEN' => ['required', 'max:50'],
            'TISE_DESTINO' => ['required', 'max:50'],
            'TISE_FINJORNADA' => ['nullable'],
            'TISE_METRICA' => ['nullable', 'numeric'],
            'TISE_TIPO_PROCESO' => ['nullable', 'max:6'],
            'TISE_TIPO_TRANSPORTE' => ['required', 'max:6'],
        ];

        return $rules;
    }

    /**
     * Agrega los filtros a la consulta con los parámetros recibidos.
     *
     * @return Builder
     */
    public function scopeAddFilters($query, array $filters)
    {
        if (! empty($filters['fechaIni']) && ! empty($filters['fechaFin'])) {
            $query->whereBetween('TISE_FECHAMEDICION', [$filters['fechaIni'], $filters['fechaFin']]);
        } else {
            if (! empty($filters['fechaIni'])) {
                $query->where('TISE_FECHAMEDICION', '>=', $filters['fechaIni']);
            }

            if (! empty($filters['fechaFin'])) {
                $query->where('TISE_FECHAMEDICION', '<=', $filters['fechaFin']);
            }
        }

        if (isset($filters['empl'])) {
            $query->whereIn('EMPL_ID', $filters['empl']);
        }

        return $query;
    }

    public function tercero()
    {
        $foreingKey = 'TERC_ID';

        return $this->belongsTo(Tercero::class, $foreingKey);
    }

    public function empleador()
    {
        $foreingKey = 'EMPL_ID';

        return $this->belongsTo(Empleador::class, $foreingKey);
    }
}

<?php

namespace App\Modulos\Agricola\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Facturacion\Backend\Modelos\Tarifa;
use App\Nucleo\Backend\Modelos\UnidadMedida;

class OrdenRecurso extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'ORDENESRECURSOS';

    protected $primaryKey = 'ORRE_ID';

    protected $filterKey = 'ORRE_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ORRE_FECHACREADO';

    const UPDATED_AT = 'ORRE_FECHAMODIFICADO';

    const DELETED_AT = 'ORRE_FECHAELIMINADO';

    protected $appends = ['metrica_last', 'avance', 'avance_pctg', 'avance_str'];

    protected $hidden = ['apuntamientos'];

    protected $fillable = [
        'ORSE_ID',
        'TARI_ID',
        'UNME_ID',
        'ORRE_CANTIDAD',
    ];

    public static function rules($id = 0)
    {
        return [
            'ORSE_ID' => ['required', static::uniqueWith($id, ['TARI_ID', 'ORRE_FECHAELIMINADO'])],
            'TARI_ID' => ['numeric', 'required'],
            'UNME_ID' => ['numeric', 'nullable'],
            'ORRE_CANTIDAD' => ['required', 'numeric'],
        ];
    }

    public function getMetricaLastAttribute()
    {
        /*
        // Identificar las tarifas donde intervierne el Recurso
        $arrIdsTarifas = Tarifa::select('TARI_ID')->where('RECU_ID', $this->recurso->RECU_ID)->distinct()->get()->toArray();
        // Identificar los ORRE_ID donde intervienen las tarifas
        $arrIdsOrdRecursos = OrdenRecurso::select('ORRE_ID')->whereIn('TARI_ID', $arrIdsTarifas)->distinct()->get()->pluck('ORRE_ID')->toArray();
        // Obtener la cantidad máxima de horómetro
        $apuntamientoMax = Apuntamiento::whereIn('ORRE_ID', $arrIdsOrdRecursos)->max('APUN_METRICAACTUAL');

        return (float) $apuntamientoMax ?? 0;
        */
        $tariId = $this->attributes['TARI_ID'] ?? null;
        $tarifaAux = Tarifa::where('TARI_ID', $tariId)->first();

        $recuId = $tarifaAux->RECU_ID ?? $tarifaAux->RECU_ID ?? null;
        if (! $recuId) {
            return 0.0;
        }

        $tarifaIds = Tarifa::where('RECU_ID', $recuId)->pluck('TARI_ID');
        if ($tarifaIds->isEmpty()) {
            return 0.0;
        }

        $orreIds = self::whereIn('TARI_ID', $tarifaIds)->pluck('ORRE_ID');
        if ($orreIds->isEmpty()) {
            return 0.0;
        }

        $max = Apuntamiento::whereIn('ORRE_ID', $orreIds)->max('APUN_METRICAACTUAL');

        return (float) ($max ?? 0);
    }

    public function getAvanceAttribute()
    {
        return $avance = $this->apuntamientos->sum('APUN_CANTIDAD');
    }

    public function getAvancePctgAttribute()
    {
        return $this->ORRE_CANTIDAD > 0
            ? round($this->avance / $this->ORRE_CANTIDAD * 100, 2)
            : 0;
    }

    public function getAvanceStrAttribute()
    {
        return $this->avance.' ('.$this->avance_pctg.'%)';
    }

    public function getDescriptionAttribute()
    {
        return 'Cod.Tarifa: '.$this->TARI_ID.'-'.
                    $this->recurso->RECU_DESCRIPCION.' '.
                    $this->unidadmedida->UNME_DESCRIPCION.
                    ' (Scope '.(isset($this->tarifa->ZONA_ID) ? 'E)' : 'G)').
                    ' (V.Emp: $'.$this->tarifa->TARI_VALOREMPLEADO.
                        ' V.Cos: $'.$this->tarifa->TARI_VALORCOSTO.
                        ' V.Ven: $'.$this->tarifa->TARI_VALORVENTA.
                        ' V.Prov: $'.$this->tarifa->TARI_VALORPROVEEDOR.
                    ')';
    }

    /**
     * @return array
     */
    public function scopeGetRecursos($query, $idOrdenServ)
    {
        $array = $query->with('recurso', 'unidadmedida')
            ->whereHas('recurso', function ($q) {
                $q->where('RECU_TRANSACCIONAL', true);
            })
            ->where('ORSE_ID', $idOrdenServ)
            ->get()
            ->map(function ($or) {
                return [
                    'RECU_TIPO' => $or->recurso->RECU_TIPO,
                    'RECU_DESCRIPCION' => $or->recurso->RECU_DESCRIPCION.' - '.$or->unidadmedida->UNME_DESCRIPCION,
                    'ORRE_ID' => $or->ORRE_ID,
                    'tags' => [
                        'metrica-last' => $or->metrica_last,
                        'unidad' => $or->unidadmedida->UNME_SIGLA,
                        // Mantenimiento: para filtrar la «Máquina usada» del recurso.
                        'recu-id' => $or->recurso->RECU_ID,
                        // 'avance' => $or->avance_pctg,
                    ],
                ];
            })->toArray();

        return $array;
    }

    public function ordenservicio()
    {
        $foreingKey = 'ORSE_ID';

        return $this->belongsTo(OrdenServicio::class, $foreingKey);
    }

    public function tarifa()
    {
        $foreingKey = 'TARI_ID';

        return $this->belongsTo(Tarifa::class, $foreingKey);
    }

    public function recurso()
    {
        return $this->hasOneThrough(
            Recurso::class,
            Tarifa::class,
            'TARI_ID',
            'RECU_ID',
            'TARI_ID',
            'RECU_ID'
        );
    }

    public function unidadmedida()
    {
        return $this->hasOneThrough(
            UnidadMedida::class,
            Tarifa::class,
            'TARI_ID',
            'UNME_ID',
            'TARI_ID',
            'UNME_ID'
        );
    }

    public function apuntamientos()
    {
        $foreingKey = 'ORRE_ID';

        return $this->hasMany(Apuntamiento::class, $foreingKey);
    }

    public function newQuery($excludeDeleted = true)
    {
        return parent::newQuery($excludeDeleted)->with('apuntamientos');
    }
}

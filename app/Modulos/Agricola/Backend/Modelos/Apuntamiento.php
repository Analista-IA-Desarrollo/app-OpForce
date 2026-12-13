<?php

namespace App\Modulos\Agricola\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Agricola\Backend\Validaciones\Reglas\OrdenRecursoAvanceTope;
use App\Modulos\Facturacion\Backend\Modelos\Prefactura;
use App\Modulos\Facturacion\Backend\Modelos\PrefacturaLote;
use App\Modulos\Facturacion\Backend\Modelos\Tarifa;
use App\Modulos\Facturacion\Backend\Validaciones\Reglas\PrefacturacionAbierta;
use App\Modulos\Personal\Backend\Modelos\TarifaTercero;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Proveedor;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Arr;

class Apuntamiento extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'APUNTAMIENTOS';

    protected $primaryKey = 'APUN_ID';

    protected $filterKey = 'APUN_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'APUN_FECHACREADO';

    const UPDATED_AT = 'APUN_FECHAMODIFICADO';

    const DELETED_AT = 'APUN_FECHAELIMINADO';

    protected $casts = [
        'APUN_FECHA' => 'date:Y-m-d',
        'APUN_FECHADESDE' => 'datetime:Y-m-d',
        'APUN_FECHAHASTA' => 'datetime:Y-m-d',
    ];

    protected $fillable = [
        'ORRE_ID',
        'APUN_ESPROVEEDOR',
        'TERC_ID',
        'PROV_ID',
        'APUN_FECHA',
        'APUN_FECHADESDE',
        'APUN_FECHAHASTA',
        'APUN_METRICAANTERIOR',
        'APUN_METRICAACTUAL',
        'APUN_CANTIDAD',
        'APUN_VALORUNIEMPLEADO',
        'APUN_VALORUNICOSTO',
        'APUN_VALORUNIVENTA',
        'APUN_VALOREMPLEADO',
        'APUN_VALORCOSTO',
        'APUN_VALORVENTA',
        'APUN_OBSERVACIONES',
        'APUN_FOTOANTES',
        'APUN_FOTODESPUES',
        'PFLO_ID',
        'TATE_ID',
        'ZONA_ID',
        'APUN_UNIDADRENDIMIENTOHIST',
        'ACFI_ID', // Máquina usada (Mantenimiento), opcional
    ];

    public static function rules($id = 0)
    {
        $isRecTercero = OrdenRecurso::findOrFail(request()->input('ORRE_ID'))->tarifa->recurso->RECU_TIPOPROPIETARIO == 'TERCERO';

        $ruleMetriAct = ['nullable', 'numeric'];
        if (! $isRecTercero) {
            $ruleMetriAct[] = 'gt:APUN_METRICAANTERIOR';
        }

        return [
            'ORRE_ID' => ['required', 'numeric'],
            'APUN_ESPROVEEDOR' => ['required', 'in:true,false,1,0,ON,OFF'],
            'TERC_ID' => ['required_if:APUN_ESPROVEEDOR,false,0,OFF', static::uniqueWith($id, ['ORRE_ID', 'APUN_FECHA', 'APUN_FECHADESDE', 'APUN_FECHAHASTA', 'APUN_METRICAACTUAL'])],
            'PROV_ID' => ['required_if:APUN_ESPROVEEDOR,true,1,ON', static::uniqueWith($id, ['ORRE_ID', 'APUN_FECHA', 'APUN_FECHADESDE', 'APUN_FECHAHASTA', 'APUN_METRICAACTUAL'])],
            'APUN_FECHA' => ['required', 'date', 'before_or_equal:today', new PrefacturacionAbierta],
            'APUN_FECHADESDE' => ['required', 'date'],
            'APUN_FECHAHASTA' => ['required', 'date', 'after:APUN_FECHADESDE'],
            'APUN_METRICAANTERIOR' => ['nullable', 'numeric', 'min:0'],
            'APUN_METRICAACTUAL' => $ruleMetriAct,
            'APUN_CANTIDAD' => ['required', 'numeric', 'min:0.01', new OrdenRecursoAvanceTope],
            'APUN_VALORUNIVENTA' => ['nullable', 'numeric'],
            'APUN_VALOREMPLEADO' => ['nullable', 'numeric'],
            'APUN_VALORCOSTO' => ['nullable', 'numeric'],
            'APUN_VALORVENTA' => ['nullable', 'numeric'],
            'APUN_OBSERVACIONES' => ['nullable', 'max:300'],
            'APUN_FOTOANTES' => ['mimes:jpg,jpeg,png', 'max:5024', 'nullable'],
            'APUN_FOTODESPUES' => ['mimes:jpg,jpeg,png', 'max:5024', 'nullable'],
            'PFLO_ID' => ['nullable', 'numeric'],
            'TATE_ID' => ['nullable', 'numeric'],
            'ZONA_ID' => ['required', 'numeric'],
            'APUN_UNIDADRENDIMIENTOHIST' => ['nullable', 'numeric'],
            'ACFI_ID' => ['nullable', 'integer', 'exists:ACTIVOS_FICHAS,ACFI_ID'],
        ];
    }

    public static function rulesCommon()
    {
        $rules = static::rules();

        return Arr::except($rules, ['TERC_ID', 'PROV_ID']);
    }

    /**
     * Agrega los filtros a la consulta con los parámetros recibidos.
     *
     * @return Builder
     */
    public function scopeAddFilters($query, array $filters)
    {
        if (! empty($filters['fechaIni']) && ! empty($filters['fechaFin'])) {
            $query->whereBetween('APUN_FECHA', [$filters['fechaIni'], $filters['fechaFin']]);
        } else {
            if (! empty($filters['fechaIni'])) {
                $query->where('APUN_FECHA', '>=', $filters['fechaIni']);
            }

            if (! empty($filters['fechaFin'])) {
                $query->where('APUN_FECHA', '<=', $filters['fechaFin']);
            }
        }

        return $query;
    }

    /**
     * Retorna la última métrica registrada para el recurso de la orden.
     *
     * @return float
     */
    public function scopeMetricaLast($query, int $idOrdenRecurso)
    {
        // Identificar el recurso interviniente
        $RECU_ID = OrdenRecurso::select('RECURSOS.RECU_ID')
            ->join('TARIFAS', 'TARIFAS.TARI_ID', '=', 'ORDENESRECURSOS.TARI_ID')
            ->join('RECURSOS', 'RECURSOS.RECU_ID', '=', 'TARIFAS.RECU_ID')
            ->where('ORDENESRECURSOS.ORRE_ID', $idOrdenRecurso)
            ->first()->RECU_ID;
        // Identificar las tarifas donde intervierne el Recurso
        $arrIdsTarifas = Tarifa::select('TARI_ID')->where('RECU_ID', $RECU_ID)->distinct()->get()->toArray();
        // Identificar los ORRE_ID donde intervienen las tarifas
        $arrIdsOrdRecursos = OrdenRecurso::select('ORRE_ID')->whereIn('TARI_ID', $arrIdsTarifas)->distinct()->get()->pluck('ORRE_ID')->toArray();

        return (float) self::whereIn('ORRE_ID', $arrIdsOrdRecursos)->max('APUN_METRICAACTUAL') ?? 0;
    }

    public function tercero()
    {
        $foreingKey = 'TERC_ID';

        return $this->belongsTo(Tercero::class, $foreingKey);
    }

    public function proveedor()
    {
        $foreingKey = 'PROV_ID';

        return $this->belongsTo(Proveedor::class, $foreingKey);
    }

    public function ordenrecurso()
    {
        $foreingKey = 'ORRE_ID';

        return $this->belongsTo(OrdenRecurso::class, $foreingKey);
    }

    public function prefactura()
    {
        $foreingKey = 'PRFA_ID';

        return $this->belongsTo(Prefactura::class, $foreingKey);
    }

    public function prefacturaLote()
    {
        return $this->hasOneThrough(
            PrefacturaLote::class,
            Prefactura::class,
            'PRFA_ID',
            'PFLO_ID',
            'PRFA_ID',
            'PFLO_ID'
        );
    }

    public function tarifatercero()
    {
        $foreingKey = 'TATE_ID';

        return $this->belongsTo(TarifaTercero::class, $foreingKey);
    }
}

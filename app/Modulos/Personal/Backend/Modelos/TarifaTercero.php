<?php

namespace App\Modulos\Personal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;

class TarifaTercero extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TARIFASTERCEROS';

    protected $primaryKey = 'TATE_ID';

    protected $filterKey = 'TATE_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TATE_FECHACREADO';

    const UPDATED_AT = 'TATE_FECHAMODIFICADO';

    const DELETED_AT = 'TATE_FECHAELIMINADO';

    const TIPOSJORNADA = [
        'O' => 'ORDINAL',
        'D' => 'DOMINICAL',
        'F' => 'FESTIVO',
        'DC' => 'DOMINICAL COMPENSADO',
        'DF' => 'DOMINICAL FESTIVO',
    ];

    protected $appends = [
        'jornada',
    ];

    protected $fillable = [
        'TATG_ID',
        'TATE_TIPOJORNADA',
        'TATE_UNIDADES',
        'TATE_VALORTOTAL',
        'TATE_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'TATG_ID' => ['required', 'numeric'],
            'TATE_TIPOJORNADA' => [
                'required', 'max:2',
                'in:'.implode(',', array_keys(self::TIPOSJORNADA)),
                static::uniqueWith($id, ['TATG_ID', 'TATE_UNIDADES']),
            ],
            'TATE_UNIDADES' => ['required', 'numeric', 'between:1,16'],
            'TATE_VALORTOTAL' => ['required', 'numeric', 'between:1,9999999'],
            'TATE_OBSERVACIONES' => ['nullable', 'max:300'],
        ];
    }

    public function getJornadaAttribute()
    {
        return isset($this->TATE_TIPOJORNADA) ? self::TIPOSJORNADA[$this->TATE_TIPOJORNADA] : null;
    }

    /**
     * Retorna un array con las tarifas para el tercero, las cuales serán utilizadas en el selector de Apuntamiento.
     *
     * @param  Builder  $query
     * @param  int  $clienteId
     * @param  int  $contratoId
     * @param  string  $jornada
     * @return Response
     */
    public function scopeGetTarifas($query, $clienteId, $contratoId, $jornada)
    {
        $jornada = in_array($jornada, ['D', 'DF']) ? [$jornada, 'DC'] : [$jornada];

        $subquery = \DB::table('TARIFASTERCEROS_CLIENTES as ttc')
            ->join('TARIFASTERCEROS_GRUPOS as ttg', 'ttg.TATG_ID', '=', 'ttc.TATG_ID')
            ->select('ttc.TATG_ID', 'ttg.TATG_CODIGO', 'ttc.CLIE_ID', 'ttc.CLCO_ID')
            ->selectRaw(
                'ROW_NUMBER() OVER (
                                PARTITION BY ttc."CLIE_ID"
                                ORDER BY CASE WHEN ttc."CLCO_ID" IS NOT NULL THEN 1 ELSE 2 END
                            ) AS rn'
            )
            ->where('ttc.TATC_ACTIVO', true)
            ->where('ttc.CLIE_ID', $clienteId)
            ->whereRaw('(ttc."CLCO_ID" = ? OR ttc."CLCO_ID" IS NULL)', [$contratoId])
            ->orderBy('ttc.CLCO_ID');

        $arrTarifasTerceros = $query
            ->select(
                'TARIFASTERCEROS.TATE_ID',
                'TARIFASTERCEROS.TATG_ID',
                'TARIFASTERCEROS.TATE_TIPOJORNADA',
                'TARIFASTERCEROS.TATE_UNIDADES',
                'TARIFASTERCEROS.TATE_VALORTOTAL',
                \DB::raw('(CASE WHEN selected."CLCO_ID" IS NULL THEN \'(G)\' ELSE \'(\'||selected."TATG_CODIGO"||\')\' END) as "CONTRATO"')
            )
            ->joinSub(
                $subquery,
                'selected',
                'TARIFASTERCEROS.TATG_ID',
                '=',
                'selected.TATG_ID'
            )
            ->where(function ($query) {
                // Solo se retornan cuando son específicos de diferentes grupos o el global si no tiene específicos
                $query->where(function ($q) {
                    $q->where('selected.rn', 1)
                        ->whereNull('selected.CLCO_ID');
                })->orWhereNotNull('selected.CLCO_ID');
            })
            ->whereIn('TARIFASTERCEROS.TATE_TIPOJORNADA', $jornada)
            ->groupBy(
                'TARIFASTERCEROS.TATE_ID',
                'TARIFASTERCEROS.TATG_ID',
                'TARIFASTERCEROS.TATE_TIPOJORNADA',
                'TARIFASTERCEROS.TATE_UNIDADES',
                'TARIFASTERCEROS.TATE_VALORTOTAL',
                'CONTRATO',
            )
            ->get();

        // Convertimos los resultados a un array con claves
        $arrTarifasTerceros = $arrTarifasTerceros
            ->mapWithKeys(function ($tarifa) {
                return [$tarifa->TATE_ID => $tarifa->TATE_UNIDADES.' HORAS '.self::TIPOSJORNADA[$tarifa->TATE_TIPOJORNADA].' ($'.format_number($tarifa->TATE_VALORTOTAL).') '.$tarifa->CONTRATO];
            })
            ->toArray();

        return $arrTarifasTerceros;
    }

    public function grupo()
    {
        $foreingKey = 'TATG_ID';

        return $this->belongsTo(TarifaTerceroGrupo::class, $foreingKey);
    }

    public function apuntamientos()
    {
        $foreingKey = 'TATE_ID';

        return $this->hasMany(Apuntamiento::class, $foreingKey);
    }
}

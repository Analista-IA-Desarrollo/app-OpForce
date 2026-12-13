<?php

namespace App\Modulos\Facturacion\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Agricola\Backend\Modelos\OrdenRecurso;
use App\Modulos\Agricola\Backend\Modelos\Recurso;
use App\Modulos\Agricola\Backend\Modelos\Servicio;
use App\Modulos\Facturacion\Backend\Validaciones\Reglas\TarifaExistente;
use App\Modulos\Personal\Backend\Modelos\Cargo;
use App\Nucleo\Backend\Modelos\Cliente;
use App\Nucleo\Backend\Modelos\Proveedor;
use App\Nucleo\Backend\Modelos\UnidadMedida;
use App\Nucleo\Backend\Modelos\Zona;

class Tarifa extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TARIFAS';

    protected $primaryKey = 'TARI_ID';

    protected $filterKey = 'TARI_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TARI_FECHACREADO';

    const UPDATED_AT = 'TARI_FECHAMODIFICADO';

    const DELETED_AT = 'TARI_FECHAELIMINADO';

    protected $fillable = [
        'CARG_ID',
        'RECU_ID',
        'UNME_ID',
        'CLIE_ID',
        'CLCO_ID',
        'ZONA_ID',
        'SERV_ID',
        'TARI_UNIDAD',
        'TARI_VALOREMPLEADO',
        'TARI_VALORCOSTO',
        'TARI_VALORVENTA',
        'TARI_VALORPROVEEDOR',
        'TARI_OBSERVACIONES',
    ];

    protected $noUppercase = [
    ];

    public static function rules($id = 0)
    {
        return [
            'CLIE_ID' => [
                'required',
                new TarifaExistente,
                // static::uniqueWith($id, ['SERV_ID', 'ZONA_ID', 'RECU_ID', 'CARG_ID', 'UNME_ID', 'CLCO_ID']),
            ],
            'CARG_ID' => ['nullable', 'numeric'],
            'RECU_ID' => ['required', 'numeric'],
            'UNME_ID' => ['nullable', 'numeric'],
            'ZONA_ID' => ['nullable'],
            'SERV_ID' => ['required', 'numeric'],
            'CLCO_ID' => ['nullable', 'numeric'],
            'TARI_UNIDAD' => ['required', 'numeric'],
            'TARI_VALOREMPLEADO' => ['required', 'numeric'],
            'TARI_VALORCOSTO' => ['required', 'numeric'],
            'TARI_VALORVENTA' => ['required', 'numeric'],
            'TARI_VALORPROVEEDOR' => ['nullable', 'numeric'],
            'TARI_OBSERVACIONES' => ['nullable', 'max:300'],
        ];
    }

    public function scopeGetTarifas($query, $clienteId, $contratoId, $servId, $zonaId)
    {

        $subQryTarifas = \DB::table('TARIFAS as tt')
            ->select('tt.TARI_ID')
            ->selectRaw(
                'ROW_NUMBER() OVER (
                                PARTITION BY tt."RECU_ID", tt."UNME_ID" 
                                ORDER BY CASE 
                                    WHEN tt."ZONA_ID" IS NOT NULL THEN 1 
                                    ELSE 2 END
                            ) AS rn'
            )
            ->where('tt.CLIE_ID', $clienteId)
            ->where('tt.SERV_ID', $servId)
            ->whereRaw('(tt."ZONA_ID" = ? OR tt."ZONA_ID" IS NULL)', [$zonaId]);

        if ($contratoId) {
            $subQryTarifas = $subQryTarifas->where('tt.CLCO_ID', $contratoId);
        }

        $arrTarifasRecursos = $query->select([
            'TARIFAS.TARI_ID',
            'RECURSOS.RECU_ID',
            'RECURSOS.RECU_DESCRIPCION',
            'UNIDADES_MEDIDA.UNME_DESCRIPCION',
            \DB::raw('(CASE 
                    WHEN "TARIFAS"."ZONA_ID" IS NOT NULL THEN \'E\'
                    ELSE \'G\' END
                ) as "SCOPE"'),
            'CLIENTESCONTRATOS.CLCO_CODIGO',
            'TARIFAS.TARI_VALOREMPLEADO',
            'TARIFAS.TARI_VALORCOSTO',
            'TARIFAS.TARI_VALORVENTA',
            'TARIFAS.TARI_VALORPROVEEDOR',
        ])
            ->join('RECURSOS', 'RECURSOS.RECU_ID', '=', 'TARIFAS.RECU_ID')
            ->join('UNIDADES_MEDIDA', 'UNIDADES_MEDIDA.UNME_ID', '=', 'TARIFAS.UNME_ID')
            ->joinSub(
                $subQryTarifas,
                'selected',
                'TARIFAS.TARI_ID',
                '=',
                'selected.TARI_ID'
            )
            ->leftJoin('CLIENTESCONTRATOS', 'CLIENTESCONTRATOS.CLCO_ID', '=', 'TARIFAS.CLCO_ID')
            // ->where('selected.rn', 1)
            ->whereNull('TARIFAS.TARI_FECHAELIMINADO')
            ->where('TARIFAS.CLCO_ID', $contratoId)
            ->get();

        // Convertimos los resultados a un array con claves
        $arrTarifasRecursos = $arrTarifasRecursos
            ->mapWithKeys(function ($tarifa) {
                return [
                    $tarifa->TARI_ID => 'Cod.Tarifa: '.$tarifa->TARI_ID.'-'.$tarifa->RECU_DESCRIPCION.' '.$tarifa->UNME_DESCRIPCION.
                        ' (Scope '.$tarifa->SCOPE.')'.
                        ' (V.Emp: $'.$tarifa->TARI_VALOREMPLEADO.
                            ' V.Cos: $'.$tarifa->TARI_VALORCOSTO.
                            ' V.Ven: $'.$tarifa->TARI_VALORVENTA.
                            ' V.Prov: $'.$tarifa->TARI_VALORPROVEEDOR.
                        ')',
                ];
            })
            ->toArray();

        return $arrTarifasRecursos;
    }

    public function cargo()
    {
        $foreingKey = 'CARG_ID';

        return $this->belongsTo(Cargo::class, $foreingKey);
    }

    public function recurso()
    {
        $foreingKey = 'RECU_ID';

        return $this->belongsTo(Recurso::class, $foreingKey);
    }

    public function unidadmedida()
    {
        $foreingKey = 'UNME_ID';

        return $this->belongsTo(UnidadMedida::class, $foreingKey);
    }

    public function cliente()
    {
        $foreingKey = 'CLIE_ID';

        return $this->belongsTo(Cliente::class, $foreingKey);
    }

    public function clientecontrato()
    {
        $foreingKey = 'CLCO_ID';

        return $this->belongsTo(ClienteContrato::class, $foreingKey);
    }

    public function zona()
    {
        $foreingKey = 'ZONA_ID';

        return $this->belongsTo(Zona::class, $foreingKey);
    }

    public function servicio()
    {
        $foreingKey = 'SERV_ID';

        return $this->belongsTo(Servicio::class, $foreingKey);
    }

    public function proveedor()
    {
        $foreingKey = 'PROV_ID';

        return $this->belongsTo(Proveedor::class, $foreingKey);
    }

    public function ordenesrecursos()
    {
        $foreingKey = 'TARI_ID';

        return $this->hasMany(OrdenRecurso::class, $foreingKey);
    }
}

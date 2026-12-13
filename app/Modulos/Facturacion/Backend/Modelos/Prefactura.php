<?php

namespace App\Modulos\Facturacion\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Facturacion\Backend\Eventos\PrefacturaCreated;
use App\Modulos\Facturacion\Backend\Eventos\PrefacturaCreating;
use App\Modulos\Facturacion\Backend\Eventos\PrefacturaEnabled;
use App\Nucleo\Backend\Modelos\Cliente;

class Prefactura extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'PREFACTURAS';

    protected $primaryKey = 'PRFA_ID';

    protected $filterKey = 'PRFA_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PRFA_FECHACREADO';

    const UPDATED_AT = 'PRFA_FECHAMODIFICADO';

    const DELETED_AT = 'PRFA_FECHAELIMINADO';

    protected $dispatchesEvents = [
        'creating' => PrefacturaCreating::class,
        'created' => PrefacturaCreated::class,
        // 'updating' => PrefacturaEnabled::class,
    ];

    protected $casts = [
        'PFLO_FECHADESDE' => 'date:Y-m-d',
        'PRFA_FECHAPREFACTURADO' => 'datetime',
        'PRFA_FECHAACEPTACION' => 'datetime',
    ];

    protected $appends = ['status'];

    protected $fillable = [
        'PFLO_ID',
        'CLIE_ID',
        'CLCO_ID',
        'PRFA_COUNTAPUNTAMIENTOS',
        'PRFA_SUMVALORVENTA',
        'PRFA_FECHAPREFACTURADO',
        'PRFA_CODIGO',
        'PRFA_FECHAACEPTACION',
        'PRFA_CODIGO_DIAN',
        'PRFA_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'PFLO_ID' => ['required', 'numeric'],
            'CLIE_ID' => ['required', 'numeric'],
            'CLCO_ID' => ['nullable', 'numeric'],
            'PRFA_SUMVALORVENTA' => ['required', 'numeric', 'gt:0'],
            'PRFA_FECHAPREFACTURADO' => ['nullable', 'date'],
            'PRFA_CODIGO' => ['nullable'],
            'PRFA_FECHAACEPTACION' => ['nullable', 'date'],
            'PRFA_CODIGO_DIAN' => ['nullable'],
            'PRFA_OBSERVACIONES' => ['nullable', 'max:300'],
        ];
    }

    public function getStatusAttribute()
    {
        $states = [
            'PRFA_FECHAELIMINADO' => ['danger', 'Cancelado'],
            'PRFA_FECHAACEPTACION' => ['success', 'Finalizado'],
            'PRFA_FECHAPREFACTURADO' => ['warning', 'Pendiente'],
        ];

        foreach ($states as $attribute => $status) {
            if (isset($this->$attribute)) {
                return $status;
            }
        }

        return ['info', 'Iniciado']; // Estado por defecto
    }

    public function lote()
    {
        $foreingKey = 'PFLO_ID';

        return $this->belongsTo(PrefacturaLote::class, $foreingKey);
    }

    public function cliente()
    {
        $foreingKey = 'CLIE_ID';

        return $this->belongsTo(Cliente::class, $foreingKey);
    }

    public function contrato()
    {
        $foreingKey = 'CLCO_ID';

        return $this->belongsTo(ClienteContrato::class, $foreingKey);
    }

    public function apuntamientos()
    {
        $foreingKey = 'PRFA_ID';

        return $this->hasMany(Apuntamiento::class, $foreingKey);
    }

    public function markAsApproved()
    {
        $this->update(['PRFA_FECHAACEPTACION' => now()]);
    }

    public function markAsDeclined()
    {
        if (! \Auth::user()) {
            $this->PRFA_ELIMINADOPOR = 'cliente';
        }
        $this->delete();
    }

    /**
     * Adicionar acciones al evento disparado en la modificación del modelo.
     *
     * @return void
     */
    protected static function addEventUpdating($prefactura)
    {
        if ($prefactura->wasChanged('PRFA_FECHAPREFACTURADO')) {
            event(new PrefacturaEnabled($prefactura));
        }
    }
}

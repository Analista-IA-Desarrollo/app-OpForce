<?php

namespace App\Modulos\Activos\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Mantenimiento\Backend\Modelos\Plan;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Proveedor;

class OrdenTrabajo extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'ORDENES_TRABAJOS';

    protected $primaryKey = 'ORTR_ID';

    protected $filterKey = 'ORTR_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ORTR_FECHACREADO';

    const UPDATED_AT = 'ORTR_FECHAMODIFICADO';

    const DELETED_AT = 'ORTR_FECHAELIMINADO';

    protected $appends = ['id_mask', 'is_editable', 'is_approved', 'insumos_completos', 'compras_pendientes_count', 'class_status'];

    protected $fillable = [
        'ORTR_DESCRIPCION',
        'ORTR_FECHAESTIMADA',
        'ORTR_FECHAEJECUCION',
        'ORTR_ESTADO',
        'ORTR_ACTA',
        'ORTR_OBSERVACIONES',
        'ACFI_ID',
        'ORTR_INSUMOSCHECK',
        'ORTR_FECHARECIBIDO',
        'ORTR_EXTERNOCHECK',
        'PROV_ID',
        'ORTR_FECHATENTATIVA',
        'ORTR_FECHAREAL',
        'ORTR_NOMBRERECIBE',
        'ORTR_CORREORECIBE',
        // Mantenimiento
        'ORTR_TIPO',
        'MTPL_ID',
        'ORTR_LECTURA',
        'ORTR_ORIGEN',
        'ORTR_ORIGENID',
        'ORTR_PRIORIDAD',
        'ORTR_TECNICO',
        'TERC_ID',
        'ORTR_COSTOMANOOBRA',
        'ORTR_HORASPARADA',
        'ORTR_FALLA',
        'ORTR_CHECKLIST',
        'ORTR_FECHACIERRE',
    ];

    protected $casts = [
        'ORTR_CHECKLIST' => 'array',
        'ORTR_FECHACIERRE' => 'datetime',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'ORTR_DESCRIPCION' => ['max:1000', 'required'],
            'ORTR_FECHAESTIMADA' => ['date', 'required'],
            'ORTR_FECHAEJECUCION' => ['date', 'nullable'],
            'ORTR_ESTADO' => ['max:100', 'required', 'in:EN PROCESO,CONFIRMADA,POR AUTORIZAR,APROBADA,RECHAZADA'],
            'ORTR_ACTA' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:10240'],
            'ORTR_OBSERVACIONES' => ['max:300', 'nullable'],
            'ACFI_ID' => ['numeric', 'required'],
            'ORTR_FECHARECIBIDO' => ['date', 'nullable'],
            'PROV_ID' => ['numeric', 'nullable'],
            'ORTR_FECHATENTATIVA' => ['date', 'nullable'],
            'ORTR_FECHAREAL' => ['date', 'nullable'],
            'ORTR_NOMBRERECIBE' => ['max:50', 'nullable'],
            'ORTR_CORREORECIBE' => ['max:50', 'nullable'],
        ];

        return $rules;
    }

    public function getIdMaskAttribute()
    {
        return str_pad($this->ORTR_ID, 6, '0', STR_PAD_LEFT);
    }

    public function getIsEditableAttribute()
    {
        return $this->ORTR_ESTADO === 'EN PROCESO' || $this->ORTR_ESTADO === 'CONFIRMADA';
    }

    public function getIsApprovedAttribute()
    {
        return $this->ORTR_ESTADO === 'APROBADA';
    }

    public function getComprasPendientesCountAttribute()
    {
        if ($this->exists) {
            $this->loadCount([
                'insumos',
                'insumos as compras_pendientes' => function ($query) {
                    $query->whereNotNull('PROV_ID')
                        ->whereNotNull('MAIN_VALORUNITARIO')
                        ->whereNotNull('MAIN_CANTIDADCOMPRA')
                        ->whereNotNull('MAIN_VALORIVA')
                        ->whereNotNull('MAIN_VALORTOTAL');
                },
            ]);

            return $this->insumos_count - $this->compras_pendientes;
        }

        return -1;
    }

    public function getInsumosCompletosAttribute()
    {
        return $this->insumos->count() > 0 && $this->compras_pendientes_count == 0;
    }

    public function getClassStatusAttribute()
    {
        $status = 'default';
        switch ($this->ORTR_ESTADO) {
            case 'CONFIRMADA':
                $status = 'default';
                break;
            case 'POR AUTORIZAR':
                $status = 'warning';
                break;
            case 'APROBADA':
                $status = 'success';
                break;
            case 'RECHAZADA':
                $status = 'danger';
                break;
        }

        return $status;
    }

    public function scopeCompletoCompras($query)
    {
        return $query->join('MANTENIMIENTOS_INSUMOS', 'MANTENIMIENTOS_INSUMOS.ORTR_ID', '=', 'ORDENES_TRABAJOS.ORTR_ID')
            ->whereNotNull('PROV_ID')
            ->whereNotNull('MAIN_VALORUNITARIO')
            ->whereNotNull('MAIN_CANTIDADCOMPRA')
            ->whereNotNull('MAIN_VALORIVA')
            ->whereNotNull('MAIN_VALORTOTAL')
            ->count();
    }

    public function scopeCompletoProveedor($query, $ORTR_ID)
    {
        return $query->join('MANTENIMIENTOS_INSUMOS', 'MANTENIMIENTOS_INSUMOS.ORTR_ID', '=', 'ORDENES_TRABAJOS.ORTR_ID')
            ->where('MANTENIMIENTOS_INSUMOS.ORTR_ID', $ORTR_ID)
            ->where('ORTR_ESTADO', 'APROBADA')
            ->whereNotNull('MANTENIMIENTOS_INSUMOS.PROV_ID')
            ->whereNotNull('MAIN_VALORTOTAL')
            ->groupBy('MANTENIMIENTOS_INSUMOS.ORTR_ID', 'MANTENIMIENTOS_INSUMOS.PROV_ID')
            ->get([
                'MANTENIMIENTOS_INSUMOS.ORTR_ID',
                'MANTENIMIENTOS_INSUMOS.PROV_ID',
                \DB::raw('SUM("MAIN_VALORTOTAL") as "MAIN_VALORTOTAL"'),
            ]);
    }

    public function activoficha()
    {
        $foreingKey = 'ACFI_ID';

        return $this->belongsTo(ActivoFicha::class, $foreingKey);
    }

    public function insumos()
    {
        $foreingKey = 'ORTR_ID';

        return $this->hasMany(MantenimientoInsumo::class, $foreingKey);
    }

    public function ordenescompras()
    {
        $foreingKey = 'ORTR_ID';

        return $this->hasMany(OrdenCompra::class, $foreingKey);
    }

    public function proveedor()
    {
        $foreingKey = 'PROV_ID';

        return $this->belongsTo(Proveedor::class, $foreingKey);
    }

    /* ---------------------------------------------------- Mantenimiento */

    public function plan()
    {
        return $this->belongsTo(Plan::class, 'MTPL_ID', 'MTPL_ID');
    }

    public function tecnicoInterno()
    {
        return $this->belongsTo(Tercero::class, 'TERC_ID', 'TERC_ID');
    }

    /** OT de mantenimiento abiertas: sin cierre y no rechazadas. */
    public function scopeAbiertas($query)
    {
        return $query->whereNull('ORTR_FECHACIERRE')->where('ORTR_ESTADO', '<>', 'RECHAZADA');
    }

    public function getEstaCerradaAttribute(): bool
    {
        return $this->ORTR_FECHACIERRE !== null;
    }
}

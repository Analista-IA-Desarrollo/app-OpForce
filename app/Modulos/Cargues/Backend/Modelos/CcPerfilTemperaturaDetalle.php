<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Validation\Rule;

class CcPerfilTemperaturaDetalle extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_PERFILES_TEMPERATURAS_DETALLES';

    protected $primaryKey = 'PTDE_ID';

    protected $filterKey = 'PTDE_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PTDE_FECHACREADO';

    const UPDATED_AT = 'PTDE_FECHAMODIFICADO';

    const DELETED_AT = 'PTDE_FECHAELIMINADO';

    protected $fillable = [
        'PETE_ID',
        'LOTE_ID',
        'PTDE_LOTE',
        'PROD_ID',
        'PTDE_FECHA',
        'PTDE_HORA',
        'PTDE_CANTIDAD_MUESTRAS',
        'PTDE_TEMP_OBJETIVO',
        'PTDE_TEMP_AMBIENTE',
        'PTDE_PROMEDIO',
        'PTDE_RESPONSABLE',

    ];

    protected static function booted()
    {
        // ModelWithSoftDeletes (via ModelTrait) ya define su propio
        // booted() que rellena automáticamente PTDE_CREADOPOR /
        // PTDE_MODIFICADOPOR al crear/editar. Hay que llamarlo siempre
        // que se declare un booted() propio, o ese comportamiento se
        // pierde por completo.
        parent::booted();

        // La Temperatura Objetivo no se escribe a mano: se calcula sola
        // a partir del Producto elegido en esta línea (si el producto
        // no tiene una temperatura objetivo configurada, queda en
        // null).
        static::saving(function ($detalle) {
            if ($detalle->PROD_ID) {
                $detalle->PTDE_TEMP_OBJETIVO = optional(
                    CcProducto::find($detalle->PROD_ID)
                )->PROD_TEMPERATURA_OBJETIVO;
            }
        });
    }

    public function perfil()
    {
        return $this->belongsTo(
            CcPerfilTemperatura::class,
            'PETE_ID',
            'PETE_ID'
        );
    }

    public function lote()
    {
        return $this->belongsTo(
            CcLote::class,
            'LOTE_ID',
            'LOTE_ID'
        );
    }

    public function producto()
    {
        return $this->belongsTo(
            CcProducto::class,
            'PROD_ID',
            'PROD_ID'
        );
    }

    public function muestras()
    {
        return $this->hasMany(
            CcMuestraTemperatura::class,
            'PTDE_ID',
            'PTDE_ID'
        )->orderBy('MTEM_NUMERO');
    }

    public static function rules($id = 0)
    {
        $rules = [
            'PETE_ID' => ['required', 'numeric'],
            'LOTE_ID' => ['nullable', 'numeric', Rule::exists('CC_LOTES', 'LOTE_ID')->whereNull('LOTE_FECHAELIMINADO')],
            'PTDE_LOTE' => ['required', 'string', 'max:150'],
            'PROD_ID' => ['required', 'numeric', Rule::exists('CC_PRODUCTOS', 'PROD_ID')->whereNull('PROD_FECHAELIMINADO')],
            'PTDE_FECHA' => ['required', 'date'],
            'PTDE_HORA' => ['nullable', 'string', 'max:10'],
            'PTDE_CANTIDAD_MUESTRAS' => ['required', 'integer'],
            'PTDE_TEMP_OBJETIVO' => ['nullable', 'numeric'],
            'PTDE_TEMP_AMBIENTE' => ['nullable', 'numeric'],
            'PTDE_RESPONSABLE' => ['nullable', 'string', 'max:150'],
        ];

        return $rules;
    }
}

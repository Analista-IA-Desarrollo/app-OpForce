<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcTerceroPlanta extends ModelWithSoftDeletes
{
    use HasFactory;

    protected $table = 'CC_TERCEROS_PLANTAS';

    protected $primaryKey = 'CTP_ID';

    protected $filterKey = 'CTP_ID';

    const CREATED_AT = 'CTPL_FECHACREADO';

    const UPDATED_AT = 'CTPL_FECHAMODIFICADO';

    const DELETED_AT = 'CTPL_FECHAELIMINADO';

    protected $fillable = [
        'TERC_ID',
        'PLNT_ID',
        'CTP_TIPO_PERSONAL',
        'CTP_ESTADO',
        'CTP_OBSERVACIONES',
    ];

    public static function rules($id = 0)
    {
        return [
            'TERC_ID' => [
                'required',
                'numeric',
            ],

            'PLNT_ID' => [
                'required',
                'numeric',
            ],

            'CTP_ESTADO' => [
                'required',
                'in:ACTIVO,INACTIVO',
            ],

            'CTP_OBSERVACIONES' => [
                'nullable',
                'string',
                'max:300',
            ],
            'CTP_TIPO_PERSONAL' => [
                'required',
                'in:AUXILIAR,ADMINISTRATIVO',
            ],
        ];
    }

    /**
     * Manejo de trazabilidad específico para CTPL.
     */
    protected static function booted()
    {
        static::creating(function ($model) {

            $model->CTPL_CREADOPOR = auth()->check()
                ? auth()->user()->username
                : 'SYSTEM';

            return true;
        });

        static::updating(function ($model) {

            $model->CTPL_MODIFICADOPOR = auth()->check()
                ? auth()->user()->username
                : 'SYSTEM';

            return true;
        });
    }

    /**
     * Tercero / auxiliar asociado.
     */
    public function tercero()
    {
        return $this->belongsTo(
            Tercero::class,
            'TERC_ID',
            'TERC_ID'
        );
    }

    /**
     * Planta SANIMAX asociada.
     */
    public function planta()
    {
        return $this->belongsTo(
            CcPlanta::class,
            'PLNT_ID',
            'PLNT_ID'
        );
    }
}

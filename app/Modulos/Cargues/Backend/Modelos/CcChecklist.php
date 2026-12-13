<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcChecklist extends ModelWithSoftDeletes
{
    use HasFactory;

    protected $table = 'CC_CHECKLISTS';

    protected $primaryKey = 'CHEK_ID';

    protected $filterKey = 'CHEK_ID';

    const CREATED_AT = 'CHEK_FECHACREADO';

    const UPDATED_AT = 'CHEK_FECHAMODIFICADO';

    const DELETED_AT = 'CHEK_FECHAELIMINADO';

    protected $fillable = [
        'CARG_ID',
        'CHEK_FECHA',
        'CHEK_DIA',
        'CHEK_CONDUCTOR',
        'CHEK_CELULAR',
        'CHEK_PROCESO',
        'CHEK_PESO_BASCULA_FINAL',
        'CHEK_PESO_BASCULA_INICIAL',
        'CHEK_PESO_NETO',
        'CHEK_INSPECCION_VEHICULO',
        'CHEK_ESP_11',
        'CHEK_ESP_12',
        'CHEK_ESP_13',
        'CHEK_ESP_14',
        'CHEK_ESP_15',
        'CHEK_ESP_16',
        'CHEK_ESP_21',
        'CHEK_ESP_22',
        'CHEK_ESP_23',
        'CHEK_ESP_24',
        'CHEK_ESP_25',
        'CHEK_ESP_26',
        'CHEK_ESP_27',
        'CHEK_ESP_27_CUAL',
        'CHEK_ESP_31',
        'CHEK_ESP_32',
        'CHEK_ESP_33',
        'CHEK_ESP_34',
        'CHEK_ESP_41',
        'CHEK_COMENTARIOS',
        'CHEK_OBSERVACIONES',
        'CHEK_RESP_CARGUE_NOMBRE',
        'CHEK_RESP_CARGUE_FIRMA',
        'CHEK_ESTADO',
    ];

    public function cargue()
    {
        return $this->belongsTo(
            CcCargue::class,
            'CARG_ID',
            'CARG_ID'
        );
    }

    public function lotes()
    {
        return $this->hasMany(
            CcChecklistLote::class,
            'CHEK_ID',
            'CHEK_ID'
        );
    }

    public function temperaturas()
    {
        return $this->hasMany(
            CcChecklistTemperatura::class,
            'CHEK_ID',
            'CHEK_ID'
        );
    }

    public static function rules($id = 0)
    {
        $rules = [
            'CARG_ID' => ['required', 'integer'],
            'CHEK_FECHA' => ['nullable', 'date'],
            'CHEK_DIA' => ['nullable', 'string', 'max:50'],
            'CHEK_CONDUCTOR' => ['nullable', 'string', 'max:150'],
            'CHEK_CELULAR' => ['nullable', 'string', 'max:30'],
            'CHEK_PROCESO' => ['nullable', 'string', 'max:150'],
            'CHEK_PESO_BASCULA_FINAL' => ['required', 'numeric', 'min:0'],
            'CHEK_PESO_BASCULA_INICIAL' => ['required', 'numeric', 'min:0'],
            'CHEK_PESO_NETO' => ['nullable', 'numeric'],
            'CHEK_INSPECCION_VEHICULO' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_11' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_12' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_13' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_14' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_15' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_16' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_21' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_22' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_23' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_24' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_25' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_26' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_27' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_27_CUAL' => ['nullable', 'string', 'max:150'],
            'CHEK_ESP_31' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_32' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_33' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_34' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_ESP_41' => ['nullable', 'string', 'in:SI,NO'],
            'CHEK_COMENTARIOS' => ['nullable', 'string', 'max:500'],
            'CHEK_OBSERVACIONES' => ['nullable', 'string'],
            'CHEK_RESP_CARGUE_NOMBRE' => ['nullable', 'string', 'max:150'],
            'CHEK_ESTADO' => ['required', 'string', 'max:50'],
        ];

        return $rules;
    }
}

<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcChecklistTemperatura extends ModelWithSoftDeletes
{
    use HasFactory;

    protected $table = 'CC_CHECKLIST_TEMPERATURAS';

    protected $primaryKey = 'CKTE_ID';

    protected $filterKey = 'CKTE_ID';

    const CREATED_AT = 'CKTE_FECHACREADO';

    const UPDATED_AT = 'CKTE_FECHAMODIFICADO';

    const DELETED_AT = 'CKTE_FECHAELIMINADO';

    protected $fillable = [
        'CHEK_ID',
        'LOTE_ID',
        'CKTE_TAMANO_LOTE',
        'CKTE_N_MUESTRAS',
        'CKTE_T_AMBIENTE',
        'CKTE_T1',
        'CKTE_T2',
        'CKTE_T3',
        'CKTE_T4',
        'CKTE_T5',
        'CKTE_T6',
        'CKTE_T7',
        'CKTE_T8',
        'CKTE_T9',
        'CKTE_T10',
        'CKTE_RESPONSABLE_NOMBRE',
        'CKTE_RESPONSABLE_FIRMA',
    ];

    public function checklist()
    {
        return $this->belongsTo(
            CcChecklist::class,
            'CHEK_ID',
            'CHEK_ID'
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

    public static function rules($id = 0)
    {
        $rules = [
            'CHEK_ID' => ['required', 'integer'],
            'LOTE_ID' => ['required', 'integer'],
            'CKTE_TAMANO_LOTE' => ['nullable', 'string', 'max:50'],
            'CKTE_N_MUESTRAS' => ['nullable', 'integer'],
            'CKTE_T_AMBIENTE' => ['nullable', 'numeric'],
            'CKTE_T1' => ['nullable', 'numeric'],
            'CKTE_T2' => ['nullable', 'numeric'],
            'CKTE_T3' => ['nullable', 'numeric'],
            'CKTE_T4' => ['nullable', 'numeric'],
            'CKTE_T5' => ['nullable', 'numeric'],
            'CKTE_T6' => ['nullable', 'numeric'],
            'CKTE_T7' => ['nullable', 'numeric'],
            'CKTE_T8' => ['nullable', 'numeric'],
            'CKTE_T9' => ['nullable', 'numeric'],
            'CKTE_T10' => ['nullable', 'numeric'],
            'CKTE_RESPONSABLE_NOMBRE' => ['nullable', 'string', 'max:150'],
        ];

        return $rules;
    }
}

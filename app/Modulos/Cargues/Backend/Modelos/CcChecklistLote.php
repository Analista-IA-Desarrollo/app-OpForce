<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcChecklistLote extends ModelWithSoftDeletes
{
    use HasFactory;

    protected $table = 'CC_CHECKLIST_LOTES';

    protected $primaryKey = 'CKLO_ID';

    protected $filterKey = 'CKLO_ID';

    const CREATED_AT = 'CKLO_FECHACREADO';

    const UPDATED_AT = 'CKLO_FECHAMODIFICADO';

    const DELETED_AT = 'CKLO_FECHAELIMINADO';

    protected $fillable = [
        'CHEK_ID',
        'LOTE_ID',
        'CKLO_UBICACION',
        'CKLO_SALDO',
        'CKLO_TMAX_PROM',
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
            'CKLO_UBICACION' => ['nullable', 'string', 'in:CARPAS,BODEGA'],
            'CKLO_SALDO' => ['nullable', 'string', 'max:50'],
            'CKLO_TMAX_PROM' => ['nullable', 'string', 'max:50'],
        ];

        return $rules;
    }
}

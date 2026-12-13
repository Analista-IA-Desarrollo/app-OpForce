<?php

namespace App\Modulos\Tramites\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

class TramiteCampo extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'TRAMITESCAMPOS';

    protected $primaryKey = 'TRCA_ID';

    protected $filterKey = 'TRCA_NOMBRE';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TRCA_FECHACREADO';

    const UPDATED_AT = 'TRCA_FECHAMODIFICADO';

    const DELETED_AT = 'TRCA_FECHAELIMINADO';

    protected $fillable = [
        'TRFA_ID',
        'TRCA_LABEL',
        'TRCA_NAME',
        'TRCA_DESCRIPTION',
        'TRCA_TYPE',
        'TRCA_REQUIRED',
        'TRCA_SIZE',
        'TRCA_LENGTH',
        'TRCA_ORDER',
        'TRCA_ISDECISIVE',
        'TRCA_DECISIVEVALUE',
        'TRCA_ISDATASTATIC',
        'TRCA_DATASTATIC',
        'TRCA_MODELDATA',
        'TRCA_ARRAYDATA',
        'TRCA_ISDEPENDENT',
        'TRCA_URLDEPENDENT',
        'TRCA_FIELDDEPENDENT',
        'TRCA_SEARCHNAME',
    ];

    protected $noUppercase = [
        'TRCA_LABEL',
        'TRCA_DESCRIPTION',
        'TRCA_TYPE',
        'TRCA_SIZE',
        'TRCA_MODELDATA',
        'TRCA_ARRAYDATA',
        'TRCA_URLDEPENDENT',
        'TRCA_FIELDDEPENDENT',
        'TRCA_SEARCHNAME',
    ];

    public static function rules($id = 0)
    {
        return [
            'TRFA_ID' => ['required'],
            'TRCA_LABEL' => ['max:100', 'required'],
            'TRCA_NAME' => ['max:50', 'required'],
            'TRCA_DESCRIPTION' => ['max:500', 'nullable'],
            'TRCA_TYPE' => ['max:50', 'required'],
            'TRCA_REQUIRED' => ['max:2', 'required'],
            'TRCA_SIZE' => ['max:100', 'required'],
            'TRCA_LENGTH' => ['numeric', 'required'],
            'TRCA_ORDER' => ['numeric', 'required'],
            'TRCA_ISDECISIVE' => ['max:2', 'nullable'],
            'TRCA_DECISIVEVALUE' => ['max:10', 'nullable'],
            'TRCA_ISDATASTATIC' => ['max:2', 'nullable'],
            'TRCA_DATASTATIC' => ['max:100', 'nullable'],
            'TRCA_MODELDATA' => ['max:50', 'nullable'],
            'TRCA_ARRAYDATA' => ['max:50', 'nullable'],
            'TRCA_ISDEPENDENT' => ['max:2', 'nullable'],
            'TRCA_URLDEPENDENT' => ['max:50', 'nullable'],
            'TRCA_FIELDDEPENDENT' => ['max:50', 'nullable'],
            'TRCA_SEARCHNAME' => ['max:50', 'nullable'],
        ];
    }

    public function tramitefase()
    {
        $foreingKey = 'TRFA_ID';

        return $this->belongsTo(TramiteFase::class, $foreingKey);
    }

    public function tramitesdatos()
    {
        $foreingKey = 'TRCA_ID';

        return $this->hasMany(TramiteDato::class, $foreingKey);
    }
}

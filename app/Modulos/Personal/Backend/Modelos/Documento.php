<?php

namespace App\Modulos\Personal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Validation\Rule;

class Documento extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'DOCUMENTOS';

    protected $primaryKey = 'DOCU_ID';

    protected $filterKey = 'DOCU_TIPOESTUDIO';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'DOCU_FECHACREADO';

    const UPDATED_AT = 'DOCU_FECHAMODIFICADO';

    const DELETED_AT = 'DOCU_FECHAELIMINADO';

    // Modelos que requieren carga de documentos
    const MODELOS = ['ActivoFicha', 'OrdenTrabajo'];

    protected $noUppercase = ['DOCU_MODELO'];

    protected $fillable = [
        'DOCU_TIPO',
        'DOCU_MODELO',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'DOCU_TIPO' => ['required', 'max:100', static::unique($id, 'DOCU_TIPO')],
            'DOCU_MODELO' => ['required', 'max:20', Rule::in(self::MODELOS)],
        ];

        return $rules;
    }
}

<?php

namespace App\Models;

class SelectorOpcion extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'SELECTORES_OPCIONES';

    protected $primaryKey = 'SEOP_ID';

    protected $filterKey = 'SEOP_TEXT';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'SEOP_FECHACREADO';

    const UPDATED_AT = 'SEOP_FECHAMODIFICADO';

    const DELETED_AT = 'SEOP_FECHAELIMINADO';

    protected $fillable = [
        'SELE_ID',
        'SEOP_VALUE',
        'SEOP_TEXT',
        'SEOP_ENABLED',
    ];

    protected $noUppercase = [
        'SEOP_TEXT',
    ];

    public static function rules($id = 0)
    {
        return [
            'SELE_ID' => ['required', 'numeric'],
            'SEOP_VALUE' => ['max:20'],
            'SEOP_TEXT' => ['max:100'],
            'SEOP_ENABLED' => ['in:true,false,1,0,ON,OFF'],
        ];
    }

    public function selector()
    {
        $foreingKey = 'SELE_ID';

        return $this->belongsTo(Selector::class, $foreingKey);
    }
}

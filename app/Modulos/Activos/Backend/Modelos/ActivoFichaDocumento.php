<?php

namespace App\Modulos\Activos\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Personal\Backend\Modelos\Documento;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class ActivoFichaDocumento extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'ACTIVOSFICHAS_DOCUMENTOS';

    protected $primaryKey = 'ACFD_ID';

    protected $filterKey = 'DOCU_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ACFD_FECHACREADO';

    const UPDATED_AT = 'ACFD_FECHAMODIFICADO';

    const DELETED_AT = 'ACFD_FECHAELIMINADO';

    protected $fillable = [
        'ACFI_ID',
        'DOCU_ID',
        'ACFD_FECHAEXPEDICION',
        'ACFD_FECHAVENCIMIENTO',
        'ACFD_FILENAME',
    ];

    public static function rules($id = 0)
    {
        return [
            'ACFI_ID' => ['required'],
            'DOCU_ID' => ['required', static::uniqueWith($id, ['DOCU_ID', 'ACFI_ID'])],
            'ACFD_FECHAEXPEDICION' => ['required'],
            'ACFD_FECHAVENCIMIENTO' => ['nullable'],
            'ACFD_FILENAME' => ['mimetypes:application/pdf,image/jpeg,image/png,', 'max:5024'],
        ];
    }

    public function activoficha()
    {
        $foreingKey = 'ACFI_ID';

        return $this->belongsTo(ActivoFicha::class, $foreingKey);
    }

    public function documento()
    {
        $foreingKey = 'DOCU_ID';

        return $this->belongsTo(Documento::class, $foreingKey);
    }
}

<?php

namespace App\Modulos\Activos\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Personal\Backend\Modelos\Documento;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class OrdenTrabajoDocumento extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'ORDENESTRABAJOS_DOCUMENTOS';

    protected $primaryKey = 'ORTD_ID';

    protected $filterKey = 'DOCU_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ORTD_FECHACREADO';

    const UPDATED_AT = 'ORTD_FECHAMODIFICADO';

    const DELETED_AT = 'ORTD_FECHAELIMINADO';

    protected $fillable = [
        'ORTR_ID',
        'DOCU_ID',
        'ORTD_FECHAEXPEDICION',
        'ORTD_FECHAVENCIMIENTO',
        'ORTD_FILENAME',
    ];

    public static function rules($id = 0)
    {
        return [
            'ORTR_ID' => ['required'],
            'DOCU_ID' => ['required', static::uniqueWith($id, ['DOCU_ID', 'ORTR_ID'])],
            'ORTD_FECHAEXPEDICION' => ['required'],
            'ORTD_FECHAVENCIMIENTO' => ['nullable'],
            'ORTD_FILENAME' => ['mimetypes:application/pdf,image/jpeg,image/png,', 'max:5024'],
        ];
    }

    public function ordentrabajo()
    {
        $foreingKey = 'ORTR_ID';

        return $this->belongsTo(OrdenTrabajo::class, $foreingKey);
    }

    public function documento()
    {
        $foreingKey = 'DOCU_ID';

        return $this->belongsTo(Documento::class, $foreingKey);
    }
}

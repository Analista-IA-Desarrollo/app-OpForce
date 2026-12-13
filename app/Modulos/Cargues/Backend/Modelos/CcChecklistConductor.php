<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class CcChecklistConductor extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'CC_CHECKLIST_CONDUCTORES';

    protected $primaryKey = 'CDCT_ID';

    protected $filterKey = 'CDCT_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'CDCT_FECHACREADO';

    const UPDATED_AT = 'CDCT_FECHAMODIFICADO';

    const DELETED_AT = 'CDCT_FECHAELIMINADO';

    protected $fillable = [
        'CDCT_NOMBRE',
    ];

    public static function rules($id = 0)
    {
        return [
            'CDCT_NOMBRE' => ['required', 'string', 'max:150', static::unique($id, 'CDCT_NOMBRE')],
        ];
    }

    /**
     * Busca un conductor por nombre (sin importar mayúsculas/minúsculas
     * ni espacios de más) o lo crea si es la primera vez que se
     * escribe ese nombre en el Check List.
     *
     * @param  string  $nombre
     * @return static|null
     */
    public static function buscarOCrearPorNombre($nombre)
    {
        $nombre = trim((string) $nombre);

        if ($nombre === '') {
            return null;
        }

        $nombre = mb_strtoupper($nombre);

        return static::firstOrCreate(['CDCT_NOMBRE' => $nombre]);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Log;

class Selector extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'SELECTORES';

    protected $primaryKey = 'SELE_ID';

    protected $filterKey = 'SELE_LABEL';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'SELE_FECHACREADO';

    const UPDATED_AT = 'SELE_FECHAMODIFICADO';

    const DELETED_AT = 'SELE_FECHAELIMINADO';

    protected $fillable = [
        'SELE_NAME',
        'SELE_LABEL',
        'SELE_TEXTHELP',
    ];

    protected $noUppercase = [
        'SELE_LABEL',
        'SELE_TEXTHELP',
    ];

    public static function rules($id = 0)
    {
        return [
            'SELE_NAME' => ['required', 'max:50', static::unique($id, 'SELE_NAME')],
            'SELE_LABEL' => ['required', 'max:50'],
            'SELE_TEXTHELP' => ['nullable', 'max:300'],
        ];
    }

    public function opciones()
    {
        $foreingKey = 'SELE_ID';

        return $this->hasMany(SelectorOpcion::class, $foreingKey);
    }

    /**
     * Scope para obtener una array de los terceros activos para usarlo en Select2
     */
    public function scopeGetOptions(Builder $query, $name): array
    {
        $select = $query->with('opciones')
            ->where('SELE_NAME', $name)
            ->first();

        // Lista que aún no existe en «Listas desplegables»: se muestra vacía en vez de fallar.
        if (! $select) {
            Log::warning("Selector '{$name}' no existe; créelo en Sistema › Listas desplegables.");

            return [];
        }

        return model_to_array($select->opciones, 'SEOP_TEXT', 'SEOP_VALUE');
    }
}

<?php

namespace App\Modulos\Personal\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;
use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Logistica\Backend\Modelos\TiempoServicio;
use App\Modulos\Personal\Backend\Eventos\Observadores\TerceroObserver;
use App\Nucleo\Backend\Modelos\UnidadNegocio;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

#[ObservedBy([TerceroObserver::class])]
class Tercero extends ModelWithSoftDeletes
{
    use HasFactory;

    // Nombre de la tabla en la base de datos
    protected $table = 'TERCEROS';

    protected $primaryKey = 'TERC_ID';

    protected $filterKey = 'TERC_IDENTIFICACION';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'TERC_FECHACREADO';

    const UPDATED_AT = 'TERC_FECHAMODIFICADO';

    const DELETED_AT = 'TERC_FECHAELIMINADO';

    protected $appends = ['nombre_completo'];

    const COL_NOMBRE_COMPLETO = [
        'TERC_IDENTIFICACION',
        'TERC_NOMBRE',
    ];

    public $userEmail; // Propiedad temporal para el correo del usuario

    protected $fillable = [
        'TERC_IDENTIFICACION',
        'TERC_NOMBRE',
        'TERC_CODIGOEXTERNO',
        'CARG_ID',
        'JEFE_ID',
        'TERC_ACTIVO',
        'UNNE_ID',
        'email',
    ];

    public static function rules($id = 0)
    {
        $cedula = request()->get('TERC_IDENTIFICACION');
        $userId = User::where('cedula', $cedula)->first()?->getKey() ?? 0;

        return [
            // 'TERC_IDENTIFICACION' => ['required', 'max:50', Rule::unique('users', 'cedula')->ignore($userId, 'id')],
            'TERC_IDENTIFICACION' => ['max:50', 'required', static::unique($id, 'TERC_IDENTIFICACION')],
            'TERC_NOMBRE' => ['required', 'max:100'],
            'TERC_CODIGOEXTERNO' => ['max:50'],
            'CARG_ID' => ['numeric'],
            'JEFE_ID' => ['nullable', 'numeric'],
            'UNNE_ID' => ['nullable', 'numeric'],
            'TERC_ACTIVO' => ['required', 'in:true,false,1,0,ON,OFF'],
            // 'email' => ['required', 'email', 'max:320'],
        ];
    }

    /**
     * Scope para obtener solo las columnas TERC_ID y TERC_NOMBRE_ID (concat)
     */
    public function scopeWithId($query)
    {
        $column = expression_concat(['TERC_IDENTIFICACION', 'TERC_NOMBRE'], 'TERC_NOMBRE_ID', null, ' - ');

        return $query->select('TERC_ID', DB::raw($column));
    }

    /**
     * Scope para filtrar solo terceros activos
     */
    public function scopeOnlyActive(Builder $query): Builder
    {
        return $query->where('TERC_ACTIVO', true);
    }

    /**
     * Scope para obtener una array de los terceros activos para usarlo en Select2
     */
    public function scopeGetArrSelect(Builder $query): array
    {
        $primaryKey = $this->primaryKey;
        $columnName = 'TERC_NOMBRESAPELLIDOS';

        $sqlConcatNombreCompleto = expression_concat(array_merge([
            'TERC_IDENTIFICACION',
            'TERC_NOMBRE',
        ]), $columnName);

        $arrTerceros = $query->onlyActive()->orderBy('TERCEROS.'.$primaryKey)
            ->select(['TERCEROS.'.$primaryKey, $sqlConcatNombreCompleto])
            ->get();
        $arrTerceros = model_to_array($arrTerceros, $columnName, $primaryKey);

        return $arrTerceros;
    }

    public function getNombreCompletoAttribute()
    {
        $nombreCompleto = $this->TERC_NOMBRE.' '.$this->TERC_IDENTIFICACION;

        return $nombreCompleto;
    }

    public function tiemposservicios()
    {
        $foreingKey = 'TERC_ID';

        return $this->hasMany(TiempoServicio::class, $foreingKey);
    }

    public function activosfichas()
    {
        $foreingKey = 'TERC_ID';

        return $this->hasMany(ActivoFicha::class, $foreingKey);
    }

    public function cargo()
    {
        $foreingKey = 'CARG_ID';

        return $this->belongsTo(Cargo::class, $foreingKey);
    }

    public function jefe()
    {
        $foreingKey = 'JEFE_ID';

        return $this->belongsTo(Tercero::class, $foreingKey);
    }

    public function unidadNegocio()
    {
        $foreingKey = 'UNNE_ID';

        return $this->belongsTo(UnidadNegocio::class, $foreingKey);
    }

    public function apuntamientos()
    {
        $foreingKey = 'TERC_ID';

        return $this->hasMany(Apuntamiento::class, $foreingKey);
    }
}

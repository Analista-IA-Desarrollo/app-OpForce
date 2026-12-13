<?php

namespace App\Modulos\Activos\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Mantenimiento\Backend\Modelos\Alias;
use App\Modulos\Mantenimiento\Backend\Modelos\Especificacion;
use App\Modulos\Mantenimiento\Backend\Modelos\Lectura;
use App\Modulos\Mantenimiento\Backend\Modelos\Plan;
use App\Modulos\Mantenimiento\Backend\Modelos\Programacion;
use App\Modulos\Mantenimiento\Backend\Modelos\Tipo;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Backend\Modelos\Proveedor;

class ActivoFicha extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'ACTIVOS_FICHAS';

    protected $primaryKey = 'ACFI_ID';

    protected $filterKey = 'ACFI_ID';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'ACFI_FECHACREADO';

    const UPDATED_AT = 'ACFI_FECHAMODIFICADO';

    const DELETED_AT = 'ACFI_FECHAELIMINADO';

    protected $fillable = [
        'ACFI_CODIGO',
        'ACFI_SERIAL',
        'ACFI_DESCRIPCION',
        'ACFI_MARCA',
        'ACFI_MODELO',
        'ACFI_FECHACOMPRA',
        'ACFI_FECHAULTIMOMTTO',
        'ACFI_FECHASIGUIENTEMTTO',
        'ACFI_VIDAUTIL',
        'ACFI_PESO',
        'ACFI_ALTO',
        'ACFI_ANCHO',
        'ACFI_LARGO',
        'ACFI_PRECIOCOMPRA',
        'ACFI_FECHAGARANTIA',
        'ACFI_TIEMPOGARANTIA',
        'ACFI_ESTADO',
        'ACFI_FECHABAJA',
        'ACFI_FOTO',
        'ACFI_OBSERVACIONES',
        'EMPL_ID',
        'ACGR_ID',
        'PROV_ID',
        'ACLO_ID',
        'TERC_ID',
        // Mantenimiento
        'ACFI_PADRE_ID',
        'MTTI_ID',
        'ACFI_MEDIDOR',
        'ACFI_LECTURAACTUAL',
        'ACFI_FECHALECTURA',
        'ACFI_ESTADOOPERATIVO',
    ];

    public static function rules($id = 0)
    {
        $rules = [
            'ACFI_CODIGO' => 'max:20|'.static::unique($id, 'ACFI_CODIGO'),
            'ACFI_SERIAL' => 'nullable|max:50|'.static::unique($id, 'ACFI_SERIAL'),
            'ACFI_DESCRIPCION' => ['max:100', 'required'],
            // Columnas nullable desde tecnologia/2026_10_28_100001 (equipos TI, máquinas menores…).
            'ACFI_MARCA' => ['max:50', 'nullable'],
            'ACFI_MODELO' => ['max:50', 'nullable'],
            'ACFI_FECHACOMPRA' => ['date', 'nullable'],
            'ACFI_FECHAULTIMOMTTO' => ['date', 'nullable'],
            'ACFI_FECHASIGUIENTEMTTO' => ['date', 'nullable'],
            'ACFI_VIDAUTIL' => ['numeric', 'nullable', 'min:1'],
            'ACFI_PESO' => ['numeric', 'nullable', 'integer'],
            'ACFI_ALTO' => ['max:10', 'nullable'],
            'ACFI_ANCHO' => ['max:10', 'nullable'],
            'ACFI_LARGO' => ['max:10', 'nullable'],
            'ACFI_PRECIOCOMPRA' => ['numeric', 'nullable'],
            'ACFI_OBSERVACIONES' => ['max:300', 'nullable'],
            'ACFI_FECHAGARANTIA' => ['date', 'nullable'],
            'ACFI_TIEMPOGARANTIA' => ['numeric', 'nullable'],
            'ACFI_ESTADO' => ['max:30', 'nullable'],
            'ACFI_FECHABAJA' => ['date', 'nullable'],
            'ACFI_FOTO' => ['mimes:jpg,jpeg,png', 'max:5024', 'nullable'],
            'EMPL_ID' => ['numeric', 'required'],
            'ACGR_ID' => ['numeric', 'required'],
            'PROV_ID' => ['numeric', 'nullable'],
            'ACLO_ID' => ['numeric', 'nullable'],
            'TERC_ID' => ['numeric', 'nullable'],
        ];

        return $rules;
    }

    public function empleador()
    {
        $foreingKey = 'EMPL_ID';

        return $this->belongsTo(Empleador::class, $foreingKey);
    }

    public function activogrupo()
    {
        $foreingKey = 'ACGR_ID';

        return $this->belongsTo(ActivoGrupo::class, $foreingKey);
    }

    public function responsable()
    {
        $foreingKey = 'TERC_ID';

        return $this->belongsTo(Tercero::class, $foreingKey);
    }

    public function proveedor()
    {
        $foreingKey = 'PROV_ID';

        return $this->belongsTo(Proveedor::class, $foreingKey);
    }

    public function activolocacion()
    {
        $foreingKey = 'ACLO_ID';

        return $this->belongsTo(ActivoLocacion::class, $foreingKey);
    }

    public function ordenestrabajos()
    {
        $foreingKey = 'ACFI_ID';

        return $this->hasMany(OrdenTrabajo::class, $foreingKey);
    }

    public function activostraslados()
    {
        $foreingKey = 'ACFI_ID';

        return $this->hasMany(ActivoTraslado::class, $foreingKey);
    }

    /* ---------------------------------------------------- Mantenimiento */

    /** Equipo al que pertenece (motor → embarcación). */
    public function padre()
    {
        return $this->belongsTo(ActivoFicha::class, 'ACFI_PADRE_ID', 'ACFI_ID');
    }

    /** Equipos que dependen de este (motores de la embarcación). */
    public function hijos()
    {
        return $this->hasMany(ActivoFicha::class, 'ACFI_PADRE_ID', 'ACFI_ID');
    }

    public function tipoMantenimiento()
    {
        return $this->belongsTo(Tipo::class, 'MTTI_ID', 'MTTI_ID');
    }

    public function especificacionMantenimiento()
    {
        return $this->hasOne(Especificacion::class, 'ACFI_ID', 'ACFI_ID');
    }

    public function planesMantenimiento()
    {
        return $this->hasMany(Plan::class, 'ACFI_ID', 'ACFI_ID');
    }

    public function programaciones()
    {
        return $this->hasMany(Programacion::class, 'ACFI_ID', 'ACFI_ID');
    }

    public function lecturas()
    {
        return $this->hasMany(Lectura::class, 'ACFI_ID', 'ACFI_ID');
    }

    public function alias()
    {
        return $this->hasMany(Alias::class, 'ACFI_ID', 'ACFI_ID');
    }

    public function documentos()
    {
        return $this->hasMany(ActivoFichaDocumento::class, 'ACFI_ID', 'ACFI_ID');
    }
}

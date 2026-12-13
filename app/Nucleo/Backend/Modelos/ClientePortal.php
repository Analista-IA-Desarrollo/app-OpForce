<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/**
 * Portal de un cliente · tabla CLIENTES_PORTALES (prefijo CLPO_).
 * Lo administra Sistema → Seguridad y configuración → Portales de clientes.
 */
class ClientePortal extends ModelWithSoftDeletes
{
    protected $table = 'CLIENTES_PORTALES';

    protected $primaryKey = 'CLPO_ID';

    protected $filterKey = 'CLPO_NOMBRE';

    const CREATED_AT = 'CLPO_FECHACREADO';

    const UPDATED_AT = 'CLPO_FECHAMODIFICADO';

    const DELETED_AT = 'CLPO_FECHAELIMINADO';

    protected $fillable = [
        'CLPO_CLAVE', 'CLPO_NOMBRE', 'CLPO_SIGLA', 'CLPO_COLOR', 'CLPO_ICONO', 'CLPO_DESCRIPCION',
        'CLIE_ID', 'CLPO_AREAS', 'CLPO_MODULOS', 'CLPO_ROLES', 'CLPO_ACTIVO',
    ];

    /** No se pasan a mayúsculas (claves, colores, íconos, JSON y textos). */
    protected $noUppercase = ['CLPO_CLAVE', 'CLPO_NOMBRE', 'CLPO_COLOR', 'CLPO_ICONO', 'CLPO_DESCRIPCION', 'CLPO_AREAS', 'CLPO_MODULOS', 'CLPO_ROLES'];

    protected $casts = [
        'CLPO_AREAS' => 'array',
        'CLPO_MODULOS' => 'array',
        'CLPO_ROLES' => 'array',
        'CLPO_ACTIVO' => 'boolean',
    ];

    public static function rules($id = 0)
    {
        return [
            'CLPO_CLAVE' => ['required', 'max:40', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', static::unique($id, 'CLPO_CLAVE')],
            'CLPO_NOMBRE' => ['required', 'max:100'],
            'CLPO_SIGLA' => ['required', 'min:1', 'max:4'],
            'CLPO_COLOR' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'CLPO_ICONO' => ['required', 'max:60'],
            'CLPO_DESCRIPCION' => ['nullable', 'max:300'],
            'CLIE_ID' => ['nullable', 'integer', 'exists:CLIENTES,CLIE_ID'],
        ];
    }

    public function cliente()
    {
        return $this->belongsTo(Cliente::class, 'CLIE_ID');
    }
}

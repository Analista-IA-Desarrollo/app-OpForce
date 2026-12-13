<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;

class Proveedor extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'PROVEEDORES';

    protected $primaryKey = 'PROV_ID';

    protected $filterKey = 'PROV_NIT';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'PROV_FECHACREADO';

    const UPDATED_AT = 'PROV_FECHAMODIFICADO';

    const DELETED_AT = 'PROV_FECHAELIMINADO';

    protected $appends = ['nombre_completo'];

    const COL_NOMBRE_COMPLETO = [
        'PROV_NIT',
        'PROV_RAZONSOCIAL',
    ];

    protected $fillable = [
        'PROV_NIT',
        'PROV_RAZONSOCIAL',
        'PROV_NOMBRECOMERCIAL',
        'PROV_NOMBRECLAVE',
        'PROV_COLOR',
        'CIUD_DOMICILIO',
        'PROV_DIRECCION',
        'PROV_TELEFONO',
        'PROV_FAX',
        'PROV_CORREOFACTURA',
        'PROV_CORREONOTIFICACIONES',
        'PROV_CORREOCOPIA',
        'PROV_PAGINA',
        'PROV_OBSERVACIONES',
    ];

    protected $noUppercase = [
        'PROV_COLOR',
        'PROV_CORREOFACTURA',
        'PROV_CORREONOTIFICACIONES',
        'PROV_CORREOCOPIA',
        'PROV_PAGINA',
    ];

    public static function rules($id = 0)
    {
        return [
            'PROV_NIT' => ['required', 'numeric', 'max:9999999999', 'unique:PROVEEDORES,PROV_NIT,'.$id.',PROV_ID'],
            'PROV_RAZONSOCIAL' => ['required', 'max:300', 'unique:PROVEEDORES,PROV_RAZONSOCIAL,'.$id.',PROV_ID'],
            'PROV_NOMBRECOMERCIAL' => ['required', 'max:300', 'unique:PROVEEDORES,PROV_NOMBRECOMERCIAL,'.$id.',PROV_ID'],
            'PROV_NOMBRECLAVE' => ['max:50', 'nullable'],
            'PROV_COLOR' => ['max:50', 'nullable'],
            'CIUD_DOMICILIO' => ['required'],
            'PROV_DIRECCION' => ['required', 'max:300'],
            'PROV_TELEFONO' => ['required', 'max:20'],
            'PROV_FAX' => ['max:20', 'nullable'],
            'PROV_CORREOFACTURA' => ['max:320'],
            'PROV_CORREONOTIFICACIONES' => ['max:320'],
            'PROV_CORREOCOPIA' => ['max:320', 'nullable'],
            'PROV_PAGINA' => ['max:50', 'nullable'],
            'PROV_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function getNombreCompletoAttribute()
    {
        $nombreCompleto = $this->PROV_RAZONSOCIAL.' '.$this->PROV_NIT;

        return $nombreCompleto;
    }

    public function ciudad_domicilio()
    {
        $foreingKey = 'CIUD_DOMICILIO';

        return $this->belongsTo(Ciudad::class, $foreingKey);
    }

    public function apuntamientos()
    {
        $foreingKey = 'PROV_ID';

        return $this->hasMany(Apuntamiento::class, $foreingKey);
    }
}

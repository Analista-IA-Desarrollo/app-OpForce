<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Modulos\Facturacion\Backend\Modelos\ClienteContrato;

class Cliente extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'CLIENTES';

    protected $primaryKey = 'CLIE_ID';

    protected $filterKey = 'CLIE_NOMBRECOMERCIAL';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'CLIE_FECHACREADO';

    const UPDATED_AT = 'CLIE_FECHAMODIFICADO';

    const DELETED_AT = 'CLIE_FECHAELIMINADO';

    protected $fillable = [
        'CLIE_NIT',
        'CLIE_RAZONSOCIAL',
        'CLIE_NOMBRECOMERCIAL',
        'CLIE_NOMBRECLAVE',
        'CLIE_COLOR',
        'CIUD_DOMICILIO',
        'CLIE_DIRECCION',
        'CLIE_TELEFONO',
        'CLIE_FAX',
        'CLIE_CORREOFACTURA',
        'CLIE_CORREONOTIFICACIONES',
        'CLIE_CORREOCOPIA',
        'CLIE_NOMBREREPRESENTANTE',
        'CLIE_CEDULAREPRESENTANTE',
        'CIUD_CEDULAREPRESENTANTE',
        'CLIE_PAGINA',
        'CLIE_OBSERVACIONES',
    ];

    protected $noUppercase = [
        'CLIE_COLOR',
        'CLIE_CORREOFACTURA',
        'CLIE_CORREONOTIFICACIONES',
        'CLIE_CORREOCOPIA',
        'CLIE_PAGINA',
    ];

    public static function rules($id = 0)
    {
        return [
            'CLIE_NIT' => ['required', 'max:15', 'unique:CLIENTES,CLIE_NIT,'.$id.',CLIE_ID'],
            'CLIE_RAZONSOCIAL' => ['required', 'max:300', 'unique:CLIENTES,CLIE_RAZONSOCIAL,'.$id.',CLIE_ID'],
            'CLIE_NOMBRECOMERCIAL' => ['required', 'max:300', 'unique:CLIENTES,CLIE_NOMBRECOMERCIAL,'.$id.',CLIE_ID'],
            'CLIE_NOMBRECLAVE' => ['max:50', 'nullable'],
            'CLIE_COLOR' => ['max:50', 'nullable'],
            'CIUD_DOMICILIO' => ['required'],
            'CLIE_DIRECCION' => ['required', 'max:300'],
            'CLIE_TELEFONO' => ['required', 'max:20'],
            'CLIE_FAX' => ['max:20', 'nullable'],
            'CLIE_NOMBREREPRESENTANTE' => ['required', 'max:300'],
            'CLIE_CEDULAREPRESENTANTE' => ['required'],
            'CIUD_CEDULAREPRESENTANTE' => ['required'],
            'CLIE_CORREOFACTURA' => ['required', 'max:320'],
            'CLIE_CORREONOTIFICACIONES' => ['required', 'max:320'],
            'CLIE_CORREOCOPIA' => ['max:320', 'nullable'],
            'CLIE_PAGINA' => ['max:50', 'nullable'],
            'CLIE_OBSERVACIONES' => ['max:300', 'nullable'],
        ];
    }

    public function ciudad_expedicion()
    {
        $foreingKey = 'CIUD_CEDULAREPRESENTANTE';

        return $this->belongsTo(Ciudad::class, $foreingKey);
    }

    public function ciudad_domicilio()
    {
        $foreingKey = 'CIUD_DOMICILIO';

        return $this->belongsTo(Ciudad::class, $foreingKey);
    }

    public function contratos()
    {
        $foreingKey = 'CLIE_ID';

        return $this->hasMany(ClienteContrato::class, $foreingKey);
    }
}

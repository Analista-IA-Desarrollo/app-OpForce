<?php

namespace App\Nucleo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;
use App\Modulos\Logistica\Backend\Modelos\TiempoServicio;
use App\Modulos\Personal\Backend\Modelos\Grupo;
use App\Modulos\Personal\Backend\Modelos\Turno;

class Empleador extends ModelWithSoftDeletes
{
    // Nombre de la tabla en la base de datos
    protected $table = 'EMPLEADORES';

    protected $primaryKey = 'EMPL_ID';

    protected $filterKey = 'EMPL_NOMBRECOMERCIAL';

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'EMPL_FECHACREADO';

    const UPDATED_AT = 'EMPL_FECHAMODIFICADO';

    const DELETED_AT = 'EMPL_FECHAELIMINADO';

    protected $fillable = [
        'EMPL_RAZONSOCIAL',
        'EMPL_NOMBRECOMERCIAL',
        'EMPL_DIRECCION',
        'EMPL_TELEFONO',
        'EMPL_FAX',
        'EMPL_OBSERVACIONES',
        'EMPL_NIT',
        'EMPL_CORREO',
        'EMPL_CORREOCOPIA',
        'EMPL_CORREOADICIONAL',
        'EMPL_CORREOSST',
        'EMPL_CORREOCOPIASST',
        'EMPL_NOMBREREPRESENTANTE',
        'EMPL_CEDULAREPRESENTANTE',
        'CIUD_CEDULA',
        'CIUD_DOMICILIO',
        'EMPL_COLOR',
        'EMPL_TIPOVALIDACION',
        'EMPL_REINGRESOS',
        'EMPL_PAGINA',
        'EMPL_NOTAARL',
        'EMPL_CARTA_ENCABEZADO_HTML',
        'EMPL_TEMPLATE_CERTIFICADO',
        'EMPL_NOMBRECLAVE',
    ];

    protected $noUppercase = [
        'EMPL_COLOR',
        'EMPL_CORREO',
        'EMPL_CORREOCOPIA',
        'EMPL_CORREOSST',
        'EMPL_CORREOCOPIASST',
        'EMPL_PAGINA',
        'EMPL_CARTA_ENCABEZADO_HTML',
    ];

    public static function rules($id = 0)
    {
        return [
            'EMPL_RAZONSOCIAL' => ['required', 'max:300', 'unique:EMPLEADORES,EMPL_RAZONSOCIAL,'.$id.',EMPL_ID'],
            'EMPL_NOMBRECOMERCIAL' => ['required', 'max:300', 'unique:EMPLEADORES,EMPL_NOMBRECOMERCIAL,'.$id.',EMPL_ID'],
            'EMPL_NIT' => ['required', 'max:15', 'unique:EMPLEADORES,EMPL_NIT,'.$id.',EMPL_ID'],
            'EMPL_DIRECCION' => ['required', 'max:300'],
            'EMPL_TELEFONO' => ['required', 'max:20'],
            'EMPL_FAX' => ['max:20', 'nullable'],
            'EMPL_OBSERVACIONES' => ['max:300', 'nullable'],
            'EMPL_NOMBREREPRESENTANTE' => ['required', 'max:300'],
            'EMPL_CEDULAREPRESENTANTE' => ['required'],
            'CIUD_CEDULA' => ['required'],
            'CIUD_DOMICILIO' => ['required'],
            'EMPL_COLOR' => ['max:100'],
            'EMPL_CORREO' => ['max:320', 'nullable'],
            'EMPL_CORREOCOPIA' => ['max:320', 'nullable'],
            'EMPL_CORREOADICIONAL' => ['max:320', 'nullable'],
            'EMPL_CORREOSST' => ['max:320', 'nullable'],
            'EMPL_CORREOCOPIASST' => ['max:320', 'nullable'],
            'EMPL_TIPOVALIDACION' => ['required', 'max:50'],
            'EMPL_REINGRESOS' => ['required', 'max:10'],
            'EMPL_PAGINA' => ['max:50', 'nullable'],
            'EMPL_NOTAARL' => ['max:100', 'nullable'],
            'gerencias' => ['array'],
            'turnos' => ['array'],
            'grupos' => ['array'],
            'EMPL_TEMPLATE_CERTIFICADO' => ['numeric', 'required'],
            'EMPL_NOMBRECLAVE' => ['max:50', 'nullable'],
        ];
    }

    public function ciudad_expedicion()
    {
        $foreingKey = 'CIUD_CEDULA';

        return $this->belongsTo(Ciudad::class, $foreingKey);
    }

    public function ciudad_domicilio()
    {
        $foreingKey = 'CIUD_DOMICILIO';

        return $this->belongsTo(Ciudad::class, $foreingKey);
    }

    /*
     * Relación GERENCIAS-EMPLEADORES (muchos a muchos).
     */
    public function gerencias()
    {
        $foreingKey = 'EMPL_ID';
        $otherKey = 'GERE_ID';

        return $this->belongsToMany(Gerencia::class, 'EMPLEADORES_GERENCIAS', $foreingKey, $otherKey);
    }

    /*
     * Relación TURNOS-EMPLEADORES (muchos a muchos).
     */
    public function turnos()
    {
        $foreingKey = 'EMPL_ID';
        $otherKey = 'TURN_ID';

        return $this->belongsToMany(Turno::class, 'EMPLEADORES_TURNOS', $foreingKey, $otherKey);
    }

    /*
     * Relación GRUPOS-EMPLEADORES (muchos a muchos).
     */
    public function grupos()
    {
        $foreingKey = 'EMPL_ID';
        $otherKey = 'GRUP_ID';

        return $this->belongsToMany(Grupo::class, 'EMPLEADORES_GRUPOS', $foreingKey, $otherKey);
    }

    /*
     * Relación users-EMPLEADORES (muchos a muchos).
     */
    public function users()
    {
        $foreingKey = 'EMPL_ID';
        $otherKey = 'USER_ID';

        return $this->belongsToMany(User::class, 'USUARIOS_EMPLEADORES', $foreingKey, $otherKey);
    }

    /**
     * Empleadores que puede usar el usuario autenticado.
     *
     * Los administradores y el owner ven todas las empresas; el resto,
     * únicamente las que tenga asignadas en USUARIOS_EMPLEADORES.
     */
    public static function getEmpleadoresUser()
    {
        $user = \Auth::guard('web')->user();

        if (! $user) {
            return Empleador::query()->whereIn('EMPL_ID', [])->get();
        }

        if ($user->hasAnyRole(['admin', 'owner'])) {
            return Empleador::query()
                ->orderBy('EMPL_NOMBRECOMERCIAL')
                ->get();
        }

        return $user->empleadores()
            ->orderBy('EMPLEADORES.EMPL_NOMBRECOMERCIAL')
            ->get();
    }

    public static function getArrayEmpleadoresUser()
    {
        return static::getEmpleadoresUser()->pluck('EMPL_ID')->toArray();
    }

    public function tiemposservicios()
    {
        $foreingKey = 'EMPL_ID';

        return $this->hasMany(TiempoServicio::class, $foreingKey);
    }
}

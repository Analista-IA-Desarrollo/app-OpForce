<?php

namespace App\Models;

use App\Modulos\Personal\Backend\Modelos\Tercero;
use App\Nucleo\Backend\Modelos\Empleador;
use App\Nucleo\Backend\Modelos\Gerencia;
use App\Nucleo\Concerns\ModelRulesTrait;
use App\Nucleo\Concerns\ModelTrait;
use App\Nucleo\Concerns\RelationshipsTrait;
use App\Nucleo\Concerns\SoftDeletesTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Validation\Rules\Password;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable implements AuditableContract, MustVerifyEmail
{
    use AuditableTrait, HasFactory, HasRoles, ModelRulesTrait, ModelTrait, Notifiable, RelationshipsTrait, SoftDeletesTrait;

    protected $table = 'users';

    protected $filterKey = 'username';

    protected $noUppercase = ['username', 'email', 'password', 'password_confirmation'];

    // Traza: Nombre de campos en la tabla para auditoría de cambios
    const CREATED_AT = 'USER_FECHACREADO';

    const UPDATED_AT = 'USER_FECHAMODIFICADO';

    const DELETED_AT = 'USER_FECHAELIMINADO';

    protected $appends = ['is_employee'];

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    protected $fillable = [
        'name', 'username', 'cedula', 'email', 'password', 'USER_CREADOPOR', 'USER_MODIFICADOPOR',
    ];

    /**
     * The attributes that should be hidden for arrays.
     *
     * @var array
     */
    protected $hidden = ['password', 'remember_token'];

    /**
     * The attributes that should be cast to native types.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password_changed_at' => 'datetime',
    ];

    /**
     * Attributes to exclude from the Audit.
     *
     * @var array
     */
    protected $auditExclude = ['password', 'remember_token'];

    public static function rules($id = 0)
    {
        return [
            'name' => ['required', 'max:255'],
            'username' => ['required', 'max:20', static::unique($id, 'username')],
            'cedula' => ['required', 'max:15', static::unique($id, 'cedula')],
            'email' => ['required', 'email', 'max:320', static::unique($id, 'email')],
            'roles' => ['required', 'array'],
            'empleadores' => ['nullable', 'array'],
            'gerencias' => ['nullable', 'array'],
            // Auditoría 2026-12: misma política que el cambio de contraseña (SeguridadServiceProvider::contrasenas).
            'password' => [($id == 0 ? 'required' : ''), Password::defaults(), 'confirmed'],
        ];
    }

    public static function resolveId()
    {
        return auth()->check() ? auth()->user()->getAuthIdentifier() : null;
    }

    public function getIsEmployeeAttribute()
    {
        return false;
    }

    // Relaciones
    public function empleadores()
    {
        $foreingKey = 'USER_ID';
        $otherKey = 'EMPL_ID';

        return $this->belongsToMany(Empleador::class, 'USUARIOS_EMPLEADORES', $foreingKey, $otherKey);
    }

    public function gerencias()
    {
        $foreingKey = 'USER_ID';
        $otherKey = 'GERE_ID';

        return $this->belongsToMany(Gerencia::class, 'USUARIOS_GERENCIAS', $foreingKey, $otherKey);
    }

    public function tercero()
    {
        return $this->hasOne(Tercero::class, 'TERC_IDENTIFICACION', 'cedula');
    }
}

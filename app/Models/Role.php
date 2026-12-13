<?php

namespace App\Models;

use App\Modulos\Cargues\Backend\Modelos\CcPlanta;
use App\Nucleo\Concerns\ModelRulesTrait;
use App\Nucleo\Concerns\ModelTrait;
use App\Nucleo\Concerns\RelationshipsTrait;
use App\Nucleo\Concerns\SoftDeletesTrait;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use Spatie\Permission\Models\Role as SpatieRole;

class Role extends SpatieRole implements AuditableContract
{
    use AuditableTrait, HasFactory, ModelRulesTrait, ModelTrait, RelationshipsTrait, SoftDeletesTrait;

    protected $table = 'roles';

    const CREATED_AT = 'ROLE_FECHACREADO';

    const UPDATED_AT = 'ROLE_FECHAMODIFICADO';

    const DELETED_AT = 'ROLE_FECHAELIMINADO';

    protected $noUppercase = ['name'];

    public static function rules($id = 0)
    {
        $rules = [
            'name' => ['required', static::unique($id, 'name')],
            'display_name' => ['required', static::unique($id, 'display_name')],
            'guard_name' => ['max:10'],
            'description' => ['max:600'],
            'PLNT_ID' => ['nullable', 'numeric'],
        ];

        return $rules;
    }

    public function permissions(): BelongsToMany
    {
        return parent::permissions();
    }

    public function users(): BelongsToMany
    {
        return parent::users();
    }

    /**
     * Planta SANIMAX a la que queda restringido este rol. Si es
     * NULL, el rol no tiene ninguna restriccion por planta (ve todo).
     */
    public function planta()
    {
        return $this->belongsTo(CcPlanta::class, 'PLNT_ID', 'PLNT_ID');
    }
}

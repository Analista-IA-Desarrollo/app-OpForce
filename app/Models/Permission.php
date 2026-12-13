<?php

namespace App\Models;

use App\Nucleo\Concerns\ModelRulesTrait;
use App\Nucleo\Concerns\ModelTrait;
use App\Nucleo\Concerns\RelationshipsTrait;
use App\Nucleo\Concerns\SoftDeletesTrait;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;
use Spatie\Permission\Contracts\Permission as PermissionContract;
use Spatie\Permission\Models\Permission as PermissionSpatie;

class Permission extends PermissionSpatie implements AuditableContract, PermissionContract
{
    use AuditableTrait, ModelRulesTrait, ModelTrait, RelationshipsTrait, SoftDeletesTrait;

    protected $table = 'permissions';

    const CREATED_AT = 'PERM_FECHACREADO';

    const UPDATED_AT = 'PERM_FECHAMODIFICADO';

    const DELETED_AT = 'PERM_FECHAELIMINADO';

    protected $noUppercase = ['name'];

    public static function rules($id = 0)
    {
        $rules = [
            'name' => ['required', static::unique($id, 'name')],
            'display_name' => ['required', static::unique($id, 'display_name')],
            'guard_name' => ['max:10', 'nullable'],
            'description' => ['max:600', 'nullable'],
        ];

        return $rules;
    }

    public function roles(): BelongsToMany
    {
        return parent::roles();
    }

    public function users(): BelongsToMany
    {
        return parent::users();
    }
}

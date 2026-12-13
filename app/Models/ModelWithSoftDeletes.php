<?php

namespace App\Models;

use App\Nucleo\Concerns\ModelRulesTrait;
use App\Nucleo\Concerns\ModelTrait;
use App\Nucleo\Concerns\RelationshipsTrait;
use App\Nucleo\Concerns\SoftDeletesTrait;
use Illuminate\Database\Eloquent\Model;
use OwenIt\Auditing\Auditable as AuditableTrait;
use OwenIt\Auditing\Contracts\Auditable as AuditableContract;

class ModelWithSoftDeletes extends Model implements AuditableContract
{
    use AuditableTrait, ModelRulesTrait, ModelTrait, RelationshipsTrait, SoftDeletesTrait;

    public static $withoutAppends = false;

    public function scopeWithoutAppends($query)
    {
        self::$withoutAppends = true;

        return $query;
    }

    protected function getArrayableAppends()
    {
        if (self::$withoutAppends) {
            return [];
        }

        return parent::getArrayableAppends();
    }
}

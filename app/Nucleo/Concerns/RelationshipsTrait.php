<?php

namespace App\Nucleo\Concerns;

use Exception;
use Illuminate\Database\Eloquent\Relations\Relation;
use ReflectionClass;
use ReflectionMethod;

/*
    https://laracasts.com/discuss/channels/eloquent/get-all-model-relationships
    @phildawson
    Obtener las relaciones (BelongsTo, hasMany, BelongsToMany, ...) que tiene un modelo.
*/
trait RelationshipsTrait
{
    public function relationships($onlyType = null)
    {
        // $model = new static;
        $relationships = [];
        $blacklist = ['getRelationships', 'restore', 'notifications', 'readNotifications', 'unreadNotifications', 'audits', 'toAudit'];

        foreach ((new ReflectionClass($this))->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            if ($method->class != get_class($this) ||
                ! empty($method->getParameters()) ||
                in_array($method->getName(), $blacklist) ||
                $method->getName() == __FUNCTION__) {
                continue;
            }

            try {
                $return = $method->invoke($this);
                if ($return instanceof Relation) {
                    $type = (new ReflectionClass($return))->getShortName();

                    if ($onlyType != null && $onlyType != $type) {
                        continue;
                    }

                    $modelRelated = $return->getRelated();
                    $relModelName = (new ReflectionClass($modelRelated))->getName();
                    $methodName = $method->getName();
                    $count = $this->$methodName()->count();

                    $relationships[$methodName] = [
                        'type' => $type,
                        'primaryKey' => $modelRelated->primaryKey,
                        'foreingKey' => in_array($type, ['BelongsTo', 'HasMany']) ? $return->getForeignKeyName() : $return->getForeignPivotKeyName(),
                        'model' => $relModelName,
                        'count' => $count,
                    ];
                }
            } catch (Exception $e) {
                continue;
            }
        }

        return $relationships;
    }

    public static function getRelationships()
    {
        $model = new static;

        return $model->relationships();
    }
}

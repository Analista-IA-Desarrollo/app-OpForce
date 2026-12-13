<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

class TramiteRadicadoAddSelectScope implements Scope
{
    /**
     * Apply the scope to a given Eloquent query builder.
     */
    public function apply(Builder $builder, Model $model): void
    {
        if (! empty($builder->getQuery()->columns)) {
            // Hay un SELECT personalizado (ej: ->select('id', 'name'))
            $builder->addSelect('TRAMITESRADICADOS.TRRA_FINALIZADO');
        }
    }
}

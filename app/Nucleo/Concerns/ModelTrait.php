<?php

namespace App\Nucleo\Concerns;

use DateTimeInterface;

trait ModelTrait
{
    public static function getFilterKey()
    {
        $model = new static;

        return isset($model->filterKey) ? $model->filterKey : null;
    }

    public function getValFilterKey()
    {
        $model = $this;

        return $model->{$model->filterKey} ?? null;
    }

    public static function getNoUppercase()
    {
        $model = new static;

        return isset($model->noUppercase) ? $model->noUppercase : [];
    }

    public static function getPrimaryKey()
    {
        $model = new static;

        return isset($model->primaryKey) ? $model->primaryKey : null;
    }

    public static function getForeingKey()
    {
        $model = new static;

        return isset($model->foreingKey) ? $model->foreingKey : null;
    }

    /**
     * Perform any actions required after the model boots.
     *
     * @return void
     */
    protected static function booted()
    {
        static::creating(function ($model) {
            static::addEventCreating($model);
            $prefix = substr($model->getCreatedAtColumn(), 0, 4);
            $created_by = $prefix.'_CREADOPOR';
            if (! isset($model->$created_by)) {
                $model->$created_by = auth()->check() ? auth()->user()->username : 'SYSTEM';
            }

            return true;
        });
        static::updating(function ($model) {
            static::addEventUpdating($model);
            $prefix = substr($model->getUpdatedAtColumn(), 0, 4);
            $updated_by = $prefix.'_MODIFICADOPOR';
            if (! isset($model->$updated_by)) {
                $model->$updated_by = auth()->check() ? auth()->user()->username : 'SYSTEM';
            }

            return true;
        });

        static::created(function ($model) {
            static::addEventCreated($model);

            return true;
        });
        static::updated(function ($model) {
            static::addEventUpdated($model);

            return true;
        });
    }

    /**
     * Adicionar acciones al evento disparado en la creación del modelo.
     *
     * @return void
     */
    protected static function addEventCreating($model)
    {
        //
    }

    /**
     * Adicionar acciones al evento disparado en la modificación del modelo.
     *
     * @return void
     */
    protected static function addEventUpdating($model)
    {
        //
    }

    /**
     * Adicionar acciones al evento disparado en la creación del modelo.
     *
     * @return void
     */
    protected static function addEventCreated($model)
    {
        //
    }

    /**
     * Adicionar acciones al evento disparado en la modificación del modelo.
     *
     * @return void
     */
    protected static function addEventUpdated($model)
    {
        //
    }

    /**
     * Prepare a date for array / JSON serialization.
     *
     * @return string
     */
    protected function serializeDate(DateTimeInterface $date)
    {
        return $date->format('Y-m-d H:i:s');
    }
}

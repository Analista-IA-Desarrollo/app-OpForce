<?php

namespace App\Nucleo\Concerns;

use Illuminate\Database\Eloquent\SoftDeletes;

trait SoftDeletesTrait
{
    use SoftDeletes;

    /**
     * Perform the actual delete query on this model instance.
     *
     * @return void
     */
    protected function runSoftDelete()
    {
        $prefix = substr($this->getDeletedAtColumn(), 0, 4);
        $deleted_by = $prefix.'_ELIMINADOPOR';

        $username = isset($this->{$deleted_by})
            ? $this->{$deleted_by}
            : auth()->user()->username;

        $query = $this->setKeysForSaveQuery($this->newModelQuery());

        $time = $this->freshTimestamp();

        $columns = [
            $this->getDeletedAtColumn() => $this->fromDateTime($time),
            $deleted_by => $username,
        ];

        $this->{$this->getDeletedAtColumn()} = $time;

        if ($this->usesTimestamps() && ! is_null($this->getUpdatedAtColumn())) {
            $this->{$this->getUpdatedAtColumn()} = $time;

            $columns[$this->getUpdatedAtColumn()] = $this->fromDateTime($time);
        }

        $query->update($columns);

        $this->syncOriginalAttributes(array_keys($columns));

        $this->fireModelEvent('trashed', false);
    }
}

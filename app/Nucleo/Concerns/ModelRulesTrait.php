<?php

namespace App\Nucleo\Concerns;

use Illuminate\Validation\Rule;

trait ModelRulesTrait
{
    /**
     * Regla para validar que el nuevo registro sea único en la tabla.
     * En caso de ser una modificación, excluye el registro actual.
     *
     * @param  type  $obj
     */
    protected static function unique($row, $column, $prop = null)
    {
        $instance = new static;

        if (is_string($prop)) {
            $table = $prop;
        } else {
            $table = $instance->table;
        }

        $ruleUnique = Rule::unique($table, $column)->ignore($row, $instance->getKeyName());

        if (is_array($prop) && array_key_exists('withoutDelete', $prop)) {
            $ruleUnique->whereNull($instance::DELETED_AT);
        }

        return $ruleUnique;
    }

    /**
     * Regla para validar que múltiples columnas sean únicas en la tabla.
     * En caso de ser una modificación, excluye el registro actual.
     * Librería: felixkiss/uniquewith-validator
     *
     * @param  type  $obj
     */
    protected static function uniqueWith($rowIgnore, $columns = [], $table = null)
    {
        if (! empty($columns)) {
            $instance = new static;
            if (! isset($table)) {
                $table = $instance->table;
            }

            return 'unique_with:'.$table.','.implode(',', $columns).','.$rowIgnore.'='.$instance->getKeyName();
        }
    }
}

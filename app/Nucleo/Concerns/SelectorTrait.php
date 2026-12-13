<?php

namespace App\Nucleo\Concerns;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

trait SelectorTrait
{
    public function scopeAddSelectsText(Builder $query)
    {
        if (is_array($this->selectors)) {
            foreach ($this->selectors as $i => $field) {
                $query->leftJoin('SELECTORES as sel_'.$i, 'sel_'.$i.'.SELE_NAME', '=', DB::raw("'".$field."'"))
                    ->leftJoin('SELECTORES_OPCIONES as opc_'.$i, function ($join) use ($i, $field) {
                        $join->on('opc_'.$i.'.SELE_ID', '=', 'sel_'.$i.'.SELE_ID')
                            ->on('opc_'.$i.'.SEOP_VALUE', '=', $this->table.'.'.$field);
                    })
                    ->addSelect('opc_'.$i.'.SEOP_TEXT as '.$field.'_TEXT');
            }
        }

        return $query;
    }
}

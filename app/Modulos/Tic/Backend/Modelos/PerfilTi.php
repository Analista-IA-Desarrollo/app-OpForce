<?php

namespace App\Modulos\Tic\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;
use App\Models\User;

/** Perfil TI de un usuario: línea, costo hora y si está activo en el equipo. */
class PerfilTi extends ModelWithSoftDeletes
{
    protected $table = 'TIC_PERFILES';

    protected $primaryKey = 'TIPF_ID';

    protected $filterKey = 'TIPF_ID';

    const CREATED_AT = 'TIPF_FECHACREADO';

    const UPDATED_AT = 'TIPF_FECHAMODIFICADO';

    const DELETED_AT = 'TIPF_FECHAELIMINADO';

    protected $guarded = ['TIPF_ID'];

    protected $casts = ['TIPF_ACTIVO' => 'boolean', 'TIPF_COSTOHORA' => 'float'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'USER_ID', 'id');
    }
}

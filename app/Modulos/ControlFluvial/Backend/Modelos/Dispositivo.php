<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use App\Models\User;
use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use Illuminate\Database\Eloquent\Model;

/** Celular (personal) autorizado para la app de campo, con su token offline revocable. Lo administra P2 (Services/Campo*). */
class Dispositivo extends Model
{
    use ConTraza;

    public const TRAZA = 'DISP';

    protected $table = 'FLU_DISPOSITIVOS';

    protected $primaryKey = 'DISP_ID';

    const CREATED_AT = 'DISP_FECHACREADO';

    const UPDATED_AT = 'DISP_FECHAMODIFICADO';

    protected $guarded = ['DISP_ID'];

    protected $hidden = ['DISP_TOKENHASH'];

    protected $casts = ['DISP_CONSENTIMIENTO' => 'datetime', 'DISP_EXPIRA' => 'datetime', 'DISP_REVOCADO' => 'datetime',
        'DISP_ULTIMOSYNC' => 'datetime', 'DISP_DESFASEMS' => 'integer'];

    public function usuario()
    {
        return $this->belongsTo(User::class, 'USER_ID', 'id');
    }
}

<?php

namespace App\Modulos\Cargues\Backend\Modelos;

use App\Modulos\Personal\Backend\Modelos\Tercero;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CcNovedadAuxiliar extends Model
{
    use HasFactory;

    protected $table = 'CC_NOVEDADES_AUXILIARES';

    protected $primaryKey = 'NOVA_ID';

    public $timestamps = false;

    protected $fillable = [
        'NOVE_ID',
        'TERC_ID',
    ];

    public function novedad()
    {
        return $this->belongsTo(
            CcNovedad::class,
            'NOVE_ID',
            'NOVE_ID'
        );
    }

    public function auxiliar()
    {
        return $this->belongsTo(
            Tercero::class,
            'TERC_ID',
            'TERC_ID'
        );
    }
}

<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use Illuminate\Database\Eloquent\Model;

/** Capa propia del mapa (contorno del embalse, orillas, referencias). CAPA_VERSION sube en cada guardado. */
class Capa extends Model
{
    use ConTraza;

    public const TRAZA = 'CAPA';

    protected $table = 'FLU_CAPAS';

    protected $primaryKey = 'CAPA_ID';

    const CREATED_AT = 'CAPA_FECHACREADO';

    const UPDATED_AT = 'CAPA_FECHAMODIFICADO';

    protected $guarded = ['CAPA_ID'];

    protected $casts = ['CAPA_GEOJSON' => 'array', 'CAPA_ESTILO' => 'array', 'CAPA_VERSION' => 'integer', 'CAPA_VISIBLE' => 'boolean'];

    public function paraMapa(): array
    {
        return ['clave' => $this->CAPA_CLAVE, 'nombre' => $this->CAPA_NOMBRE, 'geojson' => $this->CAPA_GEOJSON,
            'estilo' => $this->CAPA_ESTILO ?: (config('control_fluvial.capas.'.$this->CAPA_CLAVE.'.estilo') ?? []),
            'version' => $this->CAPA_VERSION, 'visible' => (bool) $this->CAPA_VISIBLE];
    }
}

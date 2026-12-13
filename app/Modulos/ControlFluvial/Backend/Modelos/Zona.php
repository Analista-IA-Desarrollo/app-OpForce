<?php

namespace App\Modulos\ControlFluvial\Backend\Modelos;

use App\Modulos\ControlFluvial\Backend\Modelos\Concerns\ConTraza;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Zona del embalse (vereda / punto de embarque): centro tierra adentro + radio de geocerca,
 * polígono opcional para playas largas. Ciclo: BORRADOR → PENDIENTE → ACTIVA → INACTIVA.
 * Nunca se borra (las paradas de Fase 2 la referencian); se inactiva.
 */
class Zona extends Model
{
    use ConTraza;

    public const TRAZA = 'ZONA';

    protected $table = 'FLU_ZONAS';

    protected $primaryKey = 'ZONA_ID';

    const CREATED_AT = 'ZONA_FECHACREADO';

    const UPDATED_AT = 'ZONA_FECHAMODIFICADO';

    public const ESTADOS = ['BORRADOR', 'PENDIENTE', 'ACTIVA', 'INACTIVA'];

    public const MARGENES = ['ORIENTAL', 'OCCIDENTAL', 'ISLA', 'CABECERA'];

    public const TIPOS = ['EMBARQUE', 'CABECERA', 'MUELLE', 'REFERENCIA'];

    public const ORIGENES = ['OFICINA', 'EXCEL', 'CAMPO', 'PASIVA'];

    /** Campos geográficos que se guardan en el historial. */
    public const GEO = ['ZONA_LAT', 'ZONA_LNG', 'ZONA_RADIO', 'ZONA_POLIGONO', 'ZONA_ESTADO'];

    protected $guarded = ['ZONA_ID'];

    protected $casts = [
        'ZONA_LAT' => 'float', 'ZONA_LNG' => 'float', 'ZONA_RADIO' => 'integer', 'ZONA_PRECISIONCAPTURA' => 'float',
        'ZONA_POLIGONO' => 'array', 'ZONA_LECTURAS' => 'array', 'ZONA_PK' => 'float', 'ZONA_ORDEN' => 'integer',
        'ZONA_SOSPECHOSO' => 'boolean', 'ZONA_FECHAREVISION' => 'datetime',
    ];

    protected static function booted()
    {
        static::creating(function (Zona $z) {
            $z->ZONA_UUID ??= (string) Str::uuid();
        });
    }

    public function scopeVigentes($q)
    {
        return $q->whereNull('ZONA_FECHAELIMINADO');
    }

    public function scopeActivas($q)
    {
        return $q->where('ZONA_ESTADO', 'ACTIVA')->whereNull('ZONA_FECHAELIMINADO');
    }

    public function historial()
    {
        return $this->hasMany(ZonaHistorial::class, 'ZONA_ID', 'ZONA_ID')->orderByDesc('ZOHI_ID');
    }

    public function similar()
    {
        return $this->belongsTo(Zona::class, 'ZONA_SIMILARID', 'ZONA_ID');
    }

    public function rutas()
    {
        return $this->belongsToMany(Ruta::class, 'FLU_RUTA_ZONAS', 'ZONA_ID', 'RUTA_ID');
    }

    /** Lo que el mapa y la lista necesitan (sin traza). */
    public function paraMapa(): array
    {
        return [
            'id' => $this->ZONA_ID, 'uuid' => $this->ZONA_UUID, 'nombre' => $this->ZONA_NOMBRE, 'local' => $this->ZONA_NOMBRELOCAL,
            'vereda' => $this->ZONA_VEREDA, 'municipio' => $this->ZONA_MUNICIPIO, 'margen' => $this->ZONA_MARGEN, 'tipo' => $this->ZONA_TIPO,
            'lat' => round((float) $this->ZONA_LAT, 7), 'lng' => round((float) $this->ZONA_LNG, 7), 'radio' => (int) $this->ZONA_RADIO,
            'poligono' => $this->ZONA_POLIGONO, 'pk' => $this->ZONA_PK, 'orden' => $this->ZONA_ORDEN,
            'estado' => $this->ZONA_ESTADO, 'origen' => $this->ZONA_ORIGEN, 'precision' => $this->ZONA_PRECISIONCAPTURA,
            'nota' => $this->ZONA_NOTA, 'foto' => (bool) $this->ZONA_FOTO,
        ];
    }

    /** Foto geográfica para el historial. */
    public function geo(): array
    {
        return ['lat' => (float) $this->ZONA_LAT, 'lng' => (float) $this->ZONA_LNG, 'radio' => (int) $this->ZONA_RADIO,
            'poligono' => $this->ZONA_POLIGONO, 'estado' => $this->ZONA_ESTADO];
    }
}

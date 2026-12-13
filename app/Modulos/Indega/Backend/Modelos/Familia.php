<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Familia de producto (en el código original «Zone»/«zones»): grupo de productos de la bodega
 * (ej. envases 1.5L o vidrio Coca-Cola). Cada marbete cae en la familia cuyos SKU o patrones
 * coinciden con sus productos, y el armador toma los marbetes de la cola de su familia.
 */
class Familia extends ModeloIndega
{
    protected $table = 'IDG_FAMILIAS';

    protected $primaryKey = 'FAMI_ID';

    protected $filterKey = 'FAMI_CODIGO';

    const CREATED_AT = 'FAMI_FECHACREADO';

    const UPDATED_AT = 'FAMI_FECHAMODIFICADO';

    const DELETED_AT = 'FAMI_FECHAELIMINADO';

    const ESTADOS = ['idle', 'assigned', 'active', 'paused', 'done', 'incident'];

    const PRIORIDADES = ['alta', 'media', 'baja'];

    protected $fillable = ['BODE_ID', 'FAMI_CODIGO', 'FAMI_NOMBRE', 'FAMI_SECTOR', 'FAMI_POSX', 'FAMI_POSY', 'FAMI_ANCHO', 'FAMI_ALTO',
        'FAMI_ESTADO', 'FAMI_PRIORIDAD', 'FAMI_METAUNDHORA', 'FAMI_PROMEDIOMIN', 'FAMI_SESIONES', 'FAMI_REGLASSKUS', 'FAMI_REGLASPATRONES',
        'FAMI_CATALOGO', 'FAMI_PRODUCTOS', 'FAMI_MAESTROAT', 'FAMI_INCIDENCIANOTA', 'FAMI_INCIDENCIACLASE', 'FAMI_FIREBASEID'];

    protected $casts = [
        'FAMI_REGLASSKUS' => 'array',
        'FAMI_REGLASPATRONES' => 'array',
        'FAMI_CATALOGO' => 'array',
        'FAMI_PRODUCTOS' => 'array',
        'FAMI_POSX' => 'float',
        'FAMI_POSY' => 'float',
        'FAMI_ANCHO' => 'float',
        'FAMI_ALTO' => 'float',
        'FAMI_METAUNDHORA' => 'float',
        'FAMI_MAESTROAT' => 'datetime',
    ];

    public static function rules($id = 0)
    {
        return [
            'FAMI_CODIGO' => ['required', 'max:60'],
            'FAMI_NOMBRE' => ['nullable', 'max:120'],
            'FAMI_SECTOR' => ['nullable', 'in:A,B'],
            'FAMI_PRIORIDAD' => ['nullable', 'in:'.implode(',', self::PRIORIDADES)],
            'FAMI_METAUNDHORA' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function bodega(): BelongsTo
    {
        return $this->belongsTo(Bodega::class, 'BODE_ID', 'BODE_ID');
    }

    public function marbetes(): HasMany
    {
        return $this->hasMany(Marbete::class, 'FAMI_ID', 'FAMI_ID');
    }

    /** Nombre para mostrar: el nombre si lo tiene, si no el código. */
    public function getEtiquetaAttribute(): string
    {
        return $this->FAMI_NOMBRE ?: $this->FAMI_CODIGO;
    }

    public function tieneReglas(): bool
    {
        return ! empty($this->FAMI_REGLASSKUS) || ! empty($this->FAMI_REGLASPATRONES);
    }

    /** Forma JSON que usan las pantallas (mismos nombres de la app original). */
    public function paraVista(): array
    {
        return [
            'id' => $this->FAMI_ID,
            'code' => $this->FAMI_CODIGO,
            'name' => $this->FAMI_NOMBRE,
            'sector' => $this->FAMI_SECTOR,
            'position' => ['x' => $this->FAMI_POSX, 'y' => $this->FAMI_POSY],
            'w' => $this->FAMI_ANCHO,
            'h' => $this->FAMI_ALTO,
            'status' => $this->FAMI_ESTADO,
            'prioridad' => $this->FAMI_PRIORIDAD,
            'metaUndHora' => $this->FAMI_METAUNDHORA,
            'avgMinutes' => $this->FAMI_PROMEDIOMIN,
            'completedSessions' => $this->FAMI_SESIONES,
            'reglasSkus' => $this->FAMI_REGLASSKUS ?? [],
            'reglasPatrones' => $this->FAMI_REGLASPATRONES ?? [],
            'catalogo' => count($this->FAMI_CATALOGO ?? []),
            'totalProducts' => count($this->FAMI_PRODUCTOS ?? []),
            'incidentNote' => $this->FAMI_INCIDENCIANOTA,
            'incidentClass' => $this->FAMI_INCIDENCIACLASE,
        ];
    }
}

<?php

namespace App\Modulos\Indega\Backend\Modelos;

use App\Modulos\Indega\Backend\Servicios\Operacion\BloqueosServicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\ColaT2Servicio;
use App\Modulos\Indega\Backend\Servicios\Operacion\KitsServicio;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Marbete (en el código original «Membrete»): la orden de armado de un pallet. Trae ruta, pallet,
 * camión y la lista de productos con su cantidad. Vive en la cola de su familia hasta que un
 * armador lo toma; ahí corre el cronómetro (con pausas y almuerzo descontados) hasta que lo termina.
 */
class Marbete extends ModeloIndega
{
    protected $table = 'IDG_MARBETES';

    /** Relaciones que usa paraVista(): cárguelas con with() para no hacer una consulta por marbete. */
    public const PARA_VISTA = ['productos', 'familia', 'armador.tercero', 'carga', 'recogedor.tercero', 'revisor.tercero'];

    protected $primaryKey = 'MARB_ID';

    protected $filterKey = 'MARB_CODIGO';

    const CREATED_AT = 'MARB_FECHACREADO';

    const UPDATED_AT = 'MARB_FECHAMODIFICADO';

    const DELETED_AT = 'MARB_FECHAELIMINADO';

    const ESTADOS = ['pending', 'active', 'completed', 'cancelled'];

    protected $fillable = ['BODE_ID', 'FAMI_ID', 'CASA_ID', 'MARB_CODIGO', 'MARB_RUTA', 'MARB_RUTANOMBRE', 'MARB_PLACA', 'MARB_ETIQUETA', 'MARB_PALLET',
        'MARB_PALLETTOTAL', 'MARB_FECHAENTREGA', 'MARB_FAMILIATEXTO', 'MARB_CAMION', 'PERS_ID', 'MARB_ESTADO', 'MARB_ASIGNADOPOR',
        'MARB_TOTALPRODUCTOS', 'MARB_TOTALUNIDADES', 'MARB_ASIGNADOAT', 'MARB_INICIOAT', 'MARB_TOMADOAT', 'MARB_FINAT', 'MARB_DURACIONMS',
        'MARB_PAUSAMS', 'MARB_PAUSAS', 'MARB_PAUSADOAT', 'MARB_PAUSAMOTIVO', 'MARB_PAUSASDETALLE', 'MARB_PLANFEEDBACK', 'MARB_RECOGIDOAT',
        'MARB_RECOGIDOPOR', 'MARB_REVISADOAT', 'MARB_REVISADOPOR', 'MARB_REVISIONNOTA', 'MARB_ARCHIVADO', 'MARB_ARCHIVADOAT', 'MARB_FIREBASEID',
        'MARB_TIPO', 'MARB_KITTIPO', 'MARB_KITS', 'MARB_AUDITAR'];

    protected $casts = [
        'MARB_PAUSAMOTIVO' => 'array',
        'MARB_PAUSASDETALLE' => 'array',
        'MARB_PLANFEEDBACK' => 'array',
        'MARB_ARCHIVADO' => 'boolean',
        'MARB_AUDITAR' => 'boolean',
        'MARB_KITS' => 'integer',
        'MARB_DURACIONMS' => 'integer',
        'MARB_PAUSAMS' => 'integer',
        'MARB_ASIGNADOAT' => 'datetime',
        'MARB_INICIOAT' => 'datetime',
        'MARB_TOMADOAT' => 'datetime',
        'MARB_FINAT' => 'datetime',
        'MARB_PAUSADOAT' => 'datetime',
        'MARB_RECOGIDOAT' => 'datetime',
        'MARB_REVISADOAT' => 'datetime',
        'MARB_ARCHIVADOAT' => 'datetime',
    ];

    public function bodega(): BelongsTo
    {
        return $this->belongsTo(Bodega::class, 'BODE_ID', 'BODE_ID');
    }

    public function familia(): BelongsTo
    {
        return $this->belongsTo(Familia::class, 'FAMI_ID', 'FAMI_ID');
    }

    public function armador(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'PERS_ID', 'PERS_ID');
    }

    /** Patinador que recogió el pallet. */
    public function recogedor(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'MARB_RECOGIDOPOR', 'PERS_ID');
    }

    /** Supervisor que lo revisó en piso. */
    public function revisor(): BelongsTo
    {
        return $this->belongsTo(Personal::class, 'MARB_REVISADOPOR', 'PERS_ID');
    }

    public function carga(): BelongsTo
    {
        return $this->belongsTo(Carga::class, 'CASA_ID', 'CASA_ID');
    }

    /** Productos vigentes del checklist (sin los que quitó el administrador), en el orden del PDF. */
    public function productos(): HasMany
    {
        return $this->hasMany(MarbeteProducto::class, 'MARB_ID', 'MARB_ID')->whereNull('MAPR_QUITADOAT')->orderBy('MAPR_ORDEN');
    }

    /** Todos, incluidos los quitados (historial de complementos). */
    public function todosLosProductos(): HasMany
    {
        return $this->hasMany(MarbeteProducto::class, 'MARB_ID', 'MARB_ID')->orderBy('MAPR_ORDEN');
    }

    /** Marbetes del turno: no archivados (se archivan al finalizar la jornada). */
    public function scopeDelTurno($q)
    {
        return $q->where('MARB_ARCHIVADO', false);
    }

    public function scopeEnCola($q)
    {
        return $q->where('MARB_ESTADO', 'pending')->whereNull('PERS_ID');
    }

    /** Recalcula totales desde los productos vigentes. */
    public function recalcularTotales(): void
    {
        $ps = $this->productos()->get(['MAPR_CANTIDAD']);
        $this->MARB_TOTALPRODUCTOS = $ps->count();
        $this->MARB_TOTALUNIDADES = (int) $ps->sum('MAPR_CANTIDAD');
    }

    /** Ruta corta para mostrar en grande (2P15/1 o la parte final de la ruta SAP). */
    public function rutaCorta(): ?string
    {
        if ($this->MARB_RUTANOMBRE) {
            return $this->MARB_RUTANOMBRE;
        }
        if (! $this->MARB_RUTA) {
            return null;
        }

        return explode('/', $this->MARB_RUTA)[0] ?: null;
    }

    /**
     * Forma JSON que usan las pantallas: los mismos nombres de campo de la app original
     * (code, zonaCode, products[], startedAt en ms…) para que la lógica de pantalla no cambie.
     */
    public function paraVista(bool $conProductos = true): array
    {
        $d = [
            'id' => $this->MARB_ID,
            'code' => $this->MARB_CODIGO,
            'ruta' => $this->MARB_RUTA,
            'rutaNombre' => $this->MARB_RUTANOMBRE,
            'rutaCorta' => $this->rutaCorta(),
            'placa' => $this->MARB_PLACA,
            'etiqueta' => $this->MARB_ETIQUETA,
            'pallet' => $this->MARB_PALLET,
            'palletTotal' => $this->MARB_PALLETTOTAL,
            'fechaEntrega' => $this->MARB_FECHAENTREGA,
            'familia' => $this->MARB_FAMILIATEXTO,
            'camion' => $this->MARB_CAMION,
            // Orden de la cola: rango en el Cargue T2 del día (chip «#3 · ANDEN2») y prioridad del camión
            ...ColaT2Servicio::info($this),
            'zonaId' => $this->FAMI_ID,
            'zonaCode' => $this->familia?->FAMI_CODIGO,
            'armadorId' => $this->PERS_ID,
            'armadorName' => $this->armador?->nombre,
            'status' => $this->MARB_ESTADO,
            'asignadoPorName' => $this->MARB_ASIGNADOPOR,
            'cargaId' => $this->CASA_ID,
            'cargaAt' => $this->carga ? $this->carga->ms('CASA_FECHACREADO') : null,
            'cargaArchivo' => $this->carga?->CASA_ARCHIVOS,
            'cargaPorName' => $this->carga?->CASA_POR,
            'totalProducts' => (int) $this->MARB_TOTALPRODUCTOS,
            'totalUnits' => (int) $this->MARB_TOTALUNIDADES,
            'createdAt' => $this->ms('MARB_FECHACREADO'),
            'assignedAt' => $this->ms('MARB_ASIGNADOAT'),
            'startedAt' => $this->ms('MARB_INICIOAT'),
            'claimedAt' => $this->ms('MARB_TOMADOAT'),
            'finishedAt' => $this->ms('MARB_FINAT'),
            'durationMs' => $this->MARB_DURACIONMS,
            'pauseMs' => (int) $this->MARB_PAUSAMS,
            'pauseCount' => (int) $this->MARB_PAUSAS,
            'pausedAt' => $this->ms('MARB_PAUSADOAT'),
            'pausaMotivo' => $this->MARB_PAUSAMOTIVO,
            'pausas' => $this->MARB_PAUSASDETALLE ?? [],
            'planFeedback' => $this->MARB_PLANFEEDBACK,
            'recogidoAt' => $this->ms('MARB_RECOGIDOAT'),
            'recogidoPor' => $this->MARB_RECOGIDOPOR,
            'recogidoPorName' => $this->MARB_RECOGIDOPOR ? $this->recogedor?->nombre : null,
            'revisadoAt' => $this->ms('MARB_REVISADOAT'),
            'revisadoPorName' => $this->MARB_REVISADOAT ? ($this->revisor?->nombre ?? $this->MARB_MODIFICADOPOR) : null,
            'revisionNota' => $this->MARB_REVISIONNOTA,
            'archived' => (bool) $this->MARB_ARCHIVADO,
            // Día completo: kit (receta y tiempo estándar), bloqueo vigente y muestra de auditoría.
            'tipo' => $this->MARB_TIPO ?: 'normal',
            'kitTipo' => $this->MARB_KITTIPO,
            'kits' => $this->MARB_KITS,
            'kit' => KitsServicio::info($this),
            'bloqueo' => in_array($this->MARB_ESTADO, ['pending', 'active'], true) ? BloqueosServicio::vista(BloqueosServicio::de($this)) : null,
            'auditar' => (bool) $this->MARB_AUDITAR,
            'lastEditedByName' => $this->MARB_MODIFICADOPOR,
            'lastEditedAt' => $this->ms('MARB_FECHAMODIFICADO'),
        ];
        if ($conProductos) {
            $d['products'] = $this->productos->map->paraVista()->values()->all();
        }

        return $d;
    }
}

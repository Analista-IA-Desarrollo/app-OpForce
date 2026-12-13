<?php

namespace App\Modulos\Indega\Backend\Modelos;

use App\Models\User;
use App\Modulos\Personal\Backend\Modelos\Tercero;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Personal de piso de una bodega (antes colección «armadores»). La persona es un TERCERO de OpForce
 * (cédula y nombre salen de ahí, no se duplican) y entra a la app de piso con un usuario de OpForce
 * que se crea solo (rol «indega-piso»). PERS_ROL: armador (por defecto), supervisor, patinador, contador, auditor,
 * retornos o montacarga. Cada rol entra a su pantalla y solo hace lo suyo (FUNCIONES); el supervisor puede todo
 * (cubre al que falte en el turno).
 */
class Personal extends ModeloIndega
{
    protected $table = 'IDG_PERSONAL';

    protected $primaryKey = 'PERS_ID';

    protected $filterKey = 'TERC_ID';

    const CREATED_AT = 'PERS_FECHACREADO';

    const UPDATED_AT = 'PERS_FECHAMODIFICADO';

    const DELETED_AT = 'PERS_FECHAELIMINADO';

    const ROLES = ['armador', 'supervisor', 'patinador', 'contador', 'auditor', 'retornos', 'montacarga'];

    /** Nombre del cargo para mostrar. */
    const CARGOS = ['armador' => 'Armador', 'supervisor' => 'Supervisor', 'patinador' => 'Patinador', 'contador' => 'Contador de inventario',
        'auditor' => 'Auditor de cargue', 'retornos' => 'Auxiliar de retornos', 'montacarga' => 'Montacarguista'];

    /**
     * Qué hace cada rol en la operación de piso (además del supervisor, que puede todo):
     *  despacho  patio, puertas, lecturas de portería, auditoría de pallets y manifiestos
     *  cargue    marcar pallets en el camión, firma y cierre del cargue
     *  retornos  registrar devoluciones y envases del camión que vuelve, y clasificarlas
     *  inventario  consultar existencias y trasladar/bloquear stock
     *  conteo    conteos cíclicos y reportar producto fuera de su lugar
     *  mover     reabastecer el picking y cumplir las tareas de reubicar
     */
    const FUNCIONES = [
        'despacho' => ['auditor'],
        'cargue' => ['patinador', 'montacarga', 'auditor'],
        'retornos' => ['retornos'],
        'inventario' => ['contador'],
        'conteo' => ['contador'],
        'mover' => ['patinador', 'montacarga'],
    ];

    /** Colores de la app original para el avatar. */
    const COLORES = ['#0E7C7B', '#2563EB', '#D97706', '#7C3AED', '#DB2777', '#059669', '#DC2626', '#0891B2', '#65A30D', '#9333EA'];

    protected $fillable = ['BODE_ID', 'TERC_ID', 'USER_ID', 'PERS_ROL', 'PERS_COLOR', 'PERS_COSTOHORA', 'PERS_FAMILIASSUPERVISA', 'FAMI_ID',
        'PERS_MOVIDOAT', 'PERS_MOVIDOPOR', 'PERS_MOVIDOMOTIVO', 'PERS_PRODH', 'PERS_CUMPL', 'PERS_INC', 'PERS_STATSAT', 'PERS_ASISTENCIA',
        'PERS_ACTIVO', 'PERS_FIREBASEID'];

    protected $casts = [
        'PERS_FAMILIASSUPERVISA' => 'array',
        'PERS_ASISTENCIA' => 'array',
        'PERS_ACTIVO' => 'boolean',
        'PERS_MOVIDOAT' => 'datetime',
        'PERS_STATSAT' => 'datetime',
        'PERS_COSTOHORA' => 'float',
    ];

    public static function rules($id = 0)
    {
        return [
            'TERC_ID' => ['required', 'integer', 'exists:TERCEROS,TERC_ID'],
            'PERS_ROL' => ['required', 'in:'.implode(',', self::ROLES)],
            'PERS_COSTOHORA' => ['nullable', 'numeric', 'min:0'],
        ];
    }

    public function bodega(): BelongsTo
    {
        return $this->belongsTo(Bodega::class, 'BODE_ID', 'BODE_ID');
    }

    public function tercero(): BelongsTo
    {
        return $this->belongsTo(Tercero::class, 'TERC_ID', 'TERC_ID');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'USER_ID', 'id');
    }

    public function familia(): BelongsTo
    {
        return $this->belongsTo(Familia::class, 'FAMI_ID', 'FAMI_ID');
    }

    public function marbetes(): HasMany
    {
        return $this->hasMany(Marbete::class, 'PERS_ID', 'PERS_ID');
    }

    public function scopeArmadores($q)
    {
        return $q->where('PERS_ROL', 'armador');
    }

    public function rol(): string
    {
        return $this->PERS_ROL ?: 'armador';
    }

    /** ¿Esta persona hace esa función (FUNCIONES)? El supervisor hace todas. */
    public function hace(string $funcion): bool
    {
        return $this->rol() === 'supervisor' || in_array($this->rol(), self::FUNCIONES[$funcion] ?? [], true);
    }

    /** Funciones del rol (para armar sus pantallas y lo que se le manda en el estado). */
    public function funciones(): array
    {
        return array_values(array_filter(array_keys(self::FUNCIONES), fn ($f) => $this->hace($f)));
    }

    public function esArmador(): bool
    {
        return ($this->PERS_ROL ?: 'armador') === 'armador';
    }

    public function getNombreAttribute(): string
    {
        return (string) ($this->tercero?->TERC_NOMBRE ?? 'Sin nombre');
    }

    public function getCedulaAttribute(): ?string
    {
        return $this->tercero?->TERC_IDENTIFICACION;
    }

    /** Color del avatar (sin cargar relaciones: lo usa el ranking por cada armador). */
    public function color(): string
    {
        return $this->PERS_COLOR ?: self::COLORES[$this->PERS_ID % count(self::COLORES)];
    }

    public function paraVista(): array
    {
        return [
            'id' => $this->PERS_ID,
            'name' => $this->nombre,
            'cedula' => $this->cedula,
            'rol' => $this->PERS_ROL,
            'color' => $this->color(),
            'zonaAsignadaId' => $this->FAMI_ID,
            'zonaAsignadaCode' => $this->familia?->FAMI_CODIGO,
            'movidoAt' => $this->ms('PERS_MOVIDOAT'),
            'movidoPor' => $this->PERS_MOVIDOPOR,
            'movidoMotivo' => $this->PERS_MOVIDOMOTIVO,
            'familiasSupervisa' => $this->PERS_FAMILIASSUPERVISA ?? [],
            'prodH' => $this->PERS_PRODH,
            'cumpl' => $this->PERS_CUMPL,
            'inc' => $this->PERS_INC,
            'costPerHour' => $this->PERS_COSTOHORA,
            'activo' => $this->PERS_ACTIVO,
        ];
    }
}

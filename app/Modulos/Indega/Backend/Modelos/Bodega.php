<?php

namespace App\Modulos\Indega\Backend\Modelos;

use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Bodega de INDEGA (antes «company» de Firestore): su configuración operativa y el estado de la jornada.
 *
 * BODE_CONFIG guarda lo que el administrador ajusta en Configuración (mismas claves que la app original):
 *   turnoMananaInicio/Fin, turnoTardeInicio/Fin, turnoNocheInicio/Fin, almuerzoInicio, almuerzoDuracionMin,
 *   metaProdHora, metaMinutosZona, pausaMotivos[], skusPrioritarios[], cajasPorCama{}, cajasPorCamaFormato{},
 *   formatos{}, maestro{}, estiba{}, costoHoraDefault.
 */
class Bodega extends ModeloIndega
{
    protected $table = 'IDG_BODEGAS';

    protected $primaryKey = 'BODE_ID';

    protected $filterKey = 'BODE_NOMBRE';

    const CREATED_AT = 'BODE_FECHACREADO';

    const UPDATED_AT = 'BODE_FECHAMODIFICADO';

    const DELETED_AT = 'BODE_FECHAELIMINADO';

    protected $fillable = ['BODE_NOMBRE', 'BODE_DIRECCION', 'BODE_LOGO', 'BODE_CONFIG', 'BODE_JORNADAACTIVA', 'BODE_JORNADAINICIO',
        'BODE_JORNADAPAUSA', 'BODE_TURNOINICIO', 'BODE_TURNOFIN', 'BODE_FIREBASEID'];

    protected $casts = [
        'BODE_CONFIG' => 'array',
        'BODE_JORNADAACTIVA' => 'boolean',
        'BODE_JORNADAINICIO' => 'datetime',
        'BODE_JORNADAPAUSA' => 'datetime',
    ];

    /** Motivos sugeridos (config-pausas.tsx) si el administrador no ha configurado ninguno. */
    const MOTIVOS_PAUSA_DEFECTO = [
        ['id' => 'bano', 'nombre' => 'Baño', 'minutos' => 10, 'maxPorTurno' => 3, 'activo' => true],
        ['id' => 'hidratacion', 'nombre' => 'Hidratación', 'minutos' => 5, 'maxPorTurno' => null, 'activo' => true],
        ['id' => 'supervisor', 'nombre' => 'Llamado del supervisor', 'minutos' => 15, 'maxPorTurno' => null, 'activo' => true],
        ['id' => 'pausa-activa', 'nombre' => 'Pausa activa', 'minutos' => 10, 'maxPorTurno' => 1, 'activo' => true],
        ['id' => 'equipo', 'nombre' => 'Falla de equipo / montacargas', 'minutos' => 20, 'maxPorTurno' => null, 'activo' => true],
    ];

    /** Motivos de incidencia sugeridos (config-incidencias.tsx) si el administrador no ha guardado ninguno. */
    const MOTIVOS_INCIDENCIA_DEFECTO = [
        ['id' => 'faltante', 'nombre' => 'Faltante (no hay en el rack)', 'activo' => true],
        ['id' => 'danado', 'nombre' => 'Producto dañado', 'activo' => true],
        ['id' => 'etiqueta', 'nombre' => 'Etiqueta o código ilegible', 'activo' => true],
        ['id' => 'ubicacion', 'nombre' => 'Ubicación equivocada', 'activo' => true],
        ['id' => 'cantidad', 'nombre' => 'Cantidad incompleta', 'activo' => true],
    ];

    public static function rules($id = 0)
    {
        return ['BODE_NOMBRE' => ['required', 'max:120']];
    }

    public function familias(): HasMany
    {
        return $this->hasMany(Familia::class, 'BODE_ID', 'BODE_ID');
    }

    public function marbetes(): HasMany
    {
        return $this->hasMany(Marbete::class, 'BODE_ID', 'BODE_ID');
    }

    public function personal(): HasMany
    {
        return $this->hasMany(Personal::class, 'BODE_ID', 'BODE_ID');
    }

    /** Valor de configuración (BODE_CONFIG[$clave]). */
    public function cfg(string $clave, mixed $defecto = null): mixed
    {
        return data_get($this->BODE_CONFIG ?? [], $clave, $defecto);
    }

    /** Cambia claves de la configuración sin pisar las demás. */
    public function ajustarConfig(array $cambios): void
    {
        $this->BODE_CONFIG = array_replace($this->BODE_CONFIG ?? [], $cambios);
    }

    /** {inicio: "HH:MM"|null, duracionMin} del almuerzo (descuenta del cronómetro). */
    public function almuerzo(): array
    {
        return ['inicio' => $this->cfg('almuerzoInicio') ?: null, 'duracionMin' => (int) $this->cfg('almuerzoDuracionMin', 0)];
    }

    /** Motivos de pausa activos. */
    public function motivosPausa(): array
    {
        $lista = $this->cfg('pausaMotivos');
        $lista = is_array($lista) && $lista ? $lista : self::MOTIVOS_PAUSA_DEFECTO;

        return array_values(array_filter($lista, fn ($m) => ($m['activo'] ?? true) !== false && ! empty($m['nombre'])));
    }

    /** Motivos de incidencia que ve el armador: los activos guardados, o los sugeridos si nunca se guardaron. */
    public function motivosIncidencia(): array
    {
        $lista = $this->cfg('incidenciaMotivos');
        if (! is_array($lista)) {
            return self::MOTIVOS_INCIDENCIA_DEFECTO;
        }

        return array_values(array_filter($lista, fn ($m) => ($m['activo'] ?? true) !== false && trim((string) ($m['nombre'] ?? '')) !== ''));
    }

    public function jornadaPausada(): bool
    {
        return $this->BODE_JORNADAACTIVA && $this->BODE_JORNADAPAUSA !== null;
    }
}

<?php

namespace App\Modulos\Correo\Backend\Modelos;

use App\Models\ModelWithSoftDeletes;

/**
 * Asistente de correo de una persona · tabla CORREO_ASISTENTES (prefijo CRAS_).
 * Los tokens de Google se guardan cifrados (cast «encrypted», con la APP_KEY) y nunca salen del servidor.
 */
class CorreoAsistente extends ModelWithSoftDeletes
{
    protected $table = 'CORREO_ASISTENTES';

    protected $primaryKey = 'CRAS_ID';

    protected $filterKey = 'CRAS_EMAIL';

    const CREATED_AT = 'CRAS_FECHACREADO';

    const UPDATED_AT = 'CRAS_FECHAMODIFICADO';

    const DELETED_AT = 'CRAS_FECHAELIMINADO';

    protected $fillable = [
        'USER_ID', 'CRAS_EMAIL', 'CRAS_NOMBRE', 'CRAS_TOKENREFRESCO', 'CRAS_TOKENACCESO', 'CRAS_TOKENVENCE', 'CRAS_ALCANCES',
        'CRAS_CONECTADO', 'CRAS_CONFIG', 'CRAS_ENTRENAMIENTO', 'CRAS_MEMORIA', 'CRAS_ESTADOS', 'CRAS_PROGRESO',
        'CRAS_TAREAS', 'CRAS_RECORDATORIOS', 'CRAS_RESUMEN',
    ];

    protected $hidden = ['CRAS_TOKENREFRESCO', 'CRAS_TOKENACCESO'];

    /** No se auditan los tokens (no deben quedar en la tabla de auditoría). */
    protected $auditExclude = ['CRAS_TOKENREFRESCO', 'CRAS_TOKENACCESO', 'CRAS_ESTADOS', 'CRAS_PROGRESO', 'CRAS_RESUMEN'];

    protected $casts = [
        'CRAS_TOKENREFRESCO' => 'encrypted',
        'CRAS_TOKENACCESO' => 'encrypted',
        'CRAS_TOKENVENCE' => 'datetime',
        'CRAS_CONECTADO' => 'datetime',
        'CRAS_CONFIG' => 'array',
        'CRAS_ENTRENAMIENTO' => 'array',
        'CRAS_MEMORIA' => 'array',
        'CRAS_ESTADOS' => 'array',
        'CRAS_PROGRESO' => 'array',
        'CRAS_TAREAS' => 'array',
        'CRAS_RECORDATORIOS' => 'array',
        'CRAS_RESUMEN' => 'array',
    ];

    public static function rules($id = 0)
    {
        return [];
    }

    public static function de(int $userId): self
    {
        return static::firstOrCreate(['USER_ID' => $userId]);
    }

    public function conectado(): bool
    {
        return (bool) ($this->CRAS_TOKENREFRESCO && $this->CRAS_EMAIL);
    }

    /** ¿Aceptó el permiso de Google Calendar? */
    public function conCalendario(): bool
    {
        return $this->conectado() && str_contains((string) $this->CRAS_ALCANCES, (string) config('correo.google.calendario'));
    }
}

<?php

namespace App\Modulos\Mantenimiento\Backend\Eventos\Observadores;

use App\Modulos\Agricola\Backend\Modelos\Apuntamiento;
use App\Modulos\Fluvial\Backend\Modelos\TiempoFluvial;
use App\Modulos\Mantenimiento\Backend\Servicios\Fuentes\Fuentes;
use App\Modulos\Transporte\Backend\Modelos\Preoperacional;
use App\Modulos\Transporte\Backend\Modelos\Tanqueo;
use Illuminate\Database\Eloquent\Model;

/**
 * Lleva el uso (horas/km) de la operación al maestro de mantenimiento:
 * viaje fluvial (FLUVIAL), tanqueo (TANQUEO), reporte de ruta (PREOPERACIONAL) y apuntamiento
 * agrícola (APUNTAMIENTO). Guardar/restaurar registra o actualiza la lectura; borrar la quita.
 * Nunca interrumpe el guardado (ver Fuentes::seguro).
 */
class LecturasObserver
{
    /** Clase del modelo => [método de Fuentes, ORIGEN de la lectura]. */
    public const FUENTES = [
        TiempoFluvial::class => ['tiempoFluvial', 'FLUVIAL'],
        Tanqueo::class => ['tanqueo', 'TANQUEO'],
        Preoperacional::class => ['preoperacional', 'PREOPERACIONAL'],
        Apuntamiento::class => ['apuntamiento', 'APUNTAMIENTO'],
    ];

    public function saved(Model $m): void
    {
        if ($f = $this->fuente($m)) {
            Fuentes::{$f[0]}($m);
        }
    }

    public function restored(Model $m): void
    {
        $this->saved($m);
    }

    public function deleted(Model $m): void
    {
        if ($f = $this->fuente($m)) {
            Fuentes::quitarLecturas($f[1], (int) $m->getKey());
        }
    }

    protected function fuente(Model $m): ?array
    {
        foreach (static::FUENTES as $clase => $f) {
            if ($m instanceof $clase) {
                return $f;
            }
        }

        return null;
    }
}

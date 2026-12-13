<?php

namespace App\Modulos\Tic\Backend\Servicios\Motor;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;

/**
 * Fechas del motor de la Plataforma TI. Todo es hora local de Colombia (America/Bogota), sin conversión de zona,
 * igual que el original (iso_ / parse_ gs:117-130) y que las columnas timestamp sin zona de OpForce.
 * Formato de intercambio: 'Y-m-d\TH:i:s' (fecha y hora) y 'Y-m-d' (solo fecha).
 */
final class Fecha
{
    public const ZONA = 'America/Bogota';

    public const MESES = ['enero', 'febrero', 'marzo', 'abril', 'mayo', 'junio', 'julio', 'agosto', 'septiembre', 'octubre', 'noviembre', 'diciembre'];

    public static function zona(): DateTimeZone
    {
        return new DateTimeZone(self::ZONA);
    }

    public static function ahora(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', self::zona());
    }

    /**
     * Interpreta una fecha como parse_ (gs:124): DateTime, 'yyyy-MM-dd[THH:mm[:ss]]' o 'yyyy-MM-dd HH:mm:ss'.
     * Vacío o inválido → null.
     */
    public static function leer(mixed $v): ?DateTimeImmutable
    {
        if ($v instanceof DateTimeInterface) {
            return DateTimeImmutable::createFromFormat('Y-m-d H:i:s', $v->format('Y-m-d H:i:s'), self::zona()) ?: null;
        }
        if ($v === null || $v === '') {
            return null;
        }
        $s = trim((string) $v);
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})(?:[T ](\d{2}):(\d{2})(?::(\d{2}))?)?/', $s, $m)) {
            if (! checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                return null;
            }

            return (new DateTimeImmutable('now', self::zona()))
                ->setDate((int) $m[1], (int) $m[2], (int) $m[3])
                ->setTime((int) ($m[4] ?? 0), (int) ($m[5] ?? 0), (int) ($m[6] ?? 0));
        }

        return null;
    }

    /** 'Y-m-d\TH:i:s' (o '' si no hay fecha), como iso_ (gs:117). */
    public static function iso(?DateTimeInterface $d): string
    {
        return $d ? $d->format('Y-m-d\TH:i:s') : '';
    }

    public static function ymd(?DateTimeInterface $d): string
    {
        return $d ? $d->format('Y-m-d') : '';
    }

    /** Primeros 10 caracteres de una fecha en texto ('' si no hay). */
    public static function dia(mixed $v): string
    {
        if ($v instanceof DateTimeInterface) {
            return $v->format('Y-m-d');
        }

        return $v === null ? '' : substr((string) $v, 0, 10);
    }

    /** Solo la fecha (medianoche) de 'yyyy-MM-dd…', como fechaDe_ (gs:2235). */
    public static function soloFecha(mixed $v): ?DateTimeImmutable
    {
        $d = self::leer(self::dia($v));

        return $d?->setTime(0, 0, 0);
    }

    /** 'yyyy-MM' + delta meses (rangoMes_ gs:2229). */
    public static function sumarMesesYm(string $ym, int $delta): string
    {
        $a = (int) substr($ym, 0, 4);
        $m = (int) substr($ym, 5, 2) - 1 + $delta;
        $a += intdiv($m - (($m % 12 + 12) % 12), 12);
        $m = ($m % 12 + 12) % 12;

        return sprintf('%04d-%02d', $a, $m + 1);
    }

    /** Horas de reloj entre dos fechas (b − a). */
    public static function horasEntre(DateTimeInterface $a, DateTimeInterface $b): float
    {
        return ($b->getTimestamp() - $a->getTimestamp()) / 3600;
    }

    /** Años entre dos fechas con años de 365,25 días (anios_ gs:2971); null si falta alguna. */
    public static function anios(mixed $desde, mixed $hasta): ?float
    {
        $a = self::leer($desde);
        $b = self::leer($hasta);

        return $a && $b ? ($b->getTimestamp() - $a->getTimestamp()) / (365.25 * 86400) : null;
    }
}

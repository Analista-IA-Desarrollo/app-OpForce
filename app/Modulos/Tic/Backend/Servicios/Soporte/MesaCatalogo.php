<?php

namespace App\Modulos\Tic\Backend\Servicios\Soporte;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use Illuminate\Support\Facades\DB;

/**
 * Mesa de ayuda (frente A): textos de estado y prioridad tal como los conoce la gente de la Plataforma TI,
 * conversión con los códigos de TIC_SOLICITUDES y listas de los catálogos (TIC_CATALOGOS o los valores por defecto).
 */
final class MesaCatalogo
{
    /** Estado (texto de la Plataforma TI) => [código TISO_ESTADO, color, icono]. */
    public const ESTADOS = [
        'Nuevo' => ['nueva', '#3E8EF7', 'fas fa-inbox'],
        'Asignado' => ['asignada', '#7D6B9E', 'fas fa-user-check'],
        'En proceso' => ['en_curso', '#18509E', 'fas fa-gears'],
        'En espera' => ['en_espera', '#B8964A', 'fas fa-hourglass-half'],
        'Resuelto' => ['resuelta', '#2FBF71', 'fas fa-circle-check'],
        'Cerrado' => ['cerrada', '#566577', 'fas fa-lock'],
    ];

    public const PRIORIDADES = [
        'Crítica' => ['critica', '#E8457A'],
        'Alta' => ['alta', '#F5A623'],
        'Media' => ['media', '#3E8EF7'],
        'Baja' => ['baja', '#5B8A9A'],
    ];

    public const ABIERTOS = ['nueva', 'asignada', 'en_curso', 'en_espera'];

    /** Adjuntos (ADJ_EXT gs:2163-2168): imágenes, PDF, Office, texto, CSV o ZIP; 4 MB; 3 por envío; 10 por caso. */
    public const ADJ_EXT = ['png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf', 'txt', 'log', 'csv', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'zip'];

    public const ADJ_MAX_KB = 4096;

    public const ADJ_POR_VEZ = 3;

    public const ADJ_POR_CASO = 10;

    public static function estado(?string $codigo): string
    {
        foreach (self::ESTADOS as $txt => [$c]) {
            if ($c === $codigo) {
                return $txt;
            }
        }

        return $codigo === 'cancelada' ? 'Cerrado' : 'Nuevo';
    }

    public static function codigoEstado(string $texto): ?string
    {
        return self::ESTADOS[$texto][0] ?? null;
    }

    public static function prioridad(?string $codigo): string
    {
        foreach (self::PRIORIDADES as $txt => [$c]) {
            if ($c === $codigo) {
                return $txt;
            }
        }

        return 'Media';
    }

    public static function codigoPrioridad(string $texto): ?string
    {
        return self::PRIORIDADES[$texto][0] ?? null;
    }

    public static function colorEstado(string $texto): string
    {
        return self::ESTADOS[$texto][1] ?? '#566577';
    }

    public static function colorPrioridad(string $texto): string
    {
        return self::PRIORIDADES[$texto][1] ?? '#566577';
    }

    /** Valores de una lista (TIC_CATALOGOS activos; si la lista no tiene filas, los valores por defecto, como catalogo_ gs:405). */
    public static function lista(string $lista): array
    {
        try {
            $v = DB::table('TIC_CATALOGOS')->where('TICT_LISTA', $lista)->where('TICT_ACTIVO', true)->whereNull('TICT_FECHAELIMINADO')
                ->orderBy('TICT_ORDEN')->orderBy('TICT_VALOR')->pluck('TICT_VALOR')->all();
        } catch (\Throwable) {
            $v = [];
        }

        return $v ?: (PlataformaTiCatalogo::CATALOGOS[$lista] ?? []);
    }

    public static function empresas(): array
    {
        return PlataformaTiCatalogo::EMPRESAS;
    }

    /** Compañías válidas para un caso de la línea dada (la gestión de usuarios admite las de Gestión Humana). */
    public static function empresasDe(?string $linea): array
    {
        return $linea === PlataformaTiCatalogo::LINEA_USUARIOS ? PlataformaTiCatalogo::EMPRESAS_USUARIOS : self::empresas();
    }

    /** Líneas válidas al guardar un caso: las del catálogo y siempre la de gestión de usuarios (la usa Gestión Humana). */
    public static function lineasSoporte(): array
    {
        return array_values(array_unique([...self::lista('LineaSoporte'), PlataformaTiCatalogo::LINEA_USUARIOS]));
    }

    public static function esGestionUsuarios(?string $linea): bool
    {
        return $linea === PlataformaTiCatalogo::LINEA_USUARIOS;
    }

    /** Fecha de la base (Carbon o texto) → DateTimeImmutable en la zona de la plataforma, o null. */
    public static function f(mixed $v): ?\DateTimeImmutable
    {
        return Fecha::leer($v);
    }

    /** Fecha para guardar en un timestamp sin zona. */
    public static function db(?\DateTimeInterface $d): ?string
    {
        return $d ? $d->format('Y-m-d H:i:s') : null;
    }
}

<?php

namespace App\Modulos\GestionHumana\Backend\Catalogos;

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;

/**
 * Listas fijas de los formularios de usuario a TI (docs/modulos/gestion-humana-especificacion.md §2).
 * Vienen de Gestion-Humana-TI (React): ciudades de UsuarioNuevoForm.jsx y cargos de CargoNuevoForm.jsx:94-172.
 * Las solicitudes son casos de la mesa de ayuda de TI (línea «Gestión de usuarios»): empresas, sistemas y equipo
 * salen del catálogo de la Plataforma TI para que los dos lados usen los mismos valores.
 */
class SolicitudesTiCatalogo
{
    public const PERMISO_CREAR = 'gh-solicitudes-ti-crear';

    /** código (TISO_DATOS.tipo) => [texto, icono] */
    public const TIPOS = [
        'REEMPLAZO' => ['Ingreso · reemplazo', 'fas fa-people-arrows'],
        'CARGO_NUEVO' => ['Ingreso · cargo nuevo', 'fas fa-user-plus'],
        'RETIRO' => ['Retiro', 'fas fa-user-slash'],
    ];

    public const EMPRESAS = PlataformaTiCatalogo::EMPRESAS_USUARIOS;

    public const SISTEMAS = PlataformaTiCatalogo::SISTEMAS_USUARIO;

    public const EQUIPO = PlataformaTiCatalogo::EQUIPO_USUARIO;

    public const CIUDADES = ['CALI', 'MEDELLIN', 'BOGOTA', 'BARRANQUILLA', 'BUCARAMANGA', 'PEREIRA', 'PASTO', 'BUGA'];

    /** Cargos administrativos del original (sugerencias; también se ofrecen los de CARGOS y los ya usados). */
    public const CARGOS = [
        'GERENTE', 'GERENTE GENERAL', 'GERENTE ADMINISTRATIVO', 'GERENTE COMERCIAL', 'GERENTE FINANCIERO', 'GERENTE DE OPERACIONES',
        'DIRECTOR', 'DIRECTOR ADMINISTRATIVO', 'DIRECTOR COMERCIAL', 'DIRECTOR FINANCIERO', 'DIRECTOR DE GESTION HUMANA', 'DIRECTOR DE OPERACIONES',
        'DIRECTOR JURIDICO', 'DIRECTOR DE TECNOLOGIA', 'COORDINADOR', 'COORDINADOR ADMINISTRATIVO', 'COORDINADOR COMERCIAL', 'COORDINADOR CONTABLE',
        'COORDINADOR DE CARTERA', 'COORDINADOR DE COMPRAS', 'COORDINADOR DE DESARROLLO', 'COORDINADOR DE GESTION HUMANA', 'COORDINADOR DE NOMINA',
        'COORDINADOR DE OPERACIONES', 'COORDINADOR DE SELECCION', 'COORDINADOR SST', 'COORDINADOR DE TESORERIA', 'COORDINADOR DE TI', 'JEFE',
        'JEFE ADMINISTRATIVO', 'JEFE CONTABLE', 'JEFE DE NOMINA', 'JEFE DE OPERACIONES', 'ANALISTA', 'ANALISTA ADMINISTRATIVO', 'ANALISTA CONTABLE',
        'ANALISTA DE CARTERA', 'ANALISTA DE COMPRAS', 'ANALISTA DE DESARROLLO', 'ANALISTA DE GESTION HUMANA', 'ANALISTA DE NOMINA', 'ANALISTA DE SELECCION',
        'ANALISTA DE SOPORTE TI', 'ANALISTA SST', 'ANALISTA DE TESORERIA', 'ANALISTA FINANCIERO', 'ANALISTA JURIDICO', 'ABOGADO', 'CONTADOR',
        'ASISTENTE', 'ASISTENTE ADMINISTRATIVO', 'ASISTENTE COMERCIAL', 'ASISTENTE CONTABLE', 'ASISTENTE DE GERENCIA', 'ASISTENTE DE GESTION HUMANA',
        'AUXILIAR', 'AUXILIAR ADMINISTRATIVO', 'AUXILIAR CONTABLE', 'AUXILIAR DE CARTERA', 'AUXILIAR DE COMPRAS', 'AUXILIAR DE GESTION HUMANA',
        'AUXILIAR DE NOMINA', 'AUXILIAR DE SELECCION', 'AUXILIAR SST', 'AUXILIAR DE TESORERIA', 'AUXILIAR DE TI', 'APRENDIZ', 'APRENDIZ SENA',
        'PRACTICANTE', 'EJECUTIVO COMERCIAL', 'EJECUTIVO DE CUENTA', 'RECEPCIONISTA', 'MENSAJERO', 'CONDUCTOR', 'SUPERVISOR', 'PSICOLOGO', 'PRESIDENTE',
    ];

    public static function tipo(?string $c): string
    {
        return self::TIPOS[$c][0] ?? (string) $c;
    }

    public static function esIngreso(?string $c): bool
    {
        return $c === 'REEMPLAZO' || $c === 'CARGO_NUEVO';
    }

    /** Correo «de verdad» (los usuarios creados por TerceroObserver sin correo quedan con cédula@sinemail.com). */
    public static function correoReal(?string $correo): ?string
    {
        $c = mb_strtolower(trim((string) $correo));

        return $c !== '' && ! str_ends_with($c, '@sinemail.com') && filter_var($c, FILTER_VALIDATE_EMAIL) ? $c : null;
    }
}

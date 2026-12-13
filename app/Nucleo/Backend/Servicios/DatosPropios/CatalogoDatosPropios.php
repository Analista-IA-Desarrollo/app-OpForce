<?php

namespace App\Nucleo\Backend\Servicios\DatosPropios;

/**
 * Qué datos viven solo en OpForce (no están en la base de producción de SiamoTools ni los crean las migraciones) y cómo se trasladan.
 *
 * Lo usan opforce:exportar-datos-propios y opforce:importar-datos-propios. Cada tabla dice:
 *  - pk:          llave primaria (null si no tiene).
 *  - claves:      conjuntos de columnas que identifican la fila en otra base, en orden de preferencia.
 *                 Un conjunto solo sirve si todas sus columnas traen valor. Las columnas de relación se comparan
 *                 ya convertidas a los ids del destino.
 *  - refs:        columnas que apuntan a otra tabla. 'usuario' | 'tercero' | 'empleador' | 'activo' | 'permiso' | 'rol'
 *                 viajan como clave natural (username, cédula, NIT, código, nombre); '@TABLA' apunta a otra tabla del
 *                 paquete y se traduce con los ids que esa tabla recibió en el destino.
 *  - modo:        sincronizar (crea y actualiza) | solo_crear (crea lo que falta, nunca toca lo existente)
 *                 | reemplazar (deja la tabla igual al paquete; solo NAVEGACION).
 *  - conservarId: si el id del origen está libre en el destino se usa el mismo (números de caso, proyecto…).
 *  - provee:      [diccionario, columna]: al importar, las filas de esta tabla quedan disponibles para las refs.
 *  - archivos:    columnas con rutas de disco_archivos() que viajan dentro del paquete.
 *  - grupo:       nucleo | tic | indega (--sin-indega omite el grupo indega).
 *  - renombrar:   columnas con el nombre del producto como valor del sistema: al importar, «SiamoTools»/«Zafora» → «OpForce».
 *
 * El orden de la lista es el orden de importación (primero las tablas a las que otras apuntan).
 */
class CatalogoDatosPropios
{
    public const FORMATO = 1;

    /** Diccionarios de referencias a tablas de producción: tabla, id y clave natural. */
    public const DICCIONARIOS = [
        'usuario' => ['users', 'id', 'username'],
        'tercero' => ['TERCEROS', 'TERC_ID', 'TERC_IDENTIFICACION'],
        'empleador' => ['EMPLEADORES', 'EMPL_ID', 'EMPL_NIT'],
        'activo' => ['ACTIVOS_FICHAS', 'ACFI_ID', 'ACFI_CODIGO'],
        'permiso' => ['permissions', 'id', 'name'],
        'rol' => ['roles', 'id', 'name'],
    ];

    /** Roles que se trasladan: los de la Plataforma TI para todos y owner solo para los usuarios indicados. */
    public const PREFIJO_ROLES = 'ti-';

    public static function tablas(): array
    {
        $tic = fn (string $tabla, string $pk, array $claves, array $refs = [], array $extra = []) => array_merge(
            ['tabla' => $tabla, 'pk' => $pk, 'claves' => $claves, 'refs' => $refs, 'modo' => 'sincronizar', 'conservarId' => true, 'grupo' => 'tic'],
            $extra
        );
        $idg = fn (string $tabla, string $pk, array $claves, array $refs = [], array $extra = []) => array_merge(
            ['tabla' => $tabla, 'pk' => $pk, 'claves' => $claves, 'refs' => $refs, 'modo' => 'sincronizar', 'conservarId' => true, 'grupo' => 'indega'],
            $extra
        );

        return [
            // ------------------------------------------------------------------ núcleo (tablas de producción: solo se crea)
            ['tabla' => 'permissions', 'pk' => 'id', 'claves' => [['name', 'guard_name']], 'refs' => [], 'modo' => 'solo_crear',
                'conservarId' => false, 'grupo' => 'nucleo', 'provee' => ['permiso', 'name']],
            ['tabla' => 'users', 'pk' => 'id', 'claves' => [['username'], ['email'], ['cedula']], 'refs' => [], 'modo' => 'solo_crear',
                'conservarId' => false, 'grupo' => 'nucleo', 'provee' => ['usuario', 'username'], 'omitir' => ['remember_token'], 'unicos' => ['email', 'cedula']],
            ['tabla' => 'model_has_roles', 'pk' => null, 'claves' => [['role_id', 'model_id', 'model_type']],
                'refs' => ['role_id' => 'rol', 'model_id' => 'usuario'], 'modo' => 'solo_crear', 'conservarId' => false, 'grupo' => 'nucleo'],
            ['tabla' => 'PARAMETROSGENERALES', 'pk' => 'PAGE_ID', 'claves' => [['PAGE_DESCRIPCION']], 'refs' => [], 'modo' => 'solo_crear',
                'conservarId' => false, 'grupo' => 'nucleo'],
            ['tabla' => 'NAVEGACION', 'pk' => 'NAVE_ID', 'claves' => [], 'refs' => ['PERM_ID' => 'permiso'], 'modo' => 'reemplazar',
                'conservarId' => true, 'grupo' => 'nucleo', 'renombrar' => ['NAVE_NOMBRE', 'NAVE_DESCRIPCION']],
            ['tabla' => 'CORREO_ASISTENTES', 'pk' => 'CRAS_ID', 'claves' => [['USER_ID']], 'refs' => ['USER_ID' => 'usuario'],
                'modo' => 'solo_crear', 'conservarId' => true, 'grupo' => 'nucleo'],
            ['tabla' => 'CMP_CONFIGURACION', 'pk' => 'CONF_ID', 'claves' => [['EMPL_ID'], ['CONF_CREADOPOR', 'CONF_FECHACREADO']],
                'refs' => ['EMPL_ID' => 'empleador'], 'modo' => 'sincronizar', 'conservarId' => true, 'grupo' => 'nucleo'],

            // ------------------------------------------------------------------ Plataforma TI
            $tic('TIC_CONFIGURACION', 'TICF_ID', [['TICF_CLAVE']], [], ['renombrar' => ['TICF_VALOR']]),
            $tic('TIC_CATALOGOS', 'TICT_ID', [['TICT_LISTA', 'TICT_VALOR']], [], ['renombrar' => ['TICT_VALOR']]),
            $tic('TIC_CATEGORIAS', 'TICA_ID', [['TICA_NOMBRE']]),
            $tic('TIC_PROVEEDORES', 'TIPV_ID', [['TIPV_NIT'], ['TIPV_NOMBRE']]),
            $tic('TIC_PERFILES', 'TIPF_ID', [['USER_ID']], ['USER_ID' => 'usuario'], ['renombrar' => ['TIPF_LINEA']]),
            $tic('TIC_DIRECTORIO', 'TIDI_ID', [['TIDI_CORREO'], ['TIDI_NOMBRE', 'TIDI_FECHACREADO']], ['EMPL_ID' => 'empleador', 'TERC_ID' => 'tercero']),
            $tic('TIC_COBERTURA', 'TICB_ID', [['TICB_CODIGOPTI'], ['TICB_SISTEMA', 'TICB_CORREO']], ['USER_ID' => 'usuario']),
            $tic('TIC_PROYECTOS', 'TIPR_ID', [['TIPR_CODIGOPTI'], ['TIPR_NOMBRE', 'TIPR_FECHACREADO']],
                ['TIPR_RESPONSABLE' => 'usuario', 'EMPL_ID' => 'empleador']),
            $tic('TIC_PROYECTOS_TAREAS', 'TIPT_ID', [['TIPT_CODIGOPTI'], ['TIPR_ID', 'TIPT_NOMBRE', 'TIPT_FECHACREADO']],
                ['TIPR_ID' => '@TIC_PROYECTOS', 'TIPT_RESPONSABLE' => 'usuario', 'EMPL_ID' => 'empleador']),
            $tic('TIC_PROYECTOS_NOTAS', 'TIPN_ID', [['TIPN_CODIGOPTI'], ['TIPR_ID', 'TIPN_FECHACREADO', 'TIPN_TEXTO']],
                ['TIPR_ID' => '@TIC_PROYECTOS', 'TIPT_ID' => '@TIC_PROYECTOS_TAREAS', 'USER_ID' => 'usuario']),
            $tic('TIC_REQUERIMIENTOS', 'TIRQ_ID', [['TIRQ_CODIGOPTI'], ['TIPR_ID', 'TIRQ_CODIGO', 'TIRQ_TITULO']],
                ['TIPR_ID' => '@TIC_PROYECTOS', 'TIPT_ID' => '@TIC_PROYECTOS_TAREAS']),
            $tic('TIC_SOLICITUDES', 'TISO_ID', [['TISO_CODIGOPTI'], ['TISO_FECHACREADO', 'TISO_CREADOPOR', 'TISO_TITULO']], [
                'TICA_ID' => '@TIC_CATEGORIAS', 'USER_ID' => 'usuario', 'TISO_ASIGNADO' => 'usuario', 'EMPL_ID' => 'empleador',
                'TIPR_ID' => '@TIC_PROYECTOS', 'TISO_RELACIONADO' => '@TIC_SOLICITUDES', 'ACFI_ID' => 'activo', 'TERC_ID' => 'tercero',
            ], ['renombrar' => ['TISO_LINEA']]),
            $tic('TIC_SOLICITUDES_NOTAS', 'TISN_ID', [['TISN_CODIGOPTI'], ['TISO_ID', 'TISN_FECHACREADO', 'TISN_TEXTO']],
                ['TISO_ID' => '@TIC_SOLICITUDES', 'USER_ID' => 'usuario'], ['archivos' => ['TISN_ARCHIVO']]),
            $tic('TIC_ADJUNTOS', 'TIAJ_ID', [['TISO_ID', 'TIAJ_NOMBRE']], ['TISO_ID' => '@TIC_SOLICITUDES', 'USER_ID' => 'usuario'],
                ['archivos' => ['TIAJ_ARCHIVO']]),
            $tic('TIC_DOCUMENTOS', 'TIDO_ID', [['TIDO_CODIGOPTI'], ['TIDO_NOMBRE', 'TIDO_FECHACREADO']],
                ['EMPL_ID' => 'empleador', 'TIDO_RESPONSABLE' => 'usuario'], ['archivos' => ['TIDO_ARCHIVO']]),
            $tic('TIC_KPI_HISTORIAL', 'TIKH_ID', [['TIKH_CODIGOPTI'], ['TIKH_INDICADOR', 'TIKH_ALCANCE', 'TIKH_PERIODO']], ['EMPL_ID' => 'empleador']),
            $tic('TIC_KPI_NOTAS', 'TIKN_ID', [['TIKN_CODIGOPTI'], ['TIKN_INDICADOR', 'TIKN_PERIODO', 'TIKN_FECHACREADO']],
                ['EMPL_ID' => 'empleador', 'USER_ID' => 'usuario']),
            $tic('TIC_NOTIFICACIONES', 'TINF_ID', [['TINF_FECHA', 'TINF_TIPO', 'TINF_PARA?', 'TINF_ASUNTO?']]),
            $tic('TIC_AVISOS', 'TIAV_ID', [['TIAV_TIPO', 'TIAV_CLAVE']]),
            $tic('TIC_ARTICULOS', 'TIAR_ID', [['TIAR_TITULO']], ['USER_ID' => 'usuario'], ['archivos' => ['TIAR_ARCHIVO']]),
            $tic('TIC_ENCUESTAS', 'TIEN_ID', [['TIEN_CODIGOPTI'], ['TIEN_NOMBRE', 'TIEN_PERIODO']]),
            $tic('TIC_ENCUESTAS_RESPUESTAS', 'TIER_ID', [['TIER_TOKEN'], ['TIER_CODIGOPTI'], ['TIEN_ID', 'TIER_CORREO']],
                ['TIEN_ID' => '@TIC_ENCUESTAS', 'EMPL_ID' => 'empleador']),
            $tic('TIC_FACTURAS', 'TIFA_ID', [['TIFA_CLAVEIMPORTACION'], ['TIFA_NIT', 'TIFA_NUMERO', 'TIFA_FECHACREADO']],
                ['EMPL_ID' => 'empleador'], ['archivos' => ['TIFA_ARCHIVO']]),
            $tic('TIC_PRESUPUESTO_GASTOS', 'TPGA_ID', [['TPGA_ANIO', 'TPGA_EMPRESA', 'TPGA_CATEGORIA', 'TPGA_CONCEPTO']], ['EMPL_ID' => 'empleador']),
            $tic('TIC_PRESUPUESTO_NOMINA', 'TPNO_ID', [['TPNO_ANIO', 'TPNO_EMPRESA', 'TPNO_NOMBRE', 'TPNO_CARGO']],
                ['EMPL_ID' => 'empleador', 'USER_ID' => 'usuario']),
            $tic('INFRA_ESPECIFICACIONES', 'INES_ID', [['ACFI_ID'], ['INES_CODIGOPTI']], ['ACFI_ID' => 'activo']),
            $tic('INFRA_HISTORIAL', 'INHI_ID', [['INHI_CODIGOPTI'], ['ACFI_ID', 'INHI_FECHA', 'INHI_TIPO']], ['ACFI_ID' => 'activo', 'USER_ID' => 'usuario']),
            $tic('INFRA_MANTENIMIENTOS', 'INMA_ID', [['INMA_CODIGOPTI'], ['ACFI_ID', 'INMA_PROGRAMADA', 'INMA_FECHACREADO']],
                ['ACFI_ID' => 'activo', 'EMPL_ID' => 'empleador', 'INMA_RESPONSABLE' => 'usuario']),
            $tic('INFRA_MANT_ARCHIVOS', 'INMR_ID', [['INMA_ID', 'INMR_ARCHIVONOMBRE', 'INMR_FECHACREADO']], ['INMA_ID' => '@INFRA_MANTENIMIENTOS'],
                ['archivos' => ['INMR_ARCHIVO']]),
            $tic('INFRA_ACTAS', 'INAC_ID', [['INAC_TIPO', 'INAC_FECHA', 'INAC_FECHACREADO']],
                ['EMPL_ID' => 'empleador', 'TERC_ID' => 'tercero', 'INAC_RESPONSABLE' => 'usuario']),
            $tic('INFRA_ACTAS_ITEMS', 'INAI_ID', [['INAC_ID', 'ACFI_ID']], ['INAC_ID' => '@INFRA_ACTAS', 'ACFI_ID' => 'activo']),

            // ------------------------------------------------------------------ Indega
            $idg('IDG_BODEGAS', 'BODE_ID', [['BODE_FIREBASEID'], ['BODE_NOMBRE']]),
            $idg('IDG_FAMILIAS', 'FAMI_ID', [['FAMI_FIREBASEID'], ['BODE_ID', 'FAMI_CODIGO']], ['BODE_ID' => '@IDG_BODEGAS']),
            $idg('IDG_CARGAS', 'CASA_ID', [['CASA_FIREBASEID'], ['BODE_ID', 'CASA_FECHACREADO']], ['BODE_ID' => '@IDG_BODEGAS']),
            $idg('IDG_JORNADAS', 'JORN_ID', [['JORN_FIREBASEID'], ['BODE_ID', 'JORN_INICIO']], ['BODE_ID' => '@IDG_BODEGAS']),
            $idg('IDG_MAESTRO_PRODUCTOS', 'MAPM_ID', [['BODE_ID', 'MAPM_SKU']], ['BODE_ID' => '@IDG_BODEGAS']),
            $idg('IDG_PRIORIDADES', 'PRIO_ID', [['BODE_ID', 'PRIO_CLAVE']], ['BODE_ID' => '@IDG_BODEGAS', 'USER_ID' => 'usuario']),
            $idg('IDG_PERSONAL', 'PERS_ID', [['PERS_FIREBASEID'], ['BODE_ID', 'TERC_ID']],
                ['BODE_ID' => '@IDG_BODEGAS', 'TERC_ID' => 'tercero', 'USER_ID' => 'usuario', 'FAMI_ID' => '@IDG_FAMILIAS']),
            $idg('IDG_BODEGAS_USUARIOS', 'BOUS_ID', [['BODE_ID', 'USER_ID']], ['BODE_ID' => '@IDG_BODEGAS', 'USER_ID' => 'usuario']),
            $idg('IDG_MARBETES', 'MARB_ID', [['MARB_FIREBASEID'], ['BODE_ID', 'MARB_CODIGO', 'MARB_FECHACREADO']], [
                'BODE_ID' => '@IDG_BODEGAS', 'FAMI_ID' => '@IDG_FAMILIAS', 'CASA_ID' => '@IDG_CARGAS', 'PERS_ID' => '@IDG_PERSONAL',
                'MARB_RECOGIDOPOR' => '@IDG_PERSONAL', 'MARB_REVISADOPOR' => '@IDG_PERSONAL',
            ]),
            $idg('IDG_MARBETES_PRODUCTOS', 'MAPR_ID', [['MARB_ID', 'MAPR_ORDEN', 'MAPR_CODIGO']], ['MARB_ID' => '@IDG_MARBETES']),
            $idg('IDG_SESIONES', 'SESI_ID', [['SESI_FIREBASEID'], ['PERS_ID', 'SESI_INICIO']], [
                'BODE_ID' => '@IDG_BODEGAS', 'PERS_ID' => '@IDG_PERSONAL', 'FAMI_ID' => '@IDG_FAMILIAS', 'MARB_ID' => '@IDG_MARBETES',
            ]),
            $idg('IDG_BITACORA', 'BITA_ID', [['BITA_FIREBASEID'], ['BODE_ID', 'BITA_FECHA', 'BITA_TIPO', 'BITA_MENSAJE']],
                ['BODE_ID' => '@IDG_BODEGAS', 'PERS_ID' => '@IDG_PERSONAL']),
        ];
    }

    /** Definición de una tabla por nombre. */
    public static function tabla(string $nombre): ?array
    {
        foreach (static::tablas() as $t) {
            if ($t['tabla'] === $nombre) {
                return $t;
            }
        }

        return null;
    }
}

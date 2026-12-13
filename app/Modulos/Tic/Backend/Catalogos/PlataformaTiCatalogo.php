<?php

namespace App\Modulos\Tic\Backend\Catalogos;

/**
 * Listas fijas de la Plataforma TI (copiadas de codigo.gs: APP, SCHEMA, CAT_DEFAULTS, CFG_DEFAULTS).
 * Son la fuente de verdad del motor de cálculo y del importador; config/plataforma_ti.php las reutiliza.
 */
final class PlataformaTiCatalogo
{
    /** APP.empresas (gs:10). Las compañías «de la plataforma» (filtros, KPI por compañía). */
    public const EMPRESAS = ['Proservis Temporales', 'Siamo Servicios', 'Affine'];

    /**
     * Equivalencias compañía (texto) → EMPLEADORES.EMPL_ID (decisión D5: en EMPLEADORES solo existen
     * Siamo = 1 y Anfibia = 3). null = no existe como empleador: se guarda solo el texto.
     * config/plataforma_ti.php → empresas puede cambiarlas sin tocar código.
     */
    public const EQUIVALENCIAS = [
        'Proservis Temporales' => null,
        'Siamo Servicios' => 1,
        'Affine' => null,
        'Misuper' => null,
        'Mendiola' => null,
        'Anfibia Transportes' => 3,
        'La Camelia' => null,
        'Samalo' => null,
    ];

    /**
     * Gestión de usuarios: las solicitudes de Gestión Humana (ingreso por reemplazo o cargo nuevo, retiro) son casos de
     * esta línea, con los datos del formulario en TISO_DATOS. No cuentan en los KPI ni en los tableros (DatosPlataformaServicio).
     */
    public const LINEA_USUARIOS = 'Gestión de usuarios';

    public const TIPO_INGRESO = 'Ingreso de usuario';

    public const TIPO_RETIRO = 'Retiro de usuario';

    /** Compañías que admite la línea de gestión de usuarios (las del formulario de Gestión Humana, con el nombre de la plataforma). */
    public const EMPRESAS_USUARIOS = ['Proservis Temporales', 'Siamo Servicios', 'Affine', 'Samalo', 'Anfibia Transportes', 'Mendiola'];

    /** Sistemas que se piden y se entregan a quien ingresa. */
    public const SISTEMAS_USUARIO = ['HELPDESK', 'TR3', 'SORTTIME', 'SAP', 'SOLVIX'];

    /** Equipo para quien ingresa: código => texto. */
    public const EQUIPO_USUARIO = [
        'ASIGNAR' => 'Asignar un equipo disponible',
        'REUTILIZAR' => 'Usa el equipo de la persona que reemplaza',
        'ALQUILAR' => 'Alquilar un equipo',
        'NO_REQUIERE' => 'No requiere equipo',
    ];

    public const LINEAS_SOPORTE = ['Soporte aplicativo FFINE', 'Soporte aplicativo OpForce', 'Soporte a usuario final e infraestructura'];

    public const LINEAS_PROYECTO = ['Desarrollo', 'Automatización'];

    public const PRIORIDADES = ['Crítica', 'Alta', 'Media', 'Baja'];

    public const ESTADOS_CASO = ['Nuevo', 'Asignado', 'En proceso', 'En espera', 'Resuelto', 'Cerrado'];

    public const ESTADOS_PROYECTO = ['Planeado', 'En curso', 'En pausa', 'Completado', 'Cancelado'];

    public const ESTADOS_TAREA = ['Por hacer', 'En curso', 'En revisión', 'Hecha', 'Bloqueada'];

    /** Estado del caso: Plataforma TI → TISO_ESTADO (§1.2). */
    public const ESTADO_CASO_A_ZAFORA = [
        'Nuevo' => 'nueva', 'Asignado' => 'asignada', 'En proceso' => 'en_curso',
        'En espera' => 'en_espera', 'Resuelto' => 'resuelta', 'Cerrado' => 'cerrada',
    ];

    /** Prioridad: Plataforma TI → TISO_PRIORIDAD / TIPR_PRIORIDAD / TIPT_PRIORIDAD. */
    public const PRIORIDAD_A_ZAFORA = ['Crítica' => 'critica', 'Alta' => 'alta', 'Media' => 'media', 'Baja' => 'baja'];

    /** Peso de la prioridad en la carga del técnico (PESO_PRIO_ gs:4997). */
    public const PESO_PRIORIDAD = ['Crítica' => 4, 'Alta' => 3, 'Media' => 2, 'Baja' => 1];

    /** Fase del kanban de Tic derivada del estado del proyecto (D7). */
    public const FASE_POR_ESTADO_PROYECTO = [
        'Planeado' => 'idea', 'En curso' => 'desarrollo', 'En pausa' => 'pausado', 'Completado' => 'cerrado', 'Cancelado' => 'pausado',
    ];

    /** Rol de la hoja Usuarios → rol spatie (§2.2). */
    public const ROL_A_SPATIE = ['Admin' => 'ti-admin', 'Equipo' => 'ti-equipo', 'Gerencia' => 'ti-gerencia', 'Solicitante' => 'ti-solicitante'];

    /** CAT_DEFAULTS (gs:398-403) + las listas fijas que pasan a catálogo (§1.8). */
    public const CATALOGOS = [
        'Cliente' => ['Fareva', 'Laboratorios Edo', 'Affine', 'Siamo', 'Proservis', 'JN Publicidad', 'Laboratorios Richmond', 'TC Buen', 'Baral', 'Punto Azul', 'Diveco', 'Indega'],
        'Negocio' => ['Payroll', 'Gestión Humana'],
        'Tipo' => ['Soporte', 'Mejora', 'Desarrollo', 'Solicitud', 'Caída de servicio', 'Parada programada'],
        'Fase' => ['Análisis', 'Diseño', 'Desarrollo', 'Pruebas', 'Implementación', 'Documentación'],
        'LineaSoporte' => self::LINEAS_SOPORTE,
        'LineaProyecto' => self::LINEAS_PROYECTO,
    ];

    /** Tipos y estados del inventario (INV gs:2911-2939). */
    public const INV_TIPOS = ['Portátil', 'Equipo de mesa', 'Servidor', 'Servidor virtual', 'Alquilado', 'Router'];

    public const INV_ESTADOS = ['Activo', 'Inactivo', 'En reparación', 'De baja', 'Donación'];

    /** Tipo del inventario → INES_TIPO (§1.12). */
    public const INV_TIPO_A_ZAFORA = [
        'Portátil' => 'portatil', 'Equipo de mesa' => 'computador', 'Servidor' => 'servidor',
        'Servidor virtual' => 'servidor_virtual', 'Alquilado' => 'alquilado', 'Router' => 'red',
    ];

    /** Estado del inventario → [ACFI_ESTADO, INES_ESTADOTECNICO] (§1.12; el original queda en INES_ESTADOPTI). */
    public const INV_ESTADO_A_ZAFORA = [
        'Activo' => ['ACTIVO', 'operativo'], 'Inactivo' => ['ACTIVO', 'operativo'], 'En reparación' => ['ACTIVO', 'reparacion'],
        'De baja' => ['BAJA', 'baja'], 'Donación' => ['BAJA', 'baja'],
    ];

    /** FOR-TI-004: alias de encabezados (INV_COLS gs:3145-3152) y normalizaciones (INV_EMP, INV_TIPO, INV_EST). */
    public const INV_EMP = ['PROSERVIS TEMPORALES' => 'Proservis Temporales', 'SIAMO' => 'Siamo Servicios', 'AFFINE' => 'Affine', 'MISUPER' => 'Misuper', 'MENDIOLA' => 'Mendiola', 'ANFIBIA TRANSPORTES' => 'Anfibia Transportes', 'LA CAMELIA' => 'La Camelia'];

    public const INV_TIPO = ['PORTATIL' => 'Portátil', 'EQUIPO DE MESA' => 'Equipo de mesa', 'SERVIDOR VIRTUAL' => 'Servidor virtual', 'ALQUILADO' => 'Alquilado', 'SERVIDOR' => 'Servidor', 'ROUTER- TENDA' => 'Router', 'ROUTER' => 'Router'];

    public const INV_EST = ['ACTIVO' => 'Activo', 'INACTIVO' => 'Inactivo', 'DE BAJA' => 'De baja', 'DONACION' => 'Donación', 'DONACIÓN' => 'Donación', 'EN REPARACIÓN' => 'En reparación', 'EN REPARACION' => 'En reparación'];

    public const INV_COLS = [
        'responsable de ingreso' => ['IngresoPor'], 'fecha ingreso' => ['FechaIngreso'], 'empresa' => ['Empresa'], 'ciudad' => ['Ciudad'], 'dimension 5 0proceso' => ['Proceso'], 'cargo' => ['Cargo'],
        'correo' => ['Correo'], 'correo electronico' => ['Correo'], 'correo del usuario' => ['Correo'], 'e mail' => ['Correo'],
        'usuario actual' => ['Usuario'], 'usuario anterior' => ['UsuarioAnterior'], 'tipo de equipo' => ['Tipo'], 'etiqueta de equipo' => ['Etiqueta'], 'estado' => ['Estado'],
        'sistema operativo' => ['SO'], 'marca' => ['Marca'], 'serial' => ['Serial', 'CargadorSerial'], 'modelo' => ['Modelo', 'CargadorModelo'], 'nombre del equipo' => ['NombreEquipo'],
        'procesador' => ['Procesador'], 'ram' => ['RamGB'], 'disco duro' => ['DiscoGB'], 'antivirus' => ['Antivirus'], 'office' => ['Office'], 'cuenta registrada' => ['Cuenta'], 'anydesk' => ['AnyDesk'],
        'observaciones' => ['Observaciones'], 'numero' => ['Celular'], 'celular asignado' => ['Celular'], 'forma de compra' => ['FormaCompra'], 'valor compra de factura' => ['ValorCompra'], 'provedor a quien se compra' => ['Proveedor'],
        'proveedor a quien se compra' => ['Proveedor'], 'numero de factura' => ['Factura'], 'fecha de factura' => ['FechaFactura'], 'id plataforma' => ['ID'], 'ultimo mantenimiento' => ['UltMantenimiento'],
        'modelo cargador' => ['CargadorModelo'], 'serial cargador' => ['CargadorSerial'],
    ];

    /** SCHEMA (gs:23-50): encabezados de cada pestaña del Sheet principal. */
    public const SCHEMA = [
        'Casos' => ['ID', 'Creado', 'Origen', 'Empresa', 'Linea', 'Solicitante', 'EmailSolicitante', 'Asunto', 'Descripcion',
            'Prioridad', 'Estado', 'Responsable', 'Asignado', 'PrimeraRespuesta', 'Resuelto', 'Reincidente', 'CasoRelacionado',
            'LimiteRespuesta', 'LimiteResolucion', 'AlertaResp', 'AlertaSLA', 'Actualizado',
            'Cliente', 'Negocio', 'Tipo', 'Inicio', 'Horas', 'CostoHora', 'Costo',
            'Cerrado', 'Adjuntos', 'AlertaPrevResp', 'AlertaPrevSLA', 'Calificacion', 'Reaperturas', 'CaidaDesde', 'CaidaHasta', 'EquipoID'],
        'Proyectos' => ['ID', 'Nombre', 'Empresa', 'Linea', 'Responsable', 'Estado', 'Prioridad', 'Inicio', 'Compromiso', 'Cierre',
            'AvanceManual', 'Descripcion', 'Creado', 'CompromisoOrig', 'Reprogramaciones', 'BeneficioMensual', 'MinutosTarea', 'VecesMes', 'Obligatorio', 'CostoDirecto', 'CostoMensual', 'HorizonteMeses'],
        'Tareas' => ['ID', 'ProyectoID', 'Empresa', 'Linea', 'Titulo', 'Responsable', 'Estado', 'Prioridad', 'Sprint', 'Compromiso',
            'Cierre', 'Descripcion', 'Creada', 'HorasEst', 'Fase', 'Inicio'],
        'Comentarios' => ['ID', 'Tipo', 'Ref', 'Fecha', 'Autor', 'Texto', 'Publico'],
        'Usuarios' => ['Email', 'Nombre', 'Rol', 'Linea', 'Activo', 'CostoHora'],
        'Catalogos' => ['Lista', 'Valor'],
        'Config' => ['Clave', 'Valor'],
        'Notificaciones' => ['Fecha', 'Tipo', 'Para', 'Asunto', 'Resultado'],
        'Inventario' => ['ID', 'Empresa', 'Ciudad', 'Proceso', 'Cargo', 'Usuario', 'UsuarioAnterior', 'Tipo', 'Etiqueta', 'Estado', 'SO', 'Marca', 'Serial', 'Modelo',
            'NombreEquipo', 'Procesador', 'RamGB', 'DiscoGB', 'TipoDisco', 'Antivirus', 'Office', 'Cuenta', 'AnyDesk', 'Observaciones', 'CargadorModelo',
            'CargadorSerial', 'Celular', 'FormaCompra', 'ValorCompra', 'Proveedor', 'Factura', 'FechaFactura', 'IngresoPor', 'FechaIngreso', 'UltMantenimiento', 'Actualizado', 'Correo'],
        'InvHistorial' => ['ID', 'Equipo', 'Fecha', 'Autor', 'Tipo', 'Detalle'],
        'Mantenimientos' => ['ID', 'EquipoID', 'Empresa', 'Programada', 'Hecha', 'Responsable', 'Notas', 'Creado', 'Acta', 'Hora', 'ActaEstado', 'ActaEnviada', 'ActaFirmada', 'ActaDatos', 'Minutos', 'CostoHora', 'Costo', 'Fotos', 'ActaHoja'],
        'Cobertura' => ['ID', 'Sistema', 'Email'],
        'IndHistorial' => ['ID', 'Indicador', 'Empresa', 'Periodo', 'Resultado', 'Numerador', 'Denominador'],
        'Proveedores' => ['NIT', 'Nombre', 'Categoria', 'Actualizado'],
        'EncRondas' => ['ID', 'Periodo', 'Ym', 'Nombre', 'Tipo', 'Estado', 'Creada', 'Cierra', 'Sistemas', 'Creador', 'Auto', 'Recordada', 'Envio', 'Repetir'],
        'EncRespuestas' => ['ID', 'Ronda', 'Correo', 'Nombre', 'Empresa', 'Enviada', 'Respondio', 'Calificaciones', 'Comentarios'],
        'Requerimientos' => ['ID', 'ProyectoID', 'Codigo', 'Tipo', 'Titulo', 'Descripcion', 'Criterio', 'Prioridad', 'Categoria', 'TareaID', 'Creado'],
        'Documentos' => ['ID', 'Codigo', 'Nombre', 'Tipo', 'Empresa', 'Proceso', 'Version', 'Estado', 'Responsable', 'Fecha', 'Revision', 'Enlace', 'Descripcion', 'Etiquetas', 'Entidad', 'Alcance', 'Creado', 'Actualizado', 'DriveID', 'Ruta', 'Origen', 'Modificado', 'Encabezado', 'Leido'],
    ];

    /** Columnas con fecha y hora (DATE_TIME gs:55-58) y solo fecha (DATE_ONLY gs:59). */
    public const FECHA_HORA = [
        'Casos' => ['Creado', 'Asignado', 'PrimeraRespuesta', 'Resuelto', 'LimiteRespuesta', 'LimiteResolucion', 'AlertaResp', 'AlertaSLA', 'Actualizado', 'Inicio', 'Cerrado', 'AlertaPrevResp', 'AlertaPrevSLA', 'CaidaDesde', 'CaidaHasta'],
        'Proyectos' => ['Creado'], 'Tareas' => ['Creada'], 'Comentarios' => ['Fecha'], 'Notificaciones' => ['Fecha'], 'Inventario' => ['Actualizado'], 'InvHistorial' => ['Fecha'],
        'Mantenimientos' => ['Creado', 'ActaEnviada'], 'EncRondas' => ['Creada', 'Recordada'], 'Proveedores' => ['Actualizado'], 'EncRespuestas' => ['Enviada', 'Respondio'],
        'Documentos' => ['Creado', 'Actualizado', 'Modificado', 'Leido'], 'Requerimientos' => ['Creado'],
    ];

    public const SOLO_FECHA = [
        'EncRondas' => ['Cierra', 'Envio'], 'Documentos' => ['Fecha', 'Revision'], 'Mantenimientos' => ['Programada', 'Hecha'],
        'Proyectos' => ['Inicio', 'Compromiso', 'Cierre', 'CompromisoOrig'], 'Tareas' => ['Compromiso', 'Cierre', 'Inicio'], 'Inventario' => ['FechaFactura', 'FechaIngreso', 'UltMantenimiento'],
    ];

    /** Claves de configuración que no se importan (acceso propio, archivos de Google, plantillas de Drive). */
    public const CONFIG_NO_IMPORTAR = ['acceso_clave', 'acceso_clave_exigir', 'presupuesto_sheet_id', 'inv_sheet_id', 'mant_acta_plantilla', 'mant_acta_carpeta', 'correos_sheet_id', 'docs_drive_proservis', 'docs_drive_siamo', 'docs_drive_affine', 'encuesta_auto'];

    public static function empresaValida(?string $e): bool
    {
        return in_array((string) $e, self::EMPRESAS, true);
    }
}

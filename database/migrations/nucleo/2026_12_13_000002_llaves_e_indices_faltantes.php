<?php

use App\Nucleo\Backend\Comandos\DiagnosticoBaseDatos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Normalización de diciembre de 2026 (revisión previa a la entrega), mismo método que
 * 2026_10_28_200001_indices_y_llaves_de_relacion:
 *  1. Índices en las llaves foráneas y columnas de relación que no tenían (106). CONCURRENTLY: no bloquea las tablas.
 *  2. Llaves foráneas en columnas de relación que no la tenían (29). Se crean NOT VALID (protegen los
 *     registros nuevos) y se validan solo si no hay huérfanos; si los hay, quedan sin validar y se avisa.
 * No cambia datos ni tipos. Todos los modelos de estas tablas usan borrado lógico.
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const INDICES = [
        ['ACTIVOS_FICHAS', 'ACFI_PADRE_ID'],
        ['ACTIVOS_FICHAS', 'MTTI_ID'],
        ['ACTIVOS_TRASLADOS', 'USER_ID'],
        ['CC_CARGUES', 'CLIENTE_ID'],
        ['CC_CHECKLIST_LOTES', 'CHEK_ID'],
        ['CC_CHECKLIST_LOTES', 'LOTE_ID'],
        ['CC_CHECKLIST_TEMPERATURAS', 'CHEK_ID'],
        ['CC_CHECKLIST_TEMPERATURAS', 'LOTE_ID'],
        ['CC_MUESTRAS_TEMPERATURAS', 'PTDE_ID'],
        ['CC_NOVEDADES', 'VEHI_ID'],
        ['CC_NOVEDADES_AUXILIARES', 'TERC_ID'],
        ['CC_PAUSAS_CARGUES', 'VEHI_ID'],
        ['CC_PERFILES_TEMPERATURAS', 'PLNT_ID'],
        ['CC_PERFILES_TEMPERATURAS_DETALLES', 'LOTE_ID'],
        ['CC_PERFILES_TEMPERATURAS_DETALLES', 'PETE_ID'],
        ['CC_PERFILES_TEMPERATURAS_DETALLES', 'PROD_ID'],
        ['CLIENTES', 'CIUD_CEDULAREPRESENTANTE'],
        ['CLIENTES', 'CIUD_DOMICILIO'],
        ['CLIENTES_PORTALES', 'CLIE_ID'],
        ['EMPLEADORES', 'CIUD_CEDULA'],
        ['EMPLEADORES', 'CIUD_DOMICILIO'],
        ['FIN_REPORTES', 'FIFU_ID'],
        ['FLU_JORNADAS', 'RUTA_ID'],
        ['FLU_JORNADAS', 'USER_ID'],
        ['FLU_MOVIMIENTOS', 'PRDA_ID'],
        ['FLU_NOVEDADES', 'PRDA_ID'],
        ['FLU_NOVEDADES', 'VIAJ_ID'],
        ['FLU_RASTRO', 'VIAJ_ID'],
        ['FLU_SINCRONIZACION', 'USER_ID'],
        ['FLU_VIAJES', 'RUTA_ID'],
        ['FLU_ZONAS', 'ZONA_FUSIONADACON'],
        ['FLU_ZONAS', 'ZONA_SIMILARID'],
        ['IDG_AUDITORIAS', 'PERS_ID'],
        ['IDG_BITACORA', 'PERS_ID'],
        ['IDG_CARGAS', 'BODE_ID'],
        ['IDG_CONTEOS', 'COCI_PERSCONTO'],
        ['IDG_CONTEOS', 'KARD_ID'],
        ['IDG_CONTEOS', 'PERS_ID'],
        ['IDG_DEVOLUCIONES', 'CITA_ID'],
        ['IDG_DEVOLUCIONES', 'MANI_ID'],
        ['IDG_DEVOLUCIONES', 'MARB_ID'],
        ['IDG_DEVOLUCIONES', 'PERS_ID'],
        ['IDG_ENVASES', 'CITA_ID'],
        ['IDG_ENVASES', 'MANI_ID'],
        ['IDG_EQUIPOS', 'ACFI_ID'],
        ['IDG_EQUIPOS_USOS', 'PERS_ID'],
        ['IDG_JORNADAS', 'BODE_ID'],
        ['IDG_MANIFIESTOS', 'CITA_ID'],
        ['IDG_MANIFIESTOS_PALLETS', 'MARB_ID'],
        ['IDG_MARBETES', 'CASA_ID'],
        ['IDG_PERSONAL', 'FAMI_ID'],
        ['IDG_PERSONAL', 'TERC_ID'],
        ['IDG_PERSONAL', 'USER_ID'],
        ['IDG_PORTERIA', 'CITA_ID'],
        ['IDG_REABASTO_PUNTOS', 'BODE_ID'],
        ['IDG_REABASTO_TAREAS', 'KARD_ID'],
        ['IDG_REABASTO_TAREAS', 'PERS_ID'],
        ['IDG_REABASTO_TAREAS', 'REPU_ID'],
        ['IDG_REABASTO_TAREAS', 'RETA_PERSHECHA'],
        ['IDG_SESIONES', 'BODE_ID'],
        ['IDG_SESIONES', 'FAMI_ID'],
        ['IDG_SESIONES', 'MARB_ID'],
        ['IDG_STOCK', 'KARD_ID'],
        ['IDG_TAREAS_PISO', 'COCI_ID'],
        ['IDG_TAREAS_PISO', 'KARD_ID'],
        ['IDG_TAREAS_PISO', 'PERS_ID'],
        ['IDG_TAREAS_PISO', 'TAPI_PERSHECHA'],
        ['IDG_TARIFAS', 'CLIE_ID'],
        ['IDG_UBICACIONES', 'FAMI_ID'],
        ['INFRA_MANTENIMIENTOS', 'EMPL_ID'],
        ['MANTENIMIENTOS_INSUMOS', 'CPRO_ID'],
        ['MANTENIMIENTOS_INSUMOS', 'PROD_ID'],
        ['MTTO_ALIAS', 'ACFI_ID'],
        ['MTTO_PLANES', 'MTPL_ORIGENID'],
        ['MTTO_PROGRAMACION', 'MTPL_ID'],
        ['MTTO_PROGRAMACION', 'ORTR_ID'],
        ['MTTO_TIPOS', 'ACGR_ID'],
        ['ORDENES_COMPRAS', 'USER_ID'],
        ['ORDENES_TRABAJOS', 'MTPL_ID'],
        ['ORDENES_TRABAJOS', 'TERC_ID'],
        ['PROVEEDORES', 'CIUD_DOMICILIO'],
        ['TERCEROS', 'JEFE_ID'],
        ['TIC_DIRECTORIO', 'EMPL_ID'],
        ['TIC_DOCUMENTOS', 'EMPL_ID'],
        ['TIC_ENCUESTAS_RESPUESTAS', 'EMPL_ID'],
        ['TIC_ENCUESTAS_RESPUESTAS', 'TIEN_ID'],
        ['TIC_FACTURAS', 'EMPL_ID'],
        ['TIC_KPI_HISTORIAL', 'EMPL_ID'],
        ['TIC_KPI_NOTAS', 'EMPL_ID'],
        ['TIC_PRESUPUESTO_GASTOS', 'EMPL_ID'],
        ['TIC_PRESUPUESTO_NOMINA', 'EMPL_ID'],
        ['TIC_PROYECTOS_NOTAS', 'TIPR_ID'],
        ['TIC_PROYECTOS_NOTAS', 'TIPT_ID'],
        ['TIC_PROYECTOS_TAREAS', 'EMPL_ID'],
        ['TIC_REQUERIMIENTOS', 'TIPR_ID'],
        ['TIC_REQUERIMIENTOS', 'TIPT_ID'],
        ['TIC_SOLICITUDES', 'TISO_RELACIONADO'],
        ['TRAMITESFASES', 'FAPR_ID'],
        ['TRAMITESFASES', 'ROLE_ID'],
        ['TRAMITES_ROLES', 'ROLE_ID'],
        ['USUARIOS_EMPLEADORES', 'USER_ID'],
        ['USUARIOS_GERENCIAS', 'USER_ID'],
        ['menus', 'PERM_ID'],
        ['report_role', 'role_id'],
        ['role_has_permissions', 'role_id'],
        ['roles', 'PLNT_ID'],
    ];

    /** [tabla, columna, tabla referenciada, la columna admite vacío (ON DELETE SET NULL) o no (RESTRICT)] */
    private const LLAVES = [
        ['APUNTAMIENTOS', 'PFLO_ID', 'PREFACTURAS_LOTES', true],
        ['BODEGAS', 'EMPL_ID', 'EMPLEADORES', false],
        ['CLIENTES_TOKENS', 'PRFA_ID', 'PREFACTURAS', true],
        ['CMP_SAP_ENVIOS', 'EMPL_ID', 'EMPLEADORES', true],
        ['FLU_MOVIMIENTOS', 'VIAJ_ID', 'FLU_VIAJES', false],
        ['FLU_RASTRO', 'VIAJ_ID', 'FLU_VIAJES', true],
        ['IDG_AUDITORIAS', 'PERS_ID', 'IDG_PERSONAL', true],
        ['IDG_BITACORA', 'PERS_ID', 'IDG_PERSONAL', true],
        ['IDG_DEVOLUCIONES', 'PERS_ID', 'IDG_PERSONAL', true],
        ['IDG_EQUIPOS', 'ACFI_ID', 'ACTIVOS_FICHAS', true],
        ['IDG_SESIONES', 'FAMI_ID', 'IDG_FAMILIAS', true],
        ['INFRA_MANTENIMIENTOS', 'EMPL_ID', 'EMPLEADORES', true],
        ['INVENTARIOS', 'PROV_ID', 'PROVEEDORES', false],
        ['INVENTARIOS', 'TADO_ID', 'TALLASDOTACIONES', false],
        ['PREFACTURAS_LINEAS', 'CLIE_ID', 'CLIENTES', false],
        ['PRODUCTOS', 'PRCA_ID', 'PRODUCTOS_CATEGORIAS', false],
        ['SALIDAS', 'TADO_ID', 'TALLASDOTACIONES', false],
        ['SALIDAS', 'TERC_ID', 'TERCEROS', false],
        ['TIC_DIRECTORIO', 'EMPL_ID', 'EMPLEADORES', true],
        ['TIC_DIRECTORIO', 'TERC_ID', 'TERCEROS', true],
        ['TIC_DOCUMENTOS', 'EMPL_ID', 'EMPLEADORES', true],
        ['TIC_ENCUESTAS_RESPUESTAS', 'EMPL_ID', 'EMPLEADORES', true],
        ['TIC_FACTURAS', 'EMPL_ID', 'EMPLEADORES', true],
        ['TIC_KPI_HISTORIAL', 'EMPL_ID', 'EMPLEADORES', true],
        ['TIC_KPI_NOTAS', 'EMPL_ID', 'EMPLEADORES', true],
        ['TIC_PRESUPUESTO_GASTOS', 'EMPL_ID', 'EMPLEADORES', true],
        ['TIC_PRESUPUESTO_NOMINA', 'EMPL_ID', 'EMPLEADORES', true],
        ['TIC_PROYECTOS_TAREAS', 'EMPL_ID', 'EMPLEADORES', true],
        ['TIC_SOLICITUDES', 'TERC_ID', 'TERCEROS', true],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        $esquema = DB::selectOne('select current_schema() as s')->s;
        foreach (self::INDICES as [$tabla, $columna]) {
            if (Schema::hasColumn($tabla, $columna)) {
                DB::statement(sprintf('CREATE INDEX CONCURRENTLY IF NOT EXISTS "%s" ON "%s"."%s" ("%s")', DiagnosticoBaseDatos::nombre($tabla, $columna, 'idx'), $esquema, $tabla, $columna));
            }
        }
        foreach (self::LLAVES as [$tabla, $columna, $ref, $nulo]) {
            $nombre = DiagnosticoBaseDatos::nombre($tabla, $columna, 'fk');
            $existe = DB::selectOne('select 1 as x from pg_constraint where conname = ? and connamespace = ?::regnamespace', [$nombre, $esquema]);
            if ($existe || ! Schema::hasColumn($tabla, $columna) || ! Schema::hasTable($ref)) {
                continue;
            }
            DB::statement(sprintf('ALTER TABLE "%1$s"."%2$s" ADD CONSTRAINT "%3$s" FOREIGN KEY ("%4$s") REFERENCES "%1$s"."%5$s" ("%4$s") ON DELETE %6$s NOT VALID',
                $esquema, $tabla, $nombre, $columna, $ref, $nulo ? 'SET NULL' : 'RESTRICT'));
            $huerfanos = (int) DB::selectOne(sprintf('select count(*) as n from "%1$s"."%2$s" h where h."%3$s" is not null and not exists (select 1 from "%1$s"."%4$s" r where r."%3$s" = h."%3$s")', $esquema, $tabla, $columna, $ref))->n;
            if ($huerfanos === 0) {
                DB::statement(sprintf('ALTER TABLE "%s"."%s" VALIDATE CONSTRAINT "%s"', $esquema, $tabla, $nombre));
            } else {
                echo PHP_EOL."      {$tabla}.{$columna}: {$huerfanos} registro(s) sin {$ref}; la llave protege solo los nuevos (sin validar).".PHP_EOL;
            }
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }
        foreach (self::LLAVES as [$tabla, $columna]) {
            DB::statement(sprintf('ALTER TABLE "%s" DROP CONSTRAINT IF EXISTS "%s"', $tabla, DiagnosticoBaseDatos::nombre($tabla, $columna, 'fk')));
        }
        foreach (self::INDICES as [$tabla, $columna]) {
            DB::statement(sprintf('DROP INDEX IF EXISTS "%s"', DiagnosticoBaseDatos::nombre($tabla, $columna, 'idx')));
        }
    }
};

<?php

use App\Nucleo\Backend\Comandos\DiagnosticoBaseDatos;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Normalización segura (resultado de `php artisan eco:bd-diagnostico`):
 *  1. Índices en las columnas de relación que no tenían (CONCURRENTLY: no bloquea las tablas).
 *  2. Llaves foráneas en las tablas nuevas de Compras, TIC e Infraestructura.
 * No cambia datos ni tipos. Las llaves de tablas antiguas con huérfanos se dejan
 * para después de limpiarlos (ver docs/base-de-datos.md).
 */
return new class extends Migration
{
    public $withinTransaction = false;

    private const INDICES = [
        ['ACTIVOSFICHAS_DOCUMENTOS', 'ACFI_ID'],
        ['ACTIVOSFICHAS_DOCUMENTOS', 'DOCU_ID'],
        ['ACTIVOS_FICHAS', 'ACGR_ID'],
        ['ACTIVOS_FICHAS', 'ACLO_ID'],
        ['ACTIVOS_FICHAS', 'EMPL_ID'],
        ['ACTIVOS_FICHAS', 'PROV_ID'],
        ['ACTIVOS_FICHAS', 'TERC_ID'],
        ['ACTIVOS_LOCACIONES', 'CIUD_ID'],
        ['ACTIVOS_TRASLADOS', 'ACFI_ID'],
        ['ACTIVOS_TRASLADOS', 'ACLO_ID'],
        ['APUNTAMIENTOS', 'ORRE_ID'],
        ['APUNTAMIENTOS', 'PFLO_ID'],
        ['APUNTAMIENTOS', 'PRFA_ID'],
        ['APUNTAMIENTOS', 'PROV_ID'],
        ['APUNTAMIENTOS', 'TATE_ID'],
        ['APUNTAMIENTOS', 'TERC_ID'],
        ['APUNTAMIENTOS', 'ZONA_ID'],
        ['BODEGAS', 'EMPL_ID'],
        ['CC_ASISTENCIAS_JORNADAS_CARGUES', 'CARG_ID'],
        ['CC_ASISTENCIAS_JORNADAS_CARGUES', 'PLNT_ID'],
        ['CC_ASISTENCIAS_JORNADAS_CARGUES', 'TERC_ID'],
        ['CC_CARGUES', 'MUEL_ID'],
        ['CC_CARGUES', 'TERC_ID'],
        ['CC_CARGUES', 'VEHI_ID'],
        ['CC_CARGUES_AUXILIARES', 'CARG_ID'],
        ['CC_CARGUES_AUXILIARES', 'TERC_ID'],
        ['CC_CARGUES_PRODUCTOS', 'PROD_ID'],
        ['CC_LOTES', 'CPRO_ID'],
        ['CC_MUELLES', 'PLNT_ID'],
        ['CC_MUESTRAS_TEMPERATURAS', 'PETE_ID'],
        ['CC_NOVEDADES', 'CARG_ID'],
        ['CC_NOVEDADES', 'TERC_ID'],
        ['CC_PAUSAS_CARGUES', 'CARG_ID'],
        ['CC_PERFILES_TEMPERATURAS', 'LOTE_ID'],
        ['CC_TERCEROS_PLANTAS', 'PLNT_ID'],
        ['CC_VEHICULOS', 'PLNT_ID'],
        ['CIUDADES', 'DEPA_ID'],
        ['CLIENTESCONTRATOS', 'CLIE_ID'],
        ['CLIENTES_TOKENS', 'CLIE_ID'],
        ['CMP_ARCHIVOS', 'SOLI_ID'],
        ['CMP_CONFIGURACION', 'EMPL_ID'],
        ['CMP_NOTAS', 'SOLI_ID'],
        ['CMP_ORDENES', 'PROV_ID'],
        ['CMP_PRECIOS', 'PROV_ID'],
        ['CMP_SOLICITUDES_ITEMS', 'CPRO_ID'],
        ['CMP_SOLICITUDES_ITEMS', 'SOLI_ID'],
        ['DEPARTAMENTOS', 'PAIS_ID'],
        ['EMPLEADORES_GERENCIAS', 'GERE_ID'],
        ['EMPLEADORES_GRUPOS', 'GRUP_ID'],
        ['EMPLEADORES_TURNOS', 'TURN_ID'],
        ['GERENCIAS_CENTROCOSTOS', 'CECO_ID'],
        ['INCIDENTES', 'TERC_ID'],
        ['INCIDENTES', 'VEHI_ID'],
        ['INFRA_ACTAS', 'EMPL_ID'],
        ['INFRA_ACTAS', 'TERC_ID'],
        ['INFRA_ACTAS_ITEMS', 'ACFI_ID'],
        ['INFRA_ACTAS_ITEMS', 'INAC_ID'],
        ['INVENTARIOS', 'BODE_ID'],
        ['INVENTARIOS', 'PROD_ID'],
        ['INVENTARIOS', 'PROV_ID'],
        ['INVENTARIOS', 'TADO_ID'],
        ['MANTENIMIENTOS_INSUMOS', 'ORTR_ID'],
        ['MANTENIMIENTOS_INSUMOS', 'PROV_ID'],
        ['ORDENESANOTACIONES', 'ORSE_ID'],
        ['ORDENESPLANEACIONES', 'ORSE_ID'],
        ['ORDENESPLANEACIONES', 'PROV_ID'],
        ['ORDENESPLANEACIONES', 'TERC_ID'],
        ['ORDENESRECURSOS', 'TARI_ID'],
        ['ORDENESRECURSOS', 'UNME_ID'],
        ['ORDENESSERVICIOS', 'CLCO_ID'],
        ['ORDENESSERVICIOS', 'CLIE_ID'],
        ['ORDENESSERVICIOS', 'SERV_ID'],
        ['ORDENESSERVICIOS', 'TERC_ID'],
        ['ORDENESSERVICIOS', 'ZONA_ID'],
        ['ORDENESTRABAJOS_DOCUMENTOS', 'DOCU_ID'],
        ['ORDENESTRABAJOS_DOCUMENTOS', 'ORTR_ID'],
        ['ORDENES_COMPRAS', 'EMPL_ID'],
        ['ORDENES_COMPRAS', 'ORTR_ID'],
        ['ORDENES_COMPRAS', 'PROV_ID'],
        ['ORDENES_TRABAJOS', 'ACFI_ID'],
        ['ORDENES_TRABAJOS', 'PROV_ID'],
        ['PERIODOSNOMINAS', 'PERI_ID'],
        ['PREFACTURAS', 'CLCO_ID'],
        ['PREFACTURAS', 'CLIE_ID'],
        ['PREFACTURAS', 'PFLO_ID'],
        ['PREOPERACIONALES', 'TERC_ID'],
        ['PREOPERACIONALES', 'VEHI_ID'],
        ['PRODUCTOS', 'PRCA_ID'],
        ['RECURSOS', 'PROV_ID'],
        ['SALIDAS', 'BODE_ID'],
        ['SALIDAS', 'PROD_ID'],
        ['SALIDAS', 'SUBB_ID'],
        ['SALIDAS', 'TADO_ID'],
        ['SALIDAS', 'TERC_ID'],
        ['SELECTORES_OPCIONES', 'SELE_ID'],
        ['SERVICIOS', 'UNNE_ID'],
        ['SUBBODEGAS', 'BODE_ID'],
        ['TANQUEOS', 'VEHI_ID'],
        ['TARIFAS', 'CARG_ID'],
        ['TARIFAS', 'CLCO_ID'],
        ['TARIFAS', 'CLIE_ID'],
        ['TARIFAS', 'RECU_ID'],
        ['TARIFAS', 'SERV_ID'],
        ['TARIFAS', 'UNME_ID'],
        ['TARIFAS', 'ZONA_ID'],
        ['TARIFASTERCEROS', 'TATG_ID'],
        ['TARIFASTERCEROS_CLIENTES', 'CLCO_ID'],
        ['TARIFASTERCEROS_CLIENTES', 'CLIE_ID'],
        ['TERCEROS', 'CARG_ID'],
        ['TERCEROS', 'UNNE_ID'],
        ['TIC_PROYECTOS', 'EMPL_ID'],
        ['TIC_PROYECTOS_TAREAS', 'TIPR_ID'],
        ['TIC_SOLICITUDES', 'EMPL_ID'],
        ['TIC_SOLICITUDES', 'TICA_ID'],
        ['TIC_SOLICITUDES', 'TIPR_ID'],
        ['TIC_SOLICITUDES_NOTAS', 'TISO_ID'],
        ['TIEMPOSSERVICIOS', 'EMPL_ID'],
        ['TIEMPOSSERVICIOS', 'TERC_ID'],
        ['TIEMPOS_FLUVIALES', 'EMPL_ID'],
        ['TRAMITESAUTORIZADORES', 'TERC_ID'],
        ['TRAMITESAUTORIZADORES', 'TRFA_ID'],
        ['TRAMITESCAMPOS', 'TRFA_ID'],
        ['TRAMITESDATOS', 'TRAM_ID'],
        ['TRAMITESDATOS', 'TRCA_ID'],
        ['TRAMITESDATOS', 'TRFA_ID'],
        ['TRAMITESDATOS', 'TRRA_ID'],
        ['TRAMITESFASES', 'TRAM_ID'],
        ['TRAMITESRADICADOS', 'TERC_ID'],
        ['TRAMITESRADICADOS', 'TRAM_ID'],
        ['TRAMITESRADICADOS_HISTORICOFASES', 'TRFA_ID'],
        ['TRAMITESRADICADOS_HISTORICOFASES', 'TRRA_ID'],
        ['ZONAS', 'CIUD_ID'],
        ['ZONAS', 'CLIE_ID'],
    ];

    /** [tabla, columna, tabla referenciada, admite nulos] */
    private const LLAVES = [
        ['CMP_CENTROS', 'EMPL_ID', 'EMPLEADORES', true],
        ['CMP_CONFIGURACION', 'EMPL_ID', 'EMPLEADORES', true],
        ['CMP_ORDENES', 'EMPL_ID', 'EMPLEADORES', true],
        ['CMP_ORDENES', 'PROV_ID', 'PROVEEDORES', true],
        ['CMP_PRECIOS', 'PROV_ID', 'PROVEEDORES', true],
        ['CMP_PRODUCTOS', 'EMPL_ID', 'EMPLEADORES', true],
        ['CMP_SOLICITUDES', 'EMPL_ID', 'EMPLEADORES', true],
        ['CMP_SOLICITUDES_ITEMS', 'CPRO_ID', 'CMP_PRODUCTOS', true],
        ['INFRA_ACTAS', 'EMPL_ID', 'EMPLEADORES', true],
        ['INFRA_ACTAS', 'TERC_ID', 'TERCEROS', true],
        ['TIC_PROYECTOS', 'EMPL_ID', 'EMPLEADORES', true],
        ['TIC_SOLICITUDES', 'EMPL_ID', 'EMPLEADORES', true],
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
            // NOT VALID: protege los registros nuevos sin revisar ni bloquear los existentes.
            DB::statement(sprintf('ALTER TABLE "%1$s"."%2$s" ADD CONSTRAINT "%3$s" FOREIGN KEY ("%4$s") REFERENCES "%1$s"."%5$s" ("%4$s") ON DELETE %6$s NOT VALID',
                $esquema, $tabla, $nombre, $columna, $ref, $nulo ? 'SET NULL' : 'RESTRICT'));
            $huerfanos = DB::selectOne(sprintf('select count(*) as n from "%1$s"."%2$s" h where h."%3$s" is not null and not exists (select 1 from "%1$s"."%4$s" r where r."%3$s" = h."%3$s")', $esquema, $tabla, $columna, $ref))->n;
            if ((int) $huerfanos === 0) {
                DB::statement(sprintf('ALTER TABLE "%s"."%s" VALIDATE CONSTRAINT "%s"', $esquema, $tabla, $nombre));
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

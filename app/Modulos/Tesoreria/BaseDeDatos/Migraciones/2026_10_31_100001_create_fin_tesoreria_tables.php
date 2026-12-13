<?php

use App\Modulos\Tesoreria\Backend\Servicios\Apoyo\AuxiliarSap;
use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| Gestión Financiera · Tesorería: fuentes de archivos, cargas, movimientos (líneas del auxiliar contable),
| plan de cuentas y ajustes del tablero. Crea los permisos fin-ver, fin-cargar, fin-reportes, fin-admin
| y los roles «tesoreria» y «gerencia-financiera». Siembra la fuente «Auxiliar contable SAP».
*/
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('FIN_FUENTES', function (Blueprint $table) {
            $table->increments('FIFU_ID')->comment('Llave primaria.');
            $table->string('FIFU_CLAVE', 40)->unique()->comment('Clave estable de la fuente (p. ej. auxiliar-sap).');
            $table->string('FIFU_NOMBRE', 120)->comment('Nombre que ve el usuario.');
            $table->string('FIFU_DESCRIPCION', 500)->nullable()->comment('Qué archivo es y de dónde sale.');
            $table->string('FIFU_HOJA', 80)->nullable()->comment('Hoja preferida del Excel (p. ej. BASE).');
            $table->text('FIFU_COLUMNAS')->comment('JSON: campo interno → {etiqueta, encabezados aceptados, columna, tipo, requerido}.');
            $table->boolean('FIFU_ACTIVO')->default(true)->comment('Si se puede cargar.');
            $this->setTraza($table, 'FIFU');
        });
        $this->setComment('FIN_FUENTES', 'Tipos de archivo que Tesorería puede cargar y cómo se leen sus columnas');

        Schema::create('FIN_CARGAS', function (Blueprint $table) {
            $table->increments('FICA_ID')->comment('Llave primaria.');
            $table->unsignedInteger('FIFU_ID')->comment('Fuente (tipo de archivo).');
            $table->smallInteger('FICA_ANIO')->comment('Año contable de la carga.');
            $table->string('FICA_COMPANIA', 60)->nullable()->comment('Compañía (p. ej. SIAMO); vacío = única.');
            $table->string('FICA_ARCHIVO', 300)->nullable()->comment('Ruta del original en el disco privado (storage/app/financiera/cargas).');
            $table->string('FICA_NOMBREORIGINAL', 255)->comment('Nombre del archivo subido.');
            $table->string('FICA_HASH', 64)->nullable()->comment('SHA-256 del archivo.');
            $table->string('FICA_HOJA', 80)->nullable()->comment('Hoja leída.');
            $table->integer('FICA_FILAENCABEZADO')->nullable()->comment('Fila (1-n) donde están los encabezados.');
            $table->text('FICA_MAPEO')->nullable()->comment('JSON: campo interno → encabezado del archivo usado.');
            $table->integer('FICA_FILAS')->default(0)->comment('Filas con datos leídas.');
            $table->integer('FICA_FILASUTILES')->default(0)->comment('Filas con Grupo 1 (entran al P&G o quedan sin clasificar).');
            $table->text('FICA_MESES')->nullable()->comment('JSON: meses presentes [1..12].');
            $table->text('FICA_ADVERTENCIAS')->nullable()->comment('JSON: lista de advertencias en texto.');
            $table->text('FICA_RESUMEN')->nullable()->comment('JSON: filas y saldo por mes, cuentas sin clasificar, columnas faltantes.');
            $table->string('FICA_ESTADO', 20)->default('procesando')->comment('procesando | activa | reemplazada | error.');
            $table->smallInteger('FICA_PROGRESO')->default(0)->comment('Avance de la importación (0-100).');
            $table->text('FICA_ERROR')->nullable()->comment('Error de la importación.');
            $table->boolean('FICA_ACTIVA')->default(false)->comment('Si es la carga vigente de su fuente + año + compañía.');
            $this->setTraza($table, 'FICA');
            $table->foreign('FIFU_ID')->references('FIFU_ID')->on('FIN_FUENTES');
            $table->index(['FIFU_ID', 'FICA_ANIO', 'FICA_COMPANIA', 'FICA_ACTIVA'], 'fin_cargas_vigente_idx');
        });
        $this->setComment('FIN_CARGAS', 'Cada archivo subido a Tesorería, con su estado, advertencias e historial');

        Schema::create('FIN_MOVIMIENTOS', function (Blueprint $table) {
            $table->bigIncrements('FIMO_ID')->comment('Llave primaria.');
            $table->unsignedInteger('FICA_ID')->comment('Carga a la que pertenece la línea.');
            $table->integer('FIMO_FILA')->nullable()->comment('Fila del archivo original.');
            $table->string('FIMO_CUENTA', 20)->nullable()->comment('Cuenta contable.');
            $table->string('FIMO_NOMBRECUENTA', 200)->nullable()->comment('Nombre de la cuenta.');
            $table->string('FIMO_TERCERO', 200)->nullable()->comment('Nombre SN (tercero).');
            $table->string('FIMO_NIT', 30)->nullable()->comment('NIT del tercero.');
            $table->date('FIMO_FECHA')->nullable()->comment('Fecha de contabilización.');
            $table->smallInteger('FIMO_ANIO')->comment('Año (el de la carga).');
            $table->smallInteger('FIMO_MES')->nullable()->comment('Mes 1-12 según la columna «mes»; vacío si no se reconoce.');
            $table->string('FIMO_MESNOMBRE', 30)->nullable()->comment('Texto original de la columna «mes», normalizado.');
            $table->string('FIMO_PROYECTO', 120)->nullable()->comment('ProyectoSAP.');
            $table->string('FIMO_CLIENTE', 200)->nullable()->comment('Nombre CLIENTE.');
            $table->string('FIMO_CONTRATO', 200)->nullable()->comment('Nombre CONTRATOS.');
            $table->string('FIMO_SUCURSAL', 120)->nullable()->comment('Nombre SUCURSAL.');
            $table->string('FIMO_CIUDAD', 120)->nullable()->comment('Nombre CIUDAD.');
            $table->string('FIMO_UNIDAD', 160)->nullable()->comment('Nombre UNIDADES DE NEGOCIO.');
            $table->string('FIMO_GRUPO1', 120)->nullable()->comment('Grupo 1: categoría del P&G (vacío = sin clasificar).');
            $table->string('FIMO_GRUPO2', 120)->nullable()->comment('Grupo 2.');
            $table->string('FIMO_GRUPO3', 120)->nullable()->comment('Grupo 3.');
            $table->string('FIMO_GRUPO4', 120)->nullable()->comment('Grupo 4.');
            $table->boolean('FIMO_ENPYG')->default(false)->comment('La fila entra al P&G: traía Grupo 1 (aunque fuera #N/A) o se clasificó con el plan de cuentas.');
            $table->decimal('FIMO_DEBITO', 18, 2)->default(0)->comment('Débito moneda local.');
            $table->decimal('FIMO_CREDITO', 18, 2)->default(0)->comment('Crédito moneda local.');
            $table->decimal('FIMO_SALDO', 18, 2)->default(0)->comment('SALDO (columna que suma el P&G).');
            $table->jsonb('FIMO_EXTRA')->nullable()->comment('Las demás columnas del archivo: encabezado → valor.');
            $table->foreign('FICA_ID')->references('FICA_ID')->on('FIN_CARGAS')->cascadeOnDelete();
            $table->index(['FICA_ID', 'FIMO_GRUPO1', 'FIMO_MES'], 'fin_mov_grupo_mes_idx');
            $table->index(['FICA_ID', 'FIMO_CLIENTE'], 'fin_mov_cliente_idx');
            $table->index(['FICA_ID', 'FIMO_CONTRATO'], 'fin_mov_contrato_idx');
            $table->index(['FICA_ID', 'FIMO_PROYECTO'], 'fin_mov_proyecto_idx');
            $table->index(['FICA_ID', 'FIMO_CUENTA'], 'fin_mov_cuenta_idx');
        });
        $this->setComment('FIN_MOVIMIENTOS', 'Líneas del auxiliar contable de cada carga (una por fila de BASE)');

        Schema::create('FIN_CUENTAS', function (Blueprint $table) {
            $table->increments('FICU_ID')->comment('Llave primaria.');
            $table->string('FICU_CUENTA', 20)->unique()->comment('Cuenta contable.');
            $table->string('FICU_NOMBRE', 200)->nullable()->comment('Nombre de la cuenta.');
            $table->string('FICU_GRUPO1', 120)->nullable()->comment('Grupo 1: categoría del P&G.');
            $table->string('FICU_GRUPO2', 120)->nullable()->comment('Grupo 2.');
            $table->string('FICU_GRUPO3', 120)->nullable()->comment('Grupo 3.');
            $table->string('FICU_GRUPO4', 120)->nullable()->comment('Grupo 4.');
            $table->boolean('FICU_ACTIVO')->default(true)->comment('Si se usa para clasificar.');
            $this->setTraza($table, 'FICU');
        });
        $this->setComment('FIN_CUENTAS', 'Plan de cuentas de Tesorería (reemplaza la hoja PARAMETROS): cuenta → Grupo 1..4');

        Schema::create('FIN_AJUSTES', function (Blueprint $table) {
            $table->increments('FIAJ_ID')->comment('Llave primaria.');
            $table->string('FIAJ_CLAVE', 60)->unique()->comment('Clave del ajuste (p. ej. tablero).');
            $table->text('FIAJ_VALOR')->comment('JSON con los valores.');
            $this->setTraza($table, 'FIAJ');
        });
        $this->setComment('FIN_AJUSTES', 'Ajustes del tablero de Tesorería: proyectos, cliente CELSIA, unidad, margen meta, colores, umbrales');

        DB::table('FIN_FUENTES')->insert([
            'FIFU_CLAVE' => AuxiliarSap::CLAVE,
            'FIFU_NOMBRE' => 'Auxiliar contable SAP',
            'FIFU_DESCRIPCION' => 'Exportación del auxiliar contable de SAP (hoja BASE): una fila por línea de asiento, con cliente, contrato, proyecto, unidad de negocio, Grupo 1..4, SALDO y mes. Es acumulada del año: cada carga reemplaza a la anterior.',
            'FIFU_HOJA' => 'BASE',
            'FIFU_COLUMNAS' => json_encode(AuxiliarSap::columnas(), JSON_UNESCAPED_UNICODE),
            'FIFU_ACTIVO' => true,
            'FIFU_CREADOPOR' => 'SYSTEM',
            'FIFU_FECHACREADO' => now(),
        ]);

        $this->rolesYPermisos();
    }

    protected function rolesYPermisos(): void
    {
        $ahora = now();
        foreach (['tesoreria' => 'Tesorería', 'gerencia-financiera' => 'Gerencia financiera (consulta)'] as $nombre => $titulo) {
            if (! DB::table('roles')->where('name', $nombre)->exists()) {
                DB::table('roles')->insert([
                    'name' => $nombre, 'display_name' => $titulo, 'description' => $titulo, 'guard_name' => 'web',
                    'ROLE_CREADOPOR' => 'SYSTEM', 'ROLE_FECHACREADO' => $ahora,
                ]);
            }
        }
        $todos = ['fin-ver', 'fin-cargar', 'fin-reportes', 'fin-admin'];
        $this->crearPermisos([
            'fin-ver' => 'Tesorería: ver el tablero ejecutivo y los reportes compartidos',
            'fin-cargar' => 'Tesorería: cargar archivos del auxiliar y mantener el plan de cuentas',
            'fin-reportes' => 'Tesorería: crear, editar y compartir reportes propios',
            'fin-admin' => 'Tesorería: fuentes, ajustes del tablero y borrar cargas',
        ], [
            'owner' => $todos,
            'admin' => $todos,
            'tesoreria' => ['fin-ver', 'fin-cargar', 'fin-reportes'],
            'gerencia-financiera' => ['fin-ver'],
        ]);
    }

    public function down(): void
    {
        foreach (['FIN_AJUSTES', 'FIN_CUENTAS', 'FIN_MOVIMIENTOS', 'FIN_CARGAS', 'FIN_FUENTES'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

<?php

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plataforma TI · fase 1: tablas nuevas de Tic (docs/modulos/plataforma-ti-especificacion.md §1.3-§1.23).
 * Todas con trazas (setTraza) salvo TIC_NOTIFICACIONES y TIC_AVISOS, que son registros de solo inserción.
 * La compañía va siempre en texto (*_EMPRESA) y en EMPL_ID cuando la compañía es empleador (D5).
 * Sin Google Drive (D11): los archivos se guardan en el disco local (*_ARCHIVO) y lo importado conserva
 * su enlace original en *_URLEXTERNA.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::create('TIC_PROYECTOS_NOTAS', function (Blueprint $t) {
            $t->increments('TIPN_ID');
            $t->unsignedInteger('TIPR_ID')->nullable();
            $t->foreign('TIPR_ID')->references('TIPR_ID')->on('TIC_PROYECTOS')->cascadeOnDelete();
            $t->unsignedInteger('TIPT_ID')->nullable();
            $t->foreign('TIPT_ID')->references('TIPT_ID')->on('TIC_PROYECTOS_TAREAS')->cascadeOnDelete();
            $t->unsignedBigInteger('USER_ID')->nullable();
            $t->string('TIPN_AUTORNOMBRE', 150)->nullable();
            $t->text('TIPN_TEXTO');
            $t->boolean('TIPN_PUBLICO')->default(true);
            $t->string('TIPN_EVENTO', 20)->nullable()->comment('reprogramacion | null');
            $t->string('TIPN_CODIGOPTI', 12)->nullable()->unique();
            $this->setTraza($t, 'TIPN');
        });
        $this->setComment('TIC_PROYECTOS_NOTAS', 'TIC_PROYECTOS_NOTAS: Comentarios de proyectos y tareas (Plataforma TI)');

        Schema::create('TIC_KPI_NOTAS', function (Blueprint $t) {
            $t->increments('TIKN_ID');
            $t->string('TIKN_INDICADOR', 30)->comment('id del KPI: respuesta, solucion…');
            $t->char('TIKN_PERIODO', 7)->nullable()->comment('yyyy-MM');
            $t->unsignedInteger('EMPL_ID')->nullable();
            $t->string('TIKN_EMPRESA', 80)->nullable()->comment('null = consolidado');
            $t->unsignedBigInteger('USER_ID')->nullable();
            $t->string('TIKN_AUTORNOMBRE', 150)->nullable();
            $t->string('TIKN_TEXTO', 600);
            $t->string('TIKN_CODIGOPTI', 12)->nullable()->unique();
            $this->setTraza($t, 'TIKN');
            $t->index(['TIKN_INDICADOR', 'TIKN_PERIODO']);
        });
        $this->setComment('TIC_KPI_NOTAS', 'TIC_KPI_NOTAS: Análisis y plan de acción escritos en cada indicador');

        Schema::create('TIC_ADJUNTOS', function (Blueprint $t) {
            $t->increments('TIAJ_ID');
            $t->unsignedInteger('TISO_ID');
            $t->foreign('TISO_ID')->references('TISO_ID')->on('TIC_SOLICITUDES')->cascadeOnDelete();
            $t->string('TIAJ_NOMBRE', 200);
            $t->string('TIAJ_ARCHIVO')->nullable()->comment('Ruta en el disco local: tic/solicitudes/{TISO_ID}/…');
            $t->string('TIAJ_URLEXTERNA', 500)->nullable()->comment('Enlace original (Drive) de lo importado');
            $t->string('TIAJ_MIME', 100)->nullable();
            $t->unsignedInteger('TIAJ_TAMANO')->nullable();
            $t->unsignedBigInteger('USER_ID')->nullable();
            $this->setTraza($t, 'TIAJ');
            $t->unique(['TISO_ID', 'TIAJ_NOMBRE']);
        });
        $this->setComment('TIC_ADJUNTOS', 'TIC_ADJUNTOS: Archivos adjuntos de los casos de soporte');

        Schema::create('TIC_REQUERIMIENTOS', function (Blueprint $t) {
            $t->increments('TIRQ_ID');
            $t->unsignedInteger('TIPR_ID');
            $t->foreign('TIPR_ID')->references('TIPR_ID')->on('TIC_PROYECTOS')->cascadeOnDelete();
            $t->string('TIRQ_CODIGO', 20)->nullable();
            $t->string('TIRQ_TIPO', 15)->default('Funcional')->comment('Funcional | No funcional');
            $t->string('TIRQ_TITULO', 160);
            $t->string('TIRQ_DESCRIPCION', 600)->nullable();
            $t->string('TIRQ_CRITERIO', 400)->nullable();
            $t->string('TIRQ_PRIORIDAD', 10)->nullable();
            $t->string('TIRQ_CATEGORIA', 40)->nullable();
            $t->unsignedInteger('TIPT_ID')->nullable();
            $t->foreign('TIPT_ID')->references('TIPT_ID')->on('TIC_PROYECTOS_TAREAS')->nullOnDelete();
            $t->string('TIRQ_CODIGOPTI', 12)->nullable()->unique();
            $this->setTraza($t, 'TIRQ');
        });
        $this->setComment('TIC_REQUERIMIENTOS', 'TIC_REQUERIMIENTOS: Requerimientos cargados a un proyecto, cada uno con su tarea');

        Schema::create('TIC_PERFILES', function (Blueprint $t) {
            $t->increments('TIPF_ID');
            $t->unsignedBigInteger('USER_ID')->unique();
            $t->string('TIPF_LINEA', 150)->nullable()->comment('Línea / especialidad (la asignación por línea compara fragmentos)');
            $t->boolean('TIPF_ACTIVO')->default(true)->comment('Inactivo = fuera de asignación, avisos y listas (no desactiva el usuario de OpForce)');
            $t->decimal('TIPF_COSTOHORA', 12, 2)->default(0);
            $this->setTraza($t, 'TIPF');
        });
        $this->setComment('TIC_PERFILES', 'TIC_PERFILES: Perfil TI de cada usuario (línea, costo hora, activo)');

        Schema::create('TIC_CATALOGOS', function (Blueprint $t) {
            $t->increments('TICT_ID');
            $t->string('TICT_LISTA', 30);
            $t->string('TICT_VALOR', 100);
            $t->unsignedSmallInteger('TICT_ORDEN')->default(0);
            $t->boolean('TICT_ACTIVO')->default(true);
            $this->setTraza($t, 'TICT');
            $t->unique(['TICT_LISTA', 'TICT_VALOR']);
        });
        $this->setComment('TIC_CATALOGOS', 'TIC_CATALOGOS: Listas de la Plataforma TI (Cliente, Negocio, Tipo, Fase, líneas)');

        Schema::create('TIC_CONFIGURACION', function (Blueprint $t) {
            $t->increments('TICF_ID');
            $t->string('TICF_CLAVE', 60)->unique();
            $t->string('TICF_VALOR', 1000)->nullable();
            $this->setTraza($t, 'TICF');
        });
        $this->setComment('TIC_CONFIGURACION', 'TIC_CONFIGURACION: Configuración de la Plataforma TI (vacío = valor por defecto)');

        Schema::create('TIC_NOTIFICACIONES', function (Blueprint $t) {
            $t->increments('TINF_ID');
            $t->timestamp('TINF_FECHA');
            $t->string('TINF_TIPO', 40);
            $t->string('TINF_PARA', 1000)->nullable();
            $t->string('TINF_ASUNTO', 300)->nullable();
            $t->string('TINF_RESULTADO', 500)->nullable()->comment('Enviado | Omitido: … | Error: …');
            $t->string('TINF_REFERENCIA', 40)->nullable()->comment('Código del caso, mantenimiento…');
            $t->index(['TINF_TIPO', 'TINF_FECHA']);
        });
        $this->setComment('TIC_NOTIFICACIONES', 'TIC_NOTIFICACIONES: Registro de correos enviados u omitidos (solo inserción)');

        Schema::create('TIC_AVISOS', function (Blueprint $t) {
            $t->increments('TIAV_ID');
            $t->string('TIAV_TIPO', 30)->comment('cierre | sin-asignar | olvidado | reincidencia | escala-sin-tomar | escala-vencido | tarea-vencida | mant-usuario | informe-mensual | corrida | sync-docs | facturas');
            $t->string('TIAV_CLAVE', 80);
            $t->unsignedSmallInteger('TIAV_CONTADOR')->default(0);
            $t->timestamp('TIAV_ULTIMO')->nullable();
            $t->jsonb('TIAV_DATOS')->nullable();
            $t->unique(['TIAV_TIPO', 'TIAV_CLAVE']);
        });
        $this->setComment('TIC_AVISOS', 'TIC_AVISOS: Marcas de «ya avisé» y contadores de los procesos automáticos');

        Schema::create('TIC_COBERTURA', function (Blueprint $t) {
            $t->increments('TICB_ID');
            $t->string('TICB_SISTEMA', 80);
            $t->unsignedBigInteger('USER_ID')->nullable();
            $t->string('TICB_CORREO', 150)->comment('Correo de la persona (también si aún no es usuario de OpForce)');
            $t->string('TICB_CODIGOPTI', 12)->nullable()->unique();
            $this->setTraza($t, 'TICB');
            $t->unique(['TICB_SISTEMA', 'TICB_CORREO']);
        });
        $this->setComment('TIC_COBERTURA', 'TIC_COBERTURA: Marcas manuales de quién sabe atender cada sistema');

        Schema::create('TIC_KPI_HISTORIAL', function (Blueprint $t) {
            $t->increments('TIKH_ID');
            $t->string('TIKH_INDICADOR', 30);
            $t->string('TIKH_ALCANCE', 80)->default('consolidado')->comment('consolidado o nombre de la compañía');
            $t->unsignedInteger('EMPL_ID')->nullable();
            $t->char('TIKH_PERIODO', 7);
            $t->decimal('TIKH_RESULTADO', 14, 4)->nullable();
            $t->decimal('TIKH_NUMERADOR', 14, 4)->nullable();
            $t->decimal('TIKH_DENOMINADOR', 14, 4)->nullable();
            $t->string('TIKH_CODIGOPTI', 12)->nullable()->unique();
            $this->setTraza($t, 'TIKH');
            $t->unique(['TIKH_INDICADOR', 'TIKH_ALCANCE', 'TIKH_PERIODO']);
        });
        $this->setComment('TIC_KPI_HISTORIAL', 'TIC_KPI_HISTORIAL: Fotos mensuales de los indicadores');

        Schema::create('TIC_PROVEEDORES', function (Blueprint $t) {
            $t->increments('TIPV_ID');
            $t->string('TIPV_NIT', 20)->unique();
            $t->string('TIPV_NOMBRE', 200)->nullable();
            $t->string('TIPV_CATEGORIA', 100)->nullable()->comment('Categoría del presupuesto; «No es de TI» = ignorar');
            $this->setTraza($t, 'TIPV');
        });
        $this->setComment('TIC_PROVEEDORES', 'TIC_PROVEEDORES: Memoria NIT → categoría del presupuesto para las facturas');

        Schema::create('TIC_ENCUESTAS', function (Blueprint $t) {
            $t->increments('TIEN_ID');
            $t->string('TIEN_CODIGOPTI', 12)->nullable()->unique();
            $t->string('TIEN_PERIODO', 10)->comment('T4 2026');
            $t->char('TIEN_YM', 7)->comment('Primer mes del trimestre');
            $t->string('TIEN_NOMBRE', 100);
            $t->string('TIEN_TIPO', 10)->default('Normal')->comment('Normal | Prueba');
            $t->string('TIEN_ESTADO', 12)->default('Programada')->comment('Programada | Abierta | Cerrada | Cancelada | Omitida');
            $t->timestamp('TIEN_CREADA')->nullable();
            $t->date('TIEN_CIERRA')->nullable();
            $t->jsonb('TIEN_SISTEMAS')->nullable();
            $t->string('TIEN_CREADOR', 150)->nullable();
            $t->boolean('TIEN_AUTO')->default(false);
            $t->timestamp('TIEN_RECORDADA')->nullable();
            $t->date('TIEN_ENVIO')->nullable();
            $t->boolean('TIEN_REPETIR')->default(false);
            $this->setTraza($t, 'TIEN');
            $t->index(['TIEN_TIPO', 'TIEN_YM']);
        });
        $this->setComment('TIC_ENCUESTAS', 'TIC_ENCUESTAS: Rondas de la encuesta trimestral de sistemas');

        Schema::create('TIC_ENCUESTAS_RESPUESTAS', function (Blueprint $t) {
            $t->increments('TIER_ID');
            $t->unsignedInteger('TIEN_ID');
            $t->foreign('TIEN_ID')->references('TIEN_ID')->on('TIC_ENCUESTAS')->cascadeOnDelete();
            $t->string('TIER_CODIGOPTI', 12)->nullable()->unique();
            $t->string('TIER_CORREO', 150);
            $t->string('TIER_NOMBRE', 150)->nullable();
            $t->unsignedInteger('EMPL_ID')->nullable();
            $t->string('TIER_EMPRESA', 80)->nullable();
            $t->timestamp('TIER_ENVIADA')->nullable();
            $t->timestamp('TIER_RESPONDIO')->nullable();
            $t->jsonb('TIER_CALIFICACIONES')->nullable()->comment('{"<sistema>": 1..5 | "NA"}');
            $t->jsonb('TIER_COMENTARIOS')->nullable();
            $t->string('TIER_TOKEN', 64)->unique()->comment('Firma del enlace personal (los enlaces ?s= viejos no sirven, D19)');
            $this->setTraza($t, 'TIER');
        });
        $this->setComment('TIC_ENCUESTAS_RESPUESTAS', 'TIC_ENCUESTAS_RESPUESTAS: Una invitación y respuesta por persona y ronda');

        Schema::create('TIC_DOCUMENTOS', function (Blueprint $t) {
            $t->increments('TIDO_ID');
            $t->string('TIDO_CODIGOPTI', 12)->nullable()->unique();
            $t->string('TIDO_CODIGO', 40)->nullable()->comment('POL-TI-001');
            $t->string('TIDO_NOMBRE', 200);
            $t->string('TIDO_TIPO', 30)->nullable();
            $t->unsignedInteger('EMPL_ID')->nullable();
            $t->string('TIDO_EMPRESA', 80)->nullable();
            $t->boolean('TIDO_TODAS')->default(false)->comment('Aplica a las tres compañías');
            $t->string('TIDO_PROCESO', 80)->nullable();
            $t->string('TIDO_VERSION', 20)->nullable();
            $t->string('TIDO_ESTADO', 12)->default('Vigente')->comment('Vigente | En revisión | Borrador | Obsoleto');
            $t->unsignedBigInteger('TIDO_RESPONSABLE')->nullable()->comment('USERS.id');
            $t->string('TIDO_RESPONSABLECORREO', 150)->nullable();
            $t->date('TIDO_FECHA')->nullable();
            $t->date('TIDO_REVISION')->nullable()->comment('Próxima revisión');
            $t->string('TIDO_ENLACE', 500)->nullable();
            $t->string('TIDO_DESCRIPCION', 500)->nullable();
            $t->string('TIDO_ETIQUETAS', 200)->nullable();
            $t->string('TIDO_ENTIDAD', 100)->nullable();
            $t->string('TIDO_ALCANCE', 300)->nullable();
            $t->string('TIDO_DRIVEID', 80)->nullable()->unique()->comment('Solo para casar el archivo importado una vez (D11)');
            $t->string('TIDO_RUTA', 300)->nullable();
            $t->string('TIDO_ORIGEN', 10)->nullable()->comment('Drive (importado) | vacío = manual');
            $t->timestamp('TIDO_MODIFICADODRIVE')->nullable();
            $t->string('TIDO_ENCABEZADO', 6)->nullable();
            $t->timestamp('TIDO_LEIDOMODIFICADO')->nullable();
            $t->string('TIDO_ARCHIVO')->nullable()->comment('Ruta en el disco local: tic/documentos/…');
            $t->string('TIDO_ARCHIVONOMBRE')->nullable();
            $this->setTraza($t, 'TIDO');
            $t->index(['TIDO_CODIGO', 'TIDO_EMPRESA', 'TIDO_VERSION']);
        });
        $this->setComment('TIC_DOCUMENTOS', 'TIC_DOCUMENTOS: Documentos de calidad del área de TI');

        Schema::create('TIC_PRESUPUESTO_NOMINA', function (Blueprint $t) {
            $t->increments('TPNO_ID');
            $t->unsignedSmallInteger('TPNO_ANIO');
            $t->unsignedInteger('EMPL_ID')->nullable();
            $t->string('TPNO_EMPRESA', 80);
            $t->unsignedSmallInteger('TPNO_ORDEN')->default(0);
            $t->unsignedBigInteger('USER_ID')->nullable()->comment('Usuario del equipo que corresponde (costo hora)');
            $t->string('TPNO_NOMBRE', 150);
            $t->string('TPNO_CARGO', 150)->nullable();
            foreach (['SALARIO', 'AUXTRANSPORTE', 'OTROAUXILIO', 'BONIFNOPREST', 'BONIFPREST', 'SALUD', 'PENSION', 'ARL', 'CAJA', 'ICBF', 'SENA', 'CESANTIAS', 'INTCESANTIAS', 'PRIMA', 'VACACIONES', 'COSTOMENSUAL'] as $c) {
                $t->decimal('TPNO_'.$c, 14, 2)->default(0);
            }
            for ($m = 1; $m <= 12; $m++) {
                $t->decimal('TPNO_M'.str_pad((string) $m, 2, '0', STR_PAD_LEFT), 14, 2)->default(0);
            }
            $t->unsignedSmallInteger('TPNO_MESINI')->nullable();
            $t->unsignedSmallInteger('TPNO_MESFIN')->nullable();
            $this->setTraza($t, 'TPNO');
            $t->index(['TPNO_ANIO', 'TPNO_EMPRESA']);
        });
        $this->setComment('TIC_PRESUPUESTO_NOMINA', 'TIC_PRESUPUESTO_NOMINA: Nómina presupuestada por colaborador, compañía y año (carga .xlsx)');

        Schema::create('TIC_PRESUPUESTO_GASTOS', function (Blueprint $t) {
            $t->increments('TPGA_ID');
            $t->unsignedSmallInteger('TPGA_ANIO');
            $t->unsignedInteger('EMPL_ID')->nullable();
            $t->string('TPGA_EMPRESA', 80);
            $t->unsignedSmallInteger('TPGA_ORDEN')->default(0);
            $t->string('TPGA_CATEGORIA', 100)->default('Otros');
            $t->string('TPGA_CONCEPTO', 200)->default('Sin concepto');
            for ($m = 1; $m <= 12; $m++) {
                $t->decimal('TPGA_M'.str_pad((string) $m, 2, '0', STR_PAD_LEFT), 14, 2)->default(0);
            }
            $this->setTraza($t, 'TPGA');
            $t->index(['TPGA_ANIO', 'TPGA_EMPRESA']);
        });
        $this->setComment('TIC_PRESUPUESTO_GASTOS', 'TIC_PRESUPUESTO_GASTOS: Gastos operativos presupuestados por categoría, compañía y año');

        Schema::create('TIC_FACTURAS', function (Blueprint $t) {
            $t->increments('TIFA_ID');
            $t->date('TIFA_FECHA')->nullable();
            $t->unsignedInteger('EMPL_ID')->nullable();
            $t->string('TIFA_EMPRESA', 80)->nullable();
            $t->string('TIFA_PROVEEDOR', 200)->nullable();
            $t->string('TIFA_NIT', 20)->nullable();
            $t->string('TIFA_NUMERO', 40)->nullable();
            $t->string('TIFA_CATEGORIA', 100)->nullable()->comment('«No es de TI» = ignorar');
            $t->string('TIFA_CONCEPTO', 200)->nullable();
            $t->decimal('TIFA_SUBTOTAL', 16, 2)->default(0);
            $t->decimal('TIFA_IVA', 16, 2)->default(0);
            $t->decimal('TIFA_TOTAL', 16, 2)->default(0)->comment('Nota crédito en negativo');
            $t->string('TIFA_ESTADO', 15)->default('Procesada')->comment('Procesada | Por revisar | Por clasificar | Ignorada');
            $t->string('TIFA_ORIGEN', 300)->nullable();
            $t->string('TIFA_MENSAJEID', 40)->nullable()->index();
            $t->string('TIFA_ARCHIVO')->nullable()->comment('XML o PDF guardado: tic/facturas/{año}/…');
            $t->string('TIFA_ARCHIVONOMBRE')->nullable();
            $t->string('TIFA_CLAVEIMPORTACION', 64)->nullable()->unique()->comment('Huella de la fila importada (re-importar sin duplicar)');
            $this->setTraza($t, 'TIFA');
            $t->index(['TIFA_NIT', 'TIFA_FECHA']);
        });
        DB::statement('CREATE UNIQUE INDEX "tic_facturas_nit_numero_unique" ON "TIC_FACTURAS" ("TIFA_NIT", "TIFA_NUMERO") WHERE "TIFA_NUMERO" <> \'\' AND "TIFA_FECHAELIMINADO" IS NULL');
        $this->setComment('TIC_FACTURAS', 'TIC_FACTURAS: Facturas de proveedores de TI (gasto real del presupuesto)');

        Schema::create('TIC_DIRECTORIO', function (Blueprint $t) {
            $t->increments('TIDI_ID');
            $t->string('TIDI_NOMBRE', 150);
            $t->string('TIDI_CLAVE', 150)->index()->comment('Nombre sin tildes ni partículas, palabras ordenadas');
            $t->string('TIDI_CORREO', 150)->unique();
            $t->string('TIDI_EMPRESA', 80)->nullable();
            $t->unsignedInteger('EMPL_ID')->nullable();
            $t->boolean('TIDI_ACTIVO')->default(true);
            $this->setTraza($t, 'TIDI');
        });
        $this->setComment('TIC_DIRECTORIO', 'TIC_DIRECTORIO: Directorio de correos corporativos (encuesta y correo del usuario de un equipo)');

        /* ------------------------------------- semillas de los catálogos */
        $ahora = now();
        foreach (PlataformaTiCatalogo::CATALOGOS as $lista => $valores) {
            foreach (array_values($valores) as $i => $v) {
                DB::table('TIC_CATALOGOS')->insertOrIgnore([
                    'TICT_LISTA' => $lista, 'TICT_VALOR' => $v, 'TICT_ORDEN' => $i + 1, 'TICT_ACTIVO' => true,
                    'TICT_CREADOPOR' => 'SYSTEM', 'TICT_FECHACREADO' => $ahora,
                ]);
            }
        }
    }

    public function down(): void
    {
        foreach (['TIC_DIRECTORIO', 'TIC_FACTURAS', 'TIC_PRESUPUESTO_GASTOS', 'TIC_PRESUPUESTO_NOMINA', 'TIC_DOCUMENTOS', 'TIC_ENCUESTAS_RESPUESTAS', 'TIC_ENCUESTAS',
            'TIC_PROVEEDORES', 'TIC_KPI_HISTORIAL', 'TIC_COBERTURA', 'TIC_AVISOS', 'TIC_NOTIFICACIONES', 'TIC_CONFIGURACION', 'TIC_CATALOGOS', 'TIC_PERFILES',
            'TIC_REQUERIMIENTOS', 'TIC_ADJUNTOS', 'TIC_KPI_NOTAS', 'TIC_PROYECTOS_NOTAS'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};

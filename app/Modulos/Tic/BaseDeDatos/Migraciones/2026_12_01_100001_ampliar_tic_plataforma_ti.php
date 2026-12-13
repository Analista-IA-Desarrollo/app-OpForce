<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plataforma TI · fase 1 (docs/modulos/plataforma-ti-especificacion.md §1.2-§1.5).
 * Amplía la mesa, las notas, los proyectos y las tareas de Tic con los campos de la Plataforma TI.
 * Las tablas estaban vacías en producción (decisión D1), así que no se migran datos.
 * Reglas comunes:
 *   *_CODIGOPTI      código original (C-0001, P-0001, T-0001, M-0001): búsquedas, QR y referencias cruzadas.
 *   *_EMPRESA        compañía en texto (Proservis Temporales, Affine… no son empleadores, D5); EMPL_ID si existe.
 *   *_RESPONSABLECORREO / *_SOLICITANTECORREO  correo original cuando la persona no es usuario de OpForce.
 */
return new class extends Migration
{
    use MigrationTrait;

    protected function agregar(string $tabla, callable $fn): void
    {
        Schema::table($tabla, function (Blueprint $t) use ($tabla, $fn) {
            $fn($t, fn (string $c) => ! Schema::hasColumn($tabla, $c));
        });
    }

    public function up(): void
    {
        /* --------------------------------------------------------- casos */
        DB::statement('ALTER TABLE "TIC_SOLICITUDES" ALTER COLUMN "USER_ID" DROP NOT NULL');
        DB::statement('ALTER TABLE "TIC_SOLICITUDES" ALTER COLUMN "TISO_DESCRIPCION" DROP NOT NULL');
        DB::statement('ALTER TABLE "TIC_SOLICITUDES" ALTER COLUMN "TISO_TITULO" TYPE varchar(300)');
        $this->agregar('TIC_SOLICITUDES', function (Blueprint $t, $falta) {
            $falta('TISO_CODIGOPTI') && $t->string('TISO_CODIGOPTI', 12)->nullable()->unique()->comment('Código en la Plataforma TI (C-0001)');
            $falta('TISO_ORIGEN') && $t->string('TISO_ORIGEN', 15)->nullable()->comment('formulario | manual | correo-qr');
            $falta('TISO_EMPRESA') && $t->string('TISO_EMPRESA', 80)->nullable()->comment('Compañía en texto (Proservis Temporales, Siamo Servicios, Affine)');
            $falta('TISO_LINEA') && $t->string('TISO_LINEA', 80)->nullable()->comment('Línea de soporte (catálogo LineaSoporte)');
            $falta('TISO_SOLICITANTENOMBRE') && $t->string('TISO_SOLICITANTENOMBRE', 150)->nullable();
            $falta('TISO_SOLICITANTECORREO') && $t->string('TISO_SOLICITANTECORREO', 150)->nullable()->index()->comment('Correo de quien pide (aunque no sea usuario de OpForce)');
            $falta('TISO_RESPONSABLECORREO') && $t->string('TISO_RESPONSABLECORREO', 150)->nullable()->comment('Correo del responsable si no es usuario de OpForce');
            $falta('TISO_FECHAASIGNADO') && $t->timestamp('TISO_FECHAASIGNADO')->nullable();
            $falta('TISO_REINCIDENTE') && $t->boolean('TISO_REINCIDENTE')->default(false);
            $falta('TISO_RELACIONADO') && $t->unsignedInteger('TISO_RELACIONADO')->nullable()->comment('Caso relacionado (TIC_SOLICITUDES.TISO_ID)');
            $falta('TISO_ALERTARESP') && $t->timestamp('TISO_ALERTARESP')->nullable()->comment('Marca: ya se avisó respuesta vencida');
            $falta('TISO_ALERTASLA') && $t->timestamp('TISO_ALERTASLA')->nullable()->comment('Marca: ya se avisó solución vencida');
            $falta('TISO_ALERTAPREVRESP') && $t->timestamp('TISO_ALERTAPREVRESP')->nullable()->comment('Marca: ya se avisó respuesta por vencer');
            $falta('TISO_ALERTAPREVSLA') && $t->timestamp('TISO_ALERTAPREVSLA')->nullable()->comment('Marca: ya se avisó solución por vencer');
            $falta('TISO_CLIENTE') && $t->string('TISO_CLIENTE', 100)->nullable();
            $falta('TISO_NEGOCIO') && $t->string('TISO_NEGOCIO', 100)->nullable();
            $falta('TISO_TIPO') && $t->string('TISO_TIPO', 100)->nullable();
            $falta('TISO_FECHAINICIO') && $t->timestamp('TISO_FECHAINICIO')->nullable()->comment('Inicio real de la atención');
            $falta('TISO_HORAS') && $t->decimal('TISO_HORAS', 10, 2)->default(0)->comment('Horas laborales de atención (congeladas al resolver)');
            $falta('TISO_COSTOHORA') && $t->decimal('TISO_COSTOHORA', 14, 2)->default(0);
            $falta('TISO_COSTO') && $t->decimal('TISO_COSTO', 14, 2)->default(0);
            $falta('TISO_REAPERTURAS') && $t->unsignedSmallInteger('TISO_REAPERTURAS')->default(0);
            $falta('TISO_CAIDADESDE') && $t->timestamp('TISO_CAIDADESDE')->nullable();
            $falta('TISO_CAIDAHASTA') && $t->timestamp('TISO_CAIDAHASTA')->nullable();
            $falta('ACFI_ID') && $t->unsignedInteger('ACFI_ID')->nullable()->index()->comment('Equipo (ACTIVOS_FICHAS)');
        });
        Schema::table('TIC_SOLICITUDES', function (Blueprint $t) {
            $t->foreign('TISO_RELACIONADO')->references('TISO_ID')->on('TIC_SOLICITUDES')->nullOnDelete();
            $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->nullOnDelete();
            $t->index(['TISO_ESTADO', 'TISO_VENCESOLUCION']);
            $t->index('TISO_EMPRESA');
        });

        /* ---------------------------------------------- notas de los casos */
        $this->agregar('TIC_SOLICITUDES_NOTAS', function (Blueprint $t, $falta) {
            $falta('TISN_CODIGOPTI') && $t->string('TISN_CODIGOPTI', 12)->nullable()->unique()->comment('Código en la Plataforma TI (M-0001)');
            $falta('TISN_AUTORNOMBRE') && $t->string('TISN_AUTORNOMBRE', 150)->nullable()->comment('Nombre visible del autor (o «Sistema»)');
            $falta('TISN_EVENTO') && $t->string('TISN_EVENTO', 20)->nullable()->comment('reapertura | solucion | cierre-auto | asignacion-auto');
        });

        /* ------------------------------------------------------ proyectos */
        $this->agregar('TIC_PROYECTOS', function (Blueprint $t, $falta) {
            $falta('TIPR_CODIGOPTI') && $t->string('TIPR_CODIGOPTI', 12)->nullable()->unique()->comment('Código en la Plataforma TI (P-0001)');
            $falta('TIPR_EMPRESA') && $t->string('TIPR_EMPRESA', 80)->nullable();
            $falta('TIPR_LINEA') && $t->string('TIPR_LINEA', 30)->nullable()->comment('Desarrollo | Automatización');
            $falta('TIPR_ESTADO') && $t->string('TIPR_ESTADO', 15)->default('Planeado')->comment('Planeado | En curso | En pausa | Completado | Cancelado (TIPR_FASE se deriva)');
            $falta('TIPR_RESPONSABLECORREO') && $t->string('TIPR_RESPONSABLECORREO', 150)->nullable();
            $falta('TIPR_AVANCEMANUAL') && $t->unsignedSmallInteger('TIPR_AVANCEMANUAL')->default(0);
            $falta('TIPR_FECHAFINPLANORIGINAL') && $t->date('TIPR_FECHAFINPLANORIGINAL')->nullable()->comment('Primera fecha compromiso: con ella se mide el KPI 6');
            $falta('TIPR_REPROGRAMACIONES') && $t->unsignedSmallInteger('TIPR_REPROGRAMACIONES')->default(0);
            $falta('TIPR_BENEFICIOMENSUAL') && $t->decimal('TIPR_BENEFICIOMENSUAL', 16, 2)->default(0);
            $falta('TIPR_MINUTOSTAREA') && $t->decimal('TIPR_MINUTOSTAREA', 12, 2)->default(0);
            $falta('TIPR_VECESMES') && $t->decimal('TIPR_VECESMES', 12, 2)->default(0);
            $falta('TIPR_COSTODIRECTO') && $t->decimal('TIPR_COSTODIRECTO', 16, 2)->default(0);
            $falta('TIPR_COSTOMENSUAL') && $t->decimal('TIPR_COSTOMENSUAL', 16, 2)->default(0);
            $falta('TIPR_OBLIGATORIO') && $t->boolean('TIPR_OBLIGATORIO')->default(false);
            $falta('TIPR_HORIZONTEMESES') && $t->unsignedSmallInteger('TIPR_HORIZONTEMESES')->default(12)->comment('12 | 24 | 36');
        });
        Schema::table('TIC_PROYECTOS', fn (Blueprint $t) => $t->index('TIPR_ESTADO'));

        /* --------------------------------------------------------- tareas */
        DB::statement('ALTER TABLE "TIC_PROYECTOS_TAREAS" ALTER COLUMN "TIPR_ID" DROP NOT NULL');
        DB::statement('ALTER TABLE "TIC_PROYECTOS_TAREAS" ALTER COLUMN "TIPT_FECHAHECHA" TYPE date USING "TIPT_FECHAHECHA"::date');
        $this->agregar('TIC_PROYECTOS_TAREAS', function (Blueprint $t, $falta) {
            $falta('TIPT_CODIGOPTI') && $t->string('TIPT_CODIGOPTI', 12)->nullable()->unique()->comment('Código en la Plataforma TI (T-0001)');
            $falta('EMPL_ID') && $t->unsignedInteger('EMPL_ID')->nullable();
            $falta('TIPT_EMPRESA') && $t->string('TIPT_EMPRESA', 80)->nullable();
            $falta('TIPT_LINEA') && $t->string('TIPT_LINEA', 30)->nullable();
            $falta('TIPT_ESTADO') && $t->string('TIPT_ESTADO', 15)->default('Por hacer')->comment('Por hacer | En curso | En revisión | Hecha | Bloqueada');
            $falta('TIPT_PRIORIDAD') && $t->string('TIPT_PRIORIDAD', 10)->default('media');
            $falta('TIPT_SPRINT') && $t->string('TIPT_SPRINT', 40)->nullable();
            $falta('TIPT_DESCRIPCION') && $t->text('TIPT_DESCRIPCION')->nullable();
            $falta('TIPT_HORASEST') && $t->decimal('TIPT_HORASEST', 7, 1)->default(0)->comment('Horas estimadas (0 a 5000)');
            $falta('TIPT_FASE') && $t->string('TIPT_FASE', 30)->nullable()->comment('Catálogo Fase');
            $falta('TIPT_FECHAINICIO') && $t->date('TIPT_FECHAINICIO')->nullable();
            $falta('TIPT_RESPONSABLECORREO') && $t->string('TIPT_RESPONSABLECORREO', 150)->nullable();
        });
        Schema::table('TIC_PROYECTOS_TAREAS', fn (Blueprint $t) => $t->index(['TIPT_ESTADO', 'TIPT_RESPONSABLE']));
    }

    public function down(): void
    {
        Schema::table('TIC_PROYECTOS_TAREAS', function (Blueprint $t) {
            $t->dropIndex(['TIPT_ESTADO', 'TIPT_RESPONSABLE']);
            $t->dropColumn(['TIPT_CODIGOPTI', 'EMPL_ID', 'TIPT_EMPRESA', 'TIPT_LINEA', 'TIPT_ESTADO', 'TIPT_PRIORIDAD', 'TIPT_SPRINT', 'TIPT_DESCRIPCION', 'TIPT_HORASEST', 'TIPT_FASE', 'TIPT_FECHAINICIO', 'TIPT_RESPONSABLECORREO']);
        });
        DB::statement('ALTER TABLE "TIC_PROYECTOS_TAREAS" ALTER COLUMN "TIPT_FECHAHECHA" TYPE timestamp(0) without time zone');
        Schema::table('TIC_PROYECTOS', function (Blueprint $t) {
            $t->dropIndex(['TIPR_ESTADO']);
            $t->dropColumn(['TIPR_CODIGOPTI', 'TIPR_EMPRESA', 'TIPR_LINEA', 'TIPR_ESTADO', 'TIPR_RESPONSABLECORREO', 'TIPR_AVANCEMANUAL', 'TIPR_FECHAFINPLANORIGINAL', 'TIPR_REPROGRAMACIONES', 'TIPR_BENEFICIOMENSUAL', 'TIPR_MINUTOSTAREA', 'TIPR_VECESMES', 'TIPR_COSTODIRECTO', 'TIPR_COSTOMENSUAL', 'TIPR_OBLIGATORIO', 'TIPR_HORIZONTEMESES']);
        });
        Schema::table('TIC_SOLICITUDES_NOTAS', fn (Blueprint $t) => $t->dropColumn(['TISN_CODIGOPTI', 'TISN_AUTORNOMBRE', 'TISN_EVENTO']));
        Schema::table('TIC_SOLICITUDES', function (Blueprint $t) {
            $t->dropForeign(['TISO_RELACIONADO']);
            $t->dropForeign(['ACFI_ID']);
            $t->dropIndex(['TISO_ESTADO', 'TISO_VENCESOLUCION']);
            $t->dropIndex(['TISO_EMPRESA']);
            $t->dropColumn(['TISO_CODIGOPTI', 'TISO_ORIGEN', 'TISO_EMPRESA', 'TISO_LINEA', 'TISO_SOLICITANTENOMBRE', 'TISO_SOLICITANTECORREO', 'TISO_RESPONSABLECORREO', 'TISO_FECHAASIGNADO', 'TISO_REINCIDENTE', 'TISO_RELACIONADO', 'TISO_ALERTARESP', 'TISO_ALERTASLA', 'TISO_ALERTAPREVRESP', 'TISO_ALERTAPREVSLA', 'TISO_CLIENTE', 'TISO_NEGOCIO', 'TISO_TIPO', 'TISO_FECHAINICIO', 'TISO_HORAS', 'TISO_COSTOHORA', 'TISO_COSTO', 'TISO_REAPERTURAS', 'TISO_CAIDADESDE', 'TISO_CAIDAHASTA', 'ACFI_ID']);
        });
    }
};

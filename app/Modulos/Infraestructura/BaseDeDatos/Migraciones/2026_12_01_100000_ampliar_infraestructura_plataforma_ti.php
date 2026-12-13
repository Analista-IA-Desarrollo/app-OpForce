<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plataforma TI · fase 1 en Infraestructura (docs/modulos/plataforma-ti-especificacion.md §1.12-§1.14, D8, D9).
 * - INFRA_ESPECIFICACIONES gana los campos del inventario FOR-TI-004 (incluido TipoDisco, que el original no guardaba).
 * - ACTIVOS_FICHAS: EMPL_ID deja de ser obligatorio (equipos de Proservis, Affine, Misuper… que no son empleadores,
 *   D5; la compañía queda en INES_EMPRESATEXTO) y las observaciones pasan a 1000 caracteres.
 * - Tablas nuevas: hoja de vida (INFRA_HISTORIAL), mantenimientos preventivos (INFRA_MANTENIMIENTOS, D9) y sus
 *   archivos (actas, actas firmadas y fotos en el disco local, INFRA_MANT_ARCHIVOS; sin Drive, D11).
 * Las tablas estaban vacías en producción.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        DB::statement('ALTER TABLE "ACTIVOS_FICHAS" ALTER COLUMN "EMPL_ID" DROP NOT NULL');
        DB::statement('ALTER TABLE "ACTIVOS_FICHAS" ALTER COLUMN "ACFI_OBSERVACIONES" TYPE varchar(1000)');
        DB::statement('ALTER TABLE "INFRA_ESPECIFICACIONES" ALTER COLUMN "INES_RAMGB" TYPE numeric(6,1)');

        Schema::table('INFRA_ESPECIFICACIONES', function (Blueprint $t) {
            $falta = fn (string $c) => ! Schema::hasColumn('INFRA_ESPECIFICACIONES', $c);
            $falta('INES_CODIGOPTI') && $t->string('INES_CODIGOPTI', 12)->nullable()->unique()->comment('Código en la Plataforma TI (EQ-0001): los QR impresos apuntan a él');
            $falta('INES_EMPRESATEXTO') && $t->string('INES_EMPRESATEXTO', 80)->nullable()->comment('Compañía en texto (Proservis, Affine, Misuper… no son empleadores)');
            $falta('INES_CIUDAD') && $t->string('INES_CIUDAD', 60)->nullable();
            $falta('INES_PROCESO') && $t->string('INES_PROCESO', 80)->nullable();
            $falta('INES_CARGO') && $t->string('INES_CARGO', 100)->nullable();
            $falta('INES_USUARIONOMBRE') && $t->string('INES_USUARIONOMBRE', 150)->nullable()->comment('Usuario actual del equipo');
            $falta('INES_USUARIOANTERIOR') && $t->string('INES_USUARIOANTERIOR', 150)->nullable();
            $falta('INES_USUARIOCORREO') && $t->string('INES_USUARIOCORREO', 150)->nullable();
            $falta('INES_ETIQUETA') && $t->string('INES_ETIQUETA', 40)->nullable()->index()->comment('Placa');
            $falta('INES_ESTADOPTI') && $t->string('INES_ESTADOPTI', 15)->nullable()->comment('Activo | Inactivo | En reparación | De baja | Donación');
            $falta('INES_DISCOGB') && $t->decimal('INES_DISCOGB', 8, 1)->nullable();
            $falta('INES_TIPODISCO') && $t->string('INES_TIPODISCO', 10)->nullable()->comment('Sólido | Mecánico');
            $falta('INES_ANTIVIRUS') && $t->boolean('INES_ANTIVIRUS')->nullable();
            $falta('INES_OFFICE') && $t->string('INES_OFFICE', 60)->nullable();
            $falta('INES_CUENTA') && $t->string('INES_CUENTA', 150)->nullable()->comment('Sensible: cuenta registrada / licencia');
            $falta('INES_ANYDESK') && $t->string('INES_ANYDESK', 40)->nullable()->comment('Sensible');
            $falta('INES_CARGADORMODELO') && $t->string('INES_CARGADORMODELO', 60)->nullable();
            $falta('INES_CARGADORSERIAL') && $t->string('INES_CARGADORSERIAL', 60)->nullable();
            $falta('INES_FORMACOMPRA') && $t->string('INES_FORMACOMPRA', 20)->nullable()->comment('Leasing | De contado | Crédito | Alquilado | Donación');
            $falta('INES_PROVEEDORNOMBRE') && $t->string('INES_PROVEEDORNOMBRE', 150)->nullable();
            $falta('INES_FACTURA') && $t->string('INES_FACTURA', 40)->nullable();
            $falta('INES_INGRESOPOR') && $t->string('INES_INGRESOPOR', 150)->nullable();
            $falta('INES_FECHAINGRESO') && $t->date('INES_FECHAINGRESO')->nullable();
        });

        Schema::create('INFRA_HISTORIAL', function (Blueprint $t) {
            $t->increments('INHI_ID');
            $t->unsignedInteger('ACFI_ID');
            $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->cascadeOnDelete();
            $t->timestamp('INHI_FECHA');
            $t->unsignedBigInteger('USER_ID')->nullable();
            $t->string('INHI_AUTORNOMBRE', 150)->nullable();
            $t->string('INHI_TIPO', 15)->comment('Alta | Traspaso | Estado | Mantenimiento | Edición');
            $t->string('INHI_DETALLE', 500)->nullable();
            $t->string('INHI_CODIGOPTI', 12)->nullable()->unique();
            $this->setTraza($t, 'INHI');
            $t->index(['ACFI_ID', 'INHI_FECHA']);
        });
        $this->setComment('INFRA_HISTORIAL', 'INFRA_HISTORIAL: Hoja de vida de cada equipo de TI');

        Schema::create('INFRA_MANTENIMIENTOS', function (Blueprint $t) {
            $t->increments('INMA_ID');
            $t->string('INMA_CODIGOPTI', 12)->nullable()->unique();
            $t->unsignedInteger('ACFI_ID');
            $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->cascadeOnDelete();
            $t->unsignedInteger('EMPL_ID')->nullable();
            $t->string('INMA_EMPRESA', 80)->nullable();
            $t->date('INMA_PROGRAMADA');
            $t->unsignedSmallInteger('INMA_HORA')->nullable()->comment('Minutos desde las 00:00 (0..1439)');
            $t->date('INMA_HECHA')->nullable();
            $t->unsignedBigInteger('INMA_RESPONSABLE')->nullable()->comment('USERS.id');
            $t->string('INMA_RESPONSABLECORREO', 150)->nullable();
            $t->string('INMA_NOTAS', 800)->nullable();
            $t->unsignedSmallInteger('INMA_MINUTOS')->nullable()->comment('5..600');
            $t->decimal('INMA_COSTOHORA', 12, 2)->default(0);
            $t->decimal('INMA_COSTO', 14, 2)->default(0);
            $t->string('INMA_ACTAESTADO', 12)->nullable()->comment('vacío → Por revisar → Enviada → Firmada');
            $t->timestamp('INMA_ACTAENVIADA')->nullable();
            $t->jsonb('INMA_ACTADATOS')->nullable()->comment('{chk:{…}, obs, cg, datos:{…}}');
            $this->setTraza($t, 'INMA');
            $t->index(['ACFI_ID', 'INMA_HECHA']);
            $t->index('INMA_PROGRAMADA');
            $t->index('INMA_RESPONSABLE');
        });
        $this->setComment('INFRA_MANTENIMIENTOS', 'INFRA_MANTENIMIENTOS: Mantenimientos preventivos de equipos de TI (programados y hechos)');

        Schema::create('INFRA_MANT_ARCHIVOS', function (Blueprint $t) {
            $t->increments('INMR_ID');
            $t->unsignedInteger('INMA_ID');
            $t->foreign('INMA_ID')->references('INMA_ID')->on('INFRA_MANTENIMIENTOS')->cascadeOnDelete();
            $t->string('INMR_TIPO', 12)->comment('acta | acta-firmada | fotos');
            $t->string('INMR_ARCHIVO')->nullable()->comment('Ruta en el disco local: infraestructura/actas/{INMA_ID}/…');
            $t->string('INMR_ARCHIVONOMBRE')->nullable();
            $t->string('INMR_MIME', 100)->nullable();
            $t->unsignedInteger('INMR_TAMANO')->nullable();
            $t->string('INMR_URLEXTERNA', 500)->nullable()->comment('Enlace original (Drive) de lo importado');
            $t->string('INMR_DRIVEID', 80)->nullable()->comment('ID del archivo en Drive, solo para casarlo al importar');
            $t->boolean('INMR_VIGENTE')->default(true);
            $this->setTraza($t, 'INMR');
            $t->index(['INMA_ID', 'INMR_TIPO']);
        });
        $this->setComment('INFRA_MANT_ARCHIVOS', 'INFRA_MANT_ARCHIVOS: Actas FOR-TI-002, actas firmadas y fotos de cada mantenimiento');
    }

    public function down(): void
    {
        Schema::dropIfExists('INFRA_MANT_ARCHIVOS');
        Schema::dropIfExists('INFRA_MANTENIMIENTOS');
        Schema::dropIfExists('INFRA_HISTORIAL');
        Schema::table('INFRA_ESPECIFICACIONES', function (Blueprint $t) {
            $t->dropColumn(['INES_CODIGOPTI', 'INES_EMPRESATEXTO', 'INES_CIUDAD', 'INES_PROCESO', 'INES_CARGO', 'INES_USUARIONOMBRE', 'INES_USUARIOANTERIOR', 'INES_USUARIOCORREO',
                'INES_ETIQUETA', 'INES_ESTADOPTI', 'INES_DISCOGB', 'INES_TIPODISCO', 'INES_ANTIVIRUS', 'INES_OFFICE', 'INES_CUENTA', 'INES_ANYDESK', 'INES_CARGADORMODELO',
                'INES_CARGADORSERIAL', 'INES_FORMACOMPRA', 'INES_PROVEEDORNOMBRE', 'INES_FACTURA', 'INES_INGRESOPOR', 'INES_FECHAINGRESO']);
        });
        DB::statement('ALTER TABLE "INFRA_ESPECIFICACIONES" ALTER COLUMN "INES_RAMGB" TYPE smallint USING round("INES_RAMGB")::smallint');
        // EMPL_ID y ACFI_OBSERVACIONES de ACTIVOS_FICHAS no se devuelven: podría haber filas sin compañía o con textos largos.
    }
};

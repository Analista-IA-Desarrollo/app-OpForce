<?php

use App\Modulos\Mantenimiento\Backend\Servicios\BibliotecaServicio;
use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
| EcoGestion · Administrativa · Mantenimiento (núcleo).
|
| Un solo maestro de mantenimiento sobre el inventario de activos: los equipos son
| ACTIVOS_FICHAS, las órdenes son ORDENES_TRABAJOS y los repuestos MANTENIMIENTOS_INSUMOS.
| Aquí se agregan (solo columnas nullable o con valor por defecto, Activos sigue igual):
|  - el medidor del grupo/equipo, el padre (motor → embarcación), el tipo de la biblioteca,
|    la lectura actual y el estado operativo del equipo;
|  - el tipo, el plan, la lectura, la mano de obra y el cierre de la OT;
|  - el producto de inventario o del catálogo de compras del insumo.
| Y se crean las tablas MTTO_* (tipos y planes de la biblioteca, especificaciones,
| programación, lecturas de horómetro/odómetro y alias de los catálogos operativos),
| los permisos mantenimiento-ver/gestionar/admin, el rol «mantenimiento» y los grupos.
*/
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        $this->alterGrupos();

        Schema::create('MTTO_TIPOS', function (Blueprint $t) {
            $t->increments('MTTI_ID')->comment('Llave primaria.');
            $t->string('MTTI_CLAVE', 40)->unique()->comment('Clave estable del tipo en la biblioteca (p. ej. motor-fb-4t).');
            $t->string('MTTI_NOMBRE', 100)->comment('Nombre del tipo de equipo.');
            $t->string('MTTI_DESCRIPCION', 300)->nullable()->comment('Para qué sirve / ejemplos.');
            $t->unsignedInteger('ACGR_ID')->nullable()->comment('Grupo de activos sugerido.');
            $t->foreign('ACGR_ID')->references('ACGR_ID')->on('ACTIVOS_GRUPOS')->nullOnDelete();
            $t->string('MTTI_MEDIDOR', 10)->default('NINGUNO')->comment('HORAS | KM | NINGUNO');
            $t->string('MTTI_ICONO', 60)->default('fas fa-gear')->comment('Ícono Font Awesome 6.');
            $t->json('MTTI_CAMPOS')->nullable()->comment('Especificaciones a pedir: [{clave, etiqueta, tipo, opciones?}]');
            $t->string('MTTI_PREFIJO', 6)->default('EQ')->comment('Prefijo del código del equipo (EMB, MOT, BUS, GUA…).');
            $t->unsignedSmallInteger('MTTI_VIDAUTIL')->nullable()->comment('Vida útil típica en años.');
            $t->unsignedInteger('MTTI_VIDAUTILHORAS')->nullable()->comment('Vida útil típica en horas o km del medidor (opcional).');
            $t->unsignedSmallInteger('MTTI_ORDEN')->default(0);
            $t->boolean('MTTI_ACTIVO')->default(true);
            $this->setTraza($t, 'MTTI');
        });
        $this->setComment('MTTO_TIPOS', 'MTTO_TIPOS: Tipos de equipo de la biblioteca de mantenimiento');

        $this->alterFichas();

        Schema::create('MTTO_ESPECIFICACIONES', function (Blueprint $t) {
            $t->increments('MTES_ID');
            $t->unsignedInteger('ACFI_ID')->unique();
            $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->cascadeOnDelete();
            $t->string('MTES_PLACA', 20)->nullable();
            $t->string('MTES_MATRICULA', 40)->nullable();
            $t->string('MTES_MOTORMARCA', 60)->nullable();
            $t->string('MTES_MOTORMODELO', 60)->nullable();
            $t->string('MTES_MOTORSERIAL', 60)->nullable();
            $t->string('MTES_POTENCIA', 30)->nullable()->comment('HP / kW / kVA / BTU');
            $t->string('MTES_COMBUSTIBLE', 20)->nullable()->comment('GASOLINA | DIESEL | MEZCLA 2T | ELECTRICO | GAS | NA');
            $t->unsignedSmallInteger('MTES_ANIO')->nullable();
            $t->json('MTES_DATOS')->nullable()->comment('Resto de especificaciones del tipo (MTTI_CAMPOS).');
            $this->setTraza($t, 'MTES');
        });
        $this->setComment('MTTO_ESPECIFICACIONES', 'MTTO_ESPECIFICACIONES: Ficha técnica de los equipos de mantenimiento (1 a 1 con ACTIVOS_FICHAS)');

        Schema::create('MTTO_PLANES', function (Blueprint $t) {
            $t->increments('MTPL_ID');
            $t->unsignedInteger('MTTI_ID')->nullable()->comment('Lleno y ACFI_ID vacío = plantilla de la biblioteca.');
            $t->foreign('MTTI_ID')->references('MTTI_ID')->on('MTTO_TIPOS')->nullOnDelete();
            $t->unsignedInteger('ACFI_ID')->nullable()->comment('Lleno = rutina de ese equipo.');
            $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->cascadeOnDelete();
            $t->unsignedInteger('MTPL_ORIGENID')->nullable()->comment('Plantilla de la que salió la rutina del equipo.');
            $t->foreign('MTPL_ORIGENID')->references('MTPL_ID')->on('MTTO_PLANES')->nullOnDelete();
            $t->string('MTPL_CLAVE', 60)->nullable()->comment('Clave estable de la plantilla (la siembra no pisa ediciones).');
            $t->string('MTPL_NOMBRE', 150);
            $t->string('MTPL_DESCRIPCION', 500)->nullable();
            $t->string('MTPL_TIPO', 12)->default('PREVENTIVO')->comment('PREVENTIVO | INSPECCION | LEGAL');
            $t->decimal('MTPL_CADAHORAS', 10, 2)->nullable()->comment('Cada cuántas horas (null = no aplica).');
            $t->decimal('MTPL_CADAKM', 12, 2)->nullable()->comment('Cada cuántos km.');
            $t->unsignedInteger('MTPL_CADADIAS')->nullable()->comment('Cada cuántos días.');
            $t->decimal('MTPL_AVISOHORAS', 10, 2)->nullable()->comment('Antelación en horas para «Próximo».');
            $t->decimal('MTPL_AVISOKM', 12, 2)->nullable();
            $t->unsignedInteger('MTPL_AVISODIAS')->nullable();
            $t->json('MTPL_TAREAS')->nullable()->comment('[texto]');
            $t->json('MTPL_REPUESTOS')->nullable()->comment('[{descripcion, cantidad, unidad}]');
            $t->decimal('MTPL_DURACIONHORAS', 6, 2)->nullable();
            $t->decimal('MTPL_COSTOESTIMADO', 14, 2)->nullable();
            $t->string('MTPL_PRIORIDAD', 5)->default('MEDIA')->comment('ALTA | MEDIA | BAJA');
            $t->unsignedSmallInteger('MTPL_ORDEN')->default(0);
            $t->boolean('MTPL_ACTIVO')->default(true);
            $this->setTraza($t, 'MTPL');
            $t->index('ACFI_ID');
            $t->index(['MTTI_ID', 'ACFI_ID']);
            $t->index('MTPL_CLAVE');
        });
        $this->setComment('MTTO_PLANES', 'MTTO_PLANES: Rutinas de mantenimiento (plantillas de la biblioteca y planes de cada equipo)');

        Schema::create('MTTO_PROGRAMACION', function (Blueprint $t) {
            $t->increments('MTPR_ID');
            $t->unsignedInteger('ACFI_ID');
            $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->cascadeOnDelete();
            $t->unsignedInteger('MTPL_ID');
            $t->foreign('MTPL_ID')->references('MTPL_ID')->on('MTTO_PLANES')->cascadeOnDelete();
            $t->date('MTPR_ULTIMAFECHA')->nullable()->comment('Fecha del último mantenimiento de la rutina.');
            $t->decimal('MTPR_ULTIMALECTURA', 14, 2)->nullable()->comment('Lectura del medidor en el último mantenimiento.');
            $t->date('MTPR_PROXIMAFECHA')->nullable()->comment('Vencimiento (por días o estimado por el uso).');
            $t->decimal('MTPR_PROXIMALECTURA', 14, 2)->nullable();
            $t->boolean('MTPR_ESTIMADA')->default(false)->comment('La próxima fecha sale del promedio de uso diario.');
            $t->decimal('MTPR_FALTALECTURA', 14, 2)->nullable()->comment('Horas/km que faltan (negativo = pasado).');
            $t->integer('MTPR_FALTADIAS')->nullable()->comment('Días que faltan (negativo = vencido hace).');
            $t->string('MTPR_DISPARADOR', 5)->nullable()->comment('Criterio que manda: HORAS | KM | DIAS');
            $t->string('MTPR_ESTADO', 10)->default('SIN DATOS')->comment('AL DIA | PROXIMO | VENCIDO | SIN DATOS');
            $t->decimal('MTPR_PORCENTAJE', 7, 2)->nullable()->comment('Consumo del intervalo (0-100+).');
            $t->unsignedInteger('ORTR_ID')->nullable()->comment('OT preventiva abierta generada.');
            $t->foreign('ORTR_ID')->references('ORTR_ID')->on('ORDENES_TRABAJOS')->nullOnDelete();
            $t->timestamp('MTPR_CALCULADO')->nullable();
            $t->unique(['ACFI_ID', 'MTPL_ID']);
            $t->index('MTPR_ESTADO');
        });
        $this->setComment('MTTO_PROGRAMACION', 'MTTO_PROGRAMACION: Estado de cada rutina en cada equipo (al día, próximo, vencido)');

        Schema::create('MTTO_LECTURAS', function (Blueprint $t) {
            $t->bigIncrements('MTLE_ID');
            $t->unsignedInteger('ACFI_ID');
            $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->cascadeOnDelete();
            $t->timestamp('MTLE_FECHA');
            $t->decimal('MTLE_VALOR', 14, 2);
            $t->string('MTLE_UNIDAD', 5)->comment('HORAS | KM');
            $t->string('MTLE_ORIGEN', 15)->comment('FLUVIAL | TANQUEO | PREOPERACIONAL | APUNTAMIENTO | CHECKLIST | OT | MANUAL');
            $t->unsignedBigInteger('MTLE_ORIGENID')->nullable()->comment('Id del registro de origen (viaje, tanqueo, OT…).');
            $t->string('MTLE_ESTADO', 12)->default('VALIDA')->comment('VALIDA | ADVERTENCIA (retenida, salto raro) | DESCARTADA (retroceso)');
            $t->string('MTLE_NOTA', 300)->nullable();
            $this->setTraza($t, 'MTLE');
            $t->unique(['MTLE_ORIGEN', 'MTLE_ORIGENID', 'ACFI_ID']);
            $t->index(['ACFI_ID', 'MTLE_FECHA']);
        });
        $this->setComment('MTTO_LECTURAS', 'MTTO_LECTURAS: Lecturas de horómetro y odómetro de los equipos');

        Schema::create('MTTO_ALIAS', function (Blueprint $t) {
            $t->increments('MTAL_ID');
            $t->string('MTAL_ORIGEN', 15)->comment('EMBARCACION | VEHICULO | MONTACARGA | RECURSO | MUELLE');
            $t->string('MTAL_VALOR', 60)->comment('Código en el catálogo operativo.');
            $t->unsignedInteger('ACFI_ID');
            $t->foreign('ACFI_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->cascadeOnDelete();
            $this->setTraza($t, 'MTAL');
            $t->unique(['MTAL_ORIGEN', 'MTAL_VALOR']);
        });
        $this->setComment('MTTO_ALIAS', 'MTTO_ALIAS: Enlace de los catálogos operativos (embarcación, vehículo, montacargas…) con el equipo');

        $this->alterOrdenes();
        $this->alterInsumos();
        $this->grupos();
        $this->rolesYPermisos();
        $this->biblioteca();
    }

    protected function alterGrupos(): void
    {
        if (! Schema::hasColumn('ACTIVOS_GRUPOS', 'ACGR_MEDIDOR')) {
            Schema::table('ACTIVOS_GRUPOS', function (Blueprint $t) {
                $t->string('ACGR_MEDIDOR', 10)->default('NINGUNO')->comment('Medidor de uso de los equipos del grupo: HORAS | KM | NINGUNO');
            });
        }
    }

    protected function alterFichas(): void
    {
        Schema::table('ACTIVOS_FICHAS', function (Blueprint $t) {
            if (! Schema::hasColumn('ACTIVOS_FICHAS', 'ACFI_PADRE_ID')) {
                $t->unsignedInteger('ACFI_PADRE_ID')->nullable()->comment('Equipo al que pertenece (motor → embarcación).');
                $t->foreign('ACFI_PADRE_ID')->references('ACFI_ID')->on('ACTIVOS_FICHAS')->nullOnDelete();
            }
            if (! Schema::hasColumn('ACTIVOS_FICHAS', 'MTTI_ID')) {
                $t->unsignedInteger('MTTI_ID')->nullable()->comment('Tipo de equipo de la biblioteca de mantenimiento.');
                $t->foreign('MTTI_ID')->references('MTTI_ID')->on('MTTO_TIPOS')->nullOnDelete();
            }
            if (! Schema::hasColumn('ACTIVOS_FICHAS', 'ACFI_MEDIDOR')) {
                $t->string('ACFI_MEDIDOR', 10)->nullable()->comment('HORAS | KM | NINGUNO; vacío = el del tipo o el grupo.');
                $t->decimal('ACFI_LECTURAACTUAL', 14, 2)->nullable()->comment('Última lectura válida del horómetro/odómetro.');
                $t->timestamp('ACFI_FECHALECTURA')->nullable();
                $t->string('ACFI_ESTADOOPERATIVO', 20)->default('OPERATIVO')->comment('OPERATIVO | EN MANTENIMIENTO | FUERA DE SERVICIO');
            }
        });
    }

    protected function alterOrdenes(): void
    {
        DB::statement('ALTER TABLE "ORDENES_TRABAJOS" ALTER COLUMN "ORTR_FECHAEJECUCION" DROP NOT NULL');
        if (Schema::hasColumn('ORDENES_TRABAJOS', 'ORTR_TIPO')) {
            return;
        }
        Schema::table('ORDENES_TRABAJOS', function (Blueprint $t) {
            $t->string('ORTR_TIPO', 12)->default('CORRECTIVO')->comment('PREVENTIVO | CORRECTIVO | INSPECCION | LEGAL');
            $t->unsignedInteger('MTPL_ID')->nullable()->comment('Rutina de mantenimiento que originó la OT.');
            $t->foreign('MTPL_ID')->references('MTPL_ID')->on('MTTO_PLANES')->nullOnDelete();
            $t->decimal('ORTR_LECTURA', 14, 2)->nullable()->comment('Lectura del medidor al ejecutar.');
            $t->string('ORTR_ORIGEN', 16)->nullable()->comment('PLAN | INCIDENTE | INDISPONIBILIDAD | CHECKLIST | MANUAL');
            $t->unsignedBigInteger('ORTR_ORIGENID')->nullable()->comment('Id del registro de origen (MTPR_ID si es PLAN).');
            $t->string('ORTR_PRIORIDAD', 5)->default('MEDIA')->comment('ALTA | MEDIA | BAJA');
            $t->string('ORTR_TECNICO', 120)->nullable()->comment('Técnico o taller (texto).');
            $t->unsignedInteger('TERC_ID')->nullable()->comment('Técnico interno.');
            $t->foreign('TERC_ID')->references('TERC_ID')->on('TERCEROS')->nullOnDelete();
            $t->decimal('ORTR_COSTOMANOOBRA', 14, 2)->nullable();
            $t->decimal('ORTR_HORASPARADA', 8, 2)->nullable()->comment('Horas que el equipo estuvo parado.');
            $t->text('ORTR_FALLA')->nullable()->comment('Falla / causa encontrada.');
            $t->json('ORTR_CHECKLIST')->nullable()->comment('[{tarea, hecho}] tareas del plan.');
            $t->timestamp('ORTR_FECHACIERRE')->nullable()->comment('Mantenimiento ejecutado y cerrado.');
            $t->index(['ORTR_ORIGEN', 'ORTR_ORIGENID']);
            $t->index('ORTR_FECHACIERRE');
        });
    }

    protected function alterInsumos(): void
    {
        if (Schema::hasColumn('MANTENIMIENTOS_INSUMOS', 'PROD_ID')) {
            return;
        }
        Schema::table('MANTENIMIENTOS_INSUMOS', function (Blueprint $t) {
            $t->unsignedInteger('PROD_ID')->nullable()->comment('Producto de inventario.');
            $t->foreign('PROD_ID')->references('PROD_ID')->on('PRODUCTOS')->nullOnDelete();
            $t->unsignedInteger('CPRO_ID')->nullable()->comment('Producto del catálogo de compras.');
            $t->foreign('CPRO_ID')->references('CPRO_ID')->on('CMP_PRODUCTOS')->nullOnDelete();
        });
    }

    /** Grupos de activos de mantenimiento (no toca los existentes salvo el medidor). */
    protected function grupos(): void
    {
        $ahora = now();
        $siguiente = function () {
            $max = DB::table('ACTIVOS_GRUPOS')->pluck('ACGR_CODIGO')->filter(fn ($c) => ctype_digit((string) $c))->map(fn ($c) => (int) $c)->max() ?? 0;

            return str_pad((string) ($max + 1), 2, '0', STR_PAD_LEFT);
        };
        $grupos = [
            'EMBARCACIONES' => 'HORAS', 'MOTORES' => 'HORAS', 'VEHICULOS' => 'KM', 'MONTACARGAS' => 'HORAS',
            'MAQUINARIA AGRICOLA' => 'HORAS', 'HERRAMIENTA MENOR' => 'HORAS', 'INSTALACIONES' => 'NINGUNO',
        ];
        foreach ($grupos as $desc => $medidor) {
            $id = DB::table('ACTIVOS_GRUPOS')->whereRaw('UPPER("ACGR_DESCRIPCION") = ?', [$desc])->value('ACGR_ID');
            if (! $id) {
                DB::table('ACTIVOS_GRUPOS')->insert(['ACGR_CODIGO' => $siguiente(), 'ACGR_DESCRIPCION' => $desc, 'ACGR_MEDIDOR' => $medidor,
                    'ACGR_OBSERVACIONES' => 'Creado por Mantenimiento', 'ACGR_CREADOPOR' => 'SISTEMA', 'ACGR_FECHACREADO' => $ahora]);
            } else {
                DB::table('ACTIVOS_GRUPOS')->where('ACGR_ID', $id)->where('ACGR_MEDIDOR', 'NINGUNO')->update(['ACGR_MEDIDOR' => $medidor]);
            }
        }
        DB::table('ACTIVOS_GRUPOS')->where('ACGR_DESCRIPCION', 'MAQUINARIA AMARILLA')->where('ACGR_MEDIDOR', 'NINGUNO')->update(['ACGR_MEDIDOR' => 'HORAS']);

        // Equipos de cómputo: se respeta el grupo tecnológico de Infraestructura si ya existe.
        if (! DB::table('ACTIVOS_GRUPOS')->where('ACGR_TECNOLOGIA', true)->exists()) {
            $id = DB::table('ACTIVOS_GRUPOS')->where('ACGR_CODIGO', 'TI')->value('ACGR_ID')
                ?? DB::table('ACTIVOS_GRUPOS')->whereRaw('UPPER("ACGR_DESCRIPCION") = ?', ['EQUIPOS DE COMPUTO'])->value('ACGR_ID');
            if ($id) {
                DB::table('ACTIVOS_GRUPOS')->where('ACGR_ID', $id)->update(['ACGR_TECNOLOGIA' => true]);
            } else {
                DB::table('ACTIVOS_GRUPOS')->insert(['ACGR_CODIGO' => 'TI', 'ACGR_DESCRIPCION' => 'EQUIPOS DE COMPUTO', 'ACGR_TECNOLOGIA' => true,
                    'ACGR_MEDIDOR' => 'NINGUNO', 'ACGR_OBSERVACIONES' => 'Creado por Mantenimiento', 'ACGR_CREADOPOR' => 'SISTEMA', 'ACGR_FECHACREADO' => $ahora]);
            }
        }
    }

    protected function rolesYPermisos(): void
    {
        if (! DB::table('roles')->where('name', 'mantenimiento')->exists()) {
            DB::table('roles')->insert(['name' => 'mantenimiento', 'display_name' => 'Mantenimiento', 'description' => 'Mantenimiento de equipos',
                'guard_name' => 'web', 'ROLE_CREADOPOR' => 'SYSTEM', 'ROLE_FECHACREADO' => now()]);
        }
        $todos = ['mantenimiento-ver', 'mantenimiento-gestionar', 'mantenimiento-admin'];
        $this->crearPermisos([
            'mantenimiento-ver' => 'Mantenimiento: ver equipos, planes, órdenes y reportes',
            'mantenimiento-gestionar' => 'Mantenimiento: registrar equipos, planes, órdenes y lecturas',
            'mantenimiento-admin' => 'Mantenimiento: biblioteca de planes y ajustes',
        ], [
            'owner' => $todos,
            'admin' => $todos,
            'mantenimiento' => ['mantenimiento-ver', 'mantenimiento-gestionar'],
            'coordfluvial' => ['mantenimiento-ver'],
            'superfluvial' => ['mantenimiento-ver'],
            'coordagricola' => ['mantenimiento-ver'],
            'superagricola' => ['mantenimiento-ver'],
            'ti-admin' => ['mantenimiento-ver'],
            'ti-equipo' => ['mantenimiento-ver'],
        ]);
    }

    /** Siembra la biblioteca de planes (idempotente; no pisa ediciones). */
    protected function biblioteca(): void
    {
        try {
            $clase = BibliotecaServicio::class;
            if (class_exists($clase)) {
                $r = app($clase)->sembrar();
                echo PHP_EOL.'      Biblioteca de mantenimiento: '.json_encode($r).PHP_EOL;
            }
        } catch (Throwable $e) {
            echo PHP_EOL.'      Biblioteca no sembrada (ejecute php artisan mantenimiento:biblioteca): '.$e->getMessage().PHP_EOL;
        }
    }

    public function down(): void
    {
        Schema::table('MANTENIMIENTOS_INSUMOS', function (Blueprint $t) {
            $t->dropForeign(['PROD_ID']);
            $t->dropForeign(['CPRO_ID']);
            $t->dropColumn(['PROD_ID', 'CPRO_ID']);
        });
        Schema::table('ORDENES_TRABAJOS', function (Blueprint $t) {
            $t->dropForeign(['MTPL_ID']);
            $t->dropForeign(['TERC_ID']);
            $t->dropIndex(['ORTR_ORIGEN', 'ORTR_ORIGENID']);
            $t->dropIndex(['ORTR_FECHACIERRE']);
            $t->dropColumn(['ORTR_TIPO', 'MTPL_ID', 'ORTR_LECTURA', 'ORTR_ORIGEN', 'ORTR_ORIGENID', 'ORTR_PRIORIDAD', 'ORTR_TECNICO', 'TERC_ID',
                'ORTR_COSTOMANOOBRA', 'ORTR_HORASPARADA', 'ORTR_FALLA', 'ORTR_CHECKLIST', 'ORTR_FECHACIERRE']);
        });
        Schema::dropIfExists('MTTO_ALIAS');
        Schema::dropIfExists('MTTO_LECTURAS');
        Schema::dropIfExists('MTTO_PROGRAMACION');
        Schema::dropIfExists('MTTO_ESPECIFICACIONES');
        Schema::table('ACTIVOS_FICHAS', function (Blueprint $t) {
            $t->dropForeign(['ACFI_PADRE_ID']);
            $t->dropForeign(['MTTI_ID']);
            $t->dropColumn(['ACFI_PADRE_ID', 'MTTI_ID', 'ACFI_MEDIDOR', 'ACFI_LECTURAACTUAL', 'ACFI_FECHALECTURA', 'ACFI_ESTADOOPERATIVO']);
        });
        Schema::dropIfExists('MTTO_PLANES');
        Schema::dropIfExists('MTTO_TIPOS');
        Schema::table('ACTIVOS_GRUPOS', fn (Blueprint $t) => $t->dropColumn('ACGR_MEDIDOR'));
        // ORTR_FECHAEJECUCION queda nullable: volverla obligatoria podría fallar con OT abiertas.
    }
};

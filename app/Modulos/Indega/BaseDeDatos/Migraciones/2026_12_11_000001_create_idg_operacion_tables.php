<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * INDEGA · un día completo de operación (tablero «Indega completo», decisión del 11 de diciembre de 2026).
 *
 * Lo que ya existía se reutiliza: marbetes, familias, personal, Cargue T2 (los andenes son las puertas),
 * prioridad de camión, bitácora, jornadas, bodegas y acceso por bodega. Esta migración agrega solo lo nuevo:
 *
 *   IDG_MARBETES (+ columnas)   kits (tipo, cuántos) y muestra de auditoría
 *   IDG_JORNADAS (+ JORN_PLAN)  planeación de capacidad guardada al iniciar (planeado vs real)
 *   IDG_CITAS                   citas de muelle y visitas del camión (patio → puerta → salida → regreso)
 *   IDG_PORTERIA                lecturas de placa de la cámara de portería (entrada / salida)
 *   IDG_BLOQUEOS                SKU, marbete o camión detenidos por calidad, retiro o problema comercial
 *   IDG_AUDITORIAS              revisión de una muestra de pallets antes de cargar
 *   IDG_MANIFIESTOS (+ PALLETS) remisión / manifiesto por camión con su cargue pallet por pallet y cross-dock
 *   IDG_DEVOLUCIONES            lo que vuelve en el camión, por cliente, SKU y motivo
 *   IDG_ENVASES                 movimientos de envases retornables (salida, retorno, ajuste) → saldo
 *   IDG_TARIFAS, IDG_PREFACTURAS facturación logística por servicio y cliente
 *   IDG_EQUIPOS (+ USOS)        montacargas, baterías, celulares y escáneres de la bodega y quién los usa;
 *                               el mantenimiento sigue en el módulo Mantenimiento (enlace por ACFI_ID)
 *
 * Fuera por ahora (misma decisión): inventario por ubicación, lote y vencimiento, y escaneo por código.
 */
return new class extends Migration
{
    use MigrationTrait;

    public function up(): void
    {
        Schema::table('IDG_MARBETES', function (Blueprint $t) {
            $t->string('MARB_TIPO', 10)->default('normal')->comment('normal | kit');
            $t->string('MARB_KITTIPO', 40)->nullable()->comment('Id del tipo de kit (BODE_CONFIG.kitTipos).');
            $t->unsignedInteger('MARB_KITS')->nullable()->comment('Cuántos kits trae el marbete.');
            $t->boolean('MARB_AUDITAR')->default(false)->comment('Quedó en la muestra de auditoría al terminar.');
        });

        Schema::table('IDG_JORNADAS', function (Blueprint $t) {
            $t->jsonb('JORN_PLAN')->nullable()->comment('Planeación de capacidad al iniciar: gente necesaria por familia y disponible.');
        });

        Schema::create('IDG_CITAS', function (Blueprint $t) {
            $t->increments('CITA_ID');
            $t->unsignedInteger('BODE_ID');
            $t->date('CITA_FECHA');
            $t->string('CITA_PUERTA', 60)->nullable()->comment('Andén del Cargue T2.');
            $t->timestamp('CITA_INICIO')->nullable()->comment('Hora pactada de llegada a puerta.');
            $t->timestamp('CITA_FIN')->nullable()->comment('Hora pactada de salida.');
            $t->string('CITA_CAMION', 80)->nullable()->comment('Clave del camión (cam:… o ruta:…), la misma de la prioridad.');
            $t->string('CITA_ETIQUETA', 80)->nullable();
            $t->string('CITA_RUTA', 80)->nullable();
            $t->string('CITA_PLACA', 12)->nullable();
            $t->string('CITA_TRANSPORTADOR', 120)->nullable();
            $t->string('CITA_ESTADO', 12)->default('programada')->comment('programada|confirmada|en_patio|en_puerta|despachado|regreso|cancelada|no_llego');
            $t->boolean('CITA_SINCITA')->default(false)->comment('El camión llegó sin cita (visita creada por portería).');
            $t->timestamp('CITA_LLEGADAAT', 3)->nullable();
            $t->timestamp('CITA_PUERTAAT', 3)->nullable();
            $t->timestamp('CITA_SALIDAAT', 3)->nullable();
            $t->timestamp('CITA_REGRESOAT', 3)->nullable();
            $t->string('CITA_NOTA', 300)->nullable();
            $this->setTraza($t, 'CITA');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->index(['BODE_ID', 'CITA_FECHA']);
            $t->index(['BODE_ID', 'CITA_PLACA']);
        });
        $this->setComment('IDG_CITAS', 'IDG_CITAS: citas de muelle y visitas de cada camión (patio, puerta, salida y regreso)');

        Schema::create('IDG_PORTERIA', function (Blueprint $t) {
            $t->bigIncrements('PORT_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('PORT_PLACA', 12);
            $t->string('PORT_PLACAORIGINAL', 20)->nullable()->comment('Lo que leyó la cámara, antes de corregir.');
            $t->string('PORT_SENTIDO', 8)->comment('entrada | salida');
            $t->timestamp('PORT_FECHA', 3);
            $t->string('PORT_CAMARA', 60)->nullable();
            $t->decimal('PORT_CONFIANZA', 5, 2)->nullable()->comment('0 a 100.');
            $t->string('PORT_FOTO', 300)->nullable();
            $t->unsignedInteger('CITA_ID')->nullable();
            $t->string('PORT_ESTADO', 12)->default('emparejado')->comment('emparejado | excepcion | corregido | descartado');
            $t->string('PORT_MOTIVO', 200)->nullable()->comment('Por qué quedó como excepción.');
            $t->string('PORT_CORREGIDOPOR', 150)->nullable();
            $t->timestamp('PORT_CORREGIDOAT', 3)->nullable();
            $this->setTraza($t, 'PORT');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('CITA_ID')->references('CITA_ID')->on('IDG_CITAS')->nullOnDelete();
            $t->index(['BODE_ID', 'PORT_FECHA']);
        });
        $this->setComment('IDG_PORTERIA', 'IDG_PORTERIA: lecturas de placa de la cámara de portería (Ley 1581 de 2012: datos de videovigilancia)');

        Schema::create('IDG_BLOQUEOS', function (Blueprint $t) {
            $t->increments('BLOQ_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('BLOQ_TIPO', 8)->comment('sku | marbete | camion');
            $t->string('BLOQ_VALOR', 80)->comment('SKU normalizado, MARB_ID o clave del camión.');
            $t->string('BLOQ_ETIQUETA', 150)->nullable();
            $t->string('BLOQ_CATEGORIA', 12)->default('calidad')->comment('calidad | retiro | comercial | otro');
            $t->string('BLOQ_MOTIVO', 300);
            $t->timestamp('BLOQ_DESDE', 3);
            $t->timestamp('BLOQ_HASTA', 3)->nullable()->comment('null = sigue bloqueado.');
            $t->string('BLOQ_POR', 150)->nullable();
            $t->string('BLOQ_LEVANTADOPOR', 150)->nullable();
            $t->string('BLOQ_NOTALEVANTE', 300)->nullable();
            $this->setTraza($t, 'BLOQ');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->index(['BODE_ID', 'BLOQ_HASTA']);
        });
        $this->setComment('IDG_BLOQUEOS', 'IDG_BLOQUEOS: SKU, marbetes y camiones detenidos (no se arman ni se despachan)');

        Schema::create('IDG_AUDITORIAS', function (Blueprint $t) {
            $t->increments('AUDI_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('MARB_ID');
            $t->unsignedInteger('PERS_ID')->nullable()->comment('Armador que armó el pallet.');
            $t->unsignedInteger('AUDI_AUDITOR')->nullable()->comment('Supervisor (IDG_PERSONAL) que auditó.');
            $t->string('AUDI_AUDITORNOMBRE', 150)->nullable();
            $t->string('AUDI_RESULTADO', 6)->comment('ok | error');
            $t->jsonb('AUDI_ERRORES')->nullable()->comment('[{tipo: faltante|sobrante|cambiado|mal_estibado, sku, cantidad, nota}]');
            $t->string('AUDI_NOTA', 300)->nullable();
            $t->timestamp('AUDI_FECHA', 3);
            $t->timestamp('AUDI_CORREGIDOAT', 3)->nullable();
            $t->string('AUDI_CORREGIDOPOR', 150)->nullable();
            $this->setTraza($t, 'AUDI');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('MARB_ID')->references('MARB_ID')->on('IDG_MARBETES');
            $t->index(['BODE_ID', 'AUDI_FECHA']);
            $t->index('MARB_ID');
        });
        $this->setComment('IDG_AUDITORIAS', 'IDG_AUDITORIAS: auditoría de una muestra de pallets armados antes de cargar');

        Schema::create('IDG_MANIFIESTOS', function (Blueprint $t) {
            $t->increments('MANI_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('MANI_NUMERO')->comment('Consecutivo por bodega.');
            $t->string('MANI_CAMION', 80)->comment('Clave del camión.');
            $t->string('MANI_ETIQUETA', 80)->nullable();
            $t->string('MANI_PLACA', 12)->nullable();
            $t->string('MANI_RUTA', 80)->nullable();
            $t->string('MANI_RUTANOMBRE', 60)->nullable();
            $t->string('MANI_PUERTA', 60)->nullable();
            $t->unsignedInteger('CITA_ID')->nullable();
            $t->string('MANI_ESTADO', 10)->default('generado')->comment('generado | cargando | cerrado | anulado');
            $t->boolean('MANI_PARCIAL')->default(false);
            $t->string('MANI_PARCIALPOR', 150)->nullable();
            $t->string('MANI_PARCIALMOTIVO', 300)->nullable();
            $t->string('MANI_SELLOS', 200)->nullable();
            $t->string('MANI_CONDUCTOR', 150)->nullable();
            $t->timestamp('MANI_FIRMADOAT', 3)->nullable();
            $t->timestamp('MANI_CARGUEINICIO', 3)->nullable();
            $t->timestamp('MANI_CARGUEFIN', 3)->nullable();
            $t->string('MANI_NOTA', 300)->nullable();
            $this->setTraza($t, 'MANI');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('CITA_ID')->references('CITA_ID')->on('IDG_CITAS')->nullOnDelete();
            $t->unique(['BODE_ID', 'MANI_NUMERO']);
            $t->index(['BODE_ID', 'MANI_CAMION']);
        });
        $this->setComment('IDG_MANIFIESTOS', 'IDG_MANIFIESTOS: remisión / manifiesto de cada camión (consecutivo por bodega)');

        Schema::create('IDG_MANIFIESTOS_PALLETS', function (Blueprint $t) {
            $t->increments('MAPA_ID');
            $t->unsignedInteger('MANI_ID');
            $t->unsignedInteger('MARB_ID')->nullable();
            $t->string('MAPA_ORIGEN', 10)->default('marbete')->comment('marbete | crossdock');
            $t->string('MAPA_DESCRIPCION', 200)->nullable();
            $t->string('MAPA_CLIENTE', 150)->nullable();
            $t->unsignedInteger('MAPA_UNIDADES')->default(0);
            $t->unsignedSmallInteger('MAPA_ORDEN')->default(0)->comment('Orden de cargue: lo último que se entrega va primero.');
            $t->timestamp('MAPA_CARGADOAT', 3)->nullable();
            $t->string('MAPA_CARGADOPOR', 150)->nullable();
            $this->setTraza($t, 'MAPA');
            $t->foreign('MANI_ID')->references('MANI_ID')->on('IDG_MANIFIESTOS')->cascadeOnDelete();
            $t->foreign('MARB_ID')->references('MARB_ID')->on('IDG_MARBETES')->nullOnDelete();
            $t->index(['MANI_ID', 'MAPA_ORDEN']);
        });
        $this->setComment('IDG_MANIFIESTOS_PALLETS', 'IDG_MANIFIESTOS_PALLETS: pallets de cada manifiesto y su cargue (incluye cross-dock)');

        Schema::create('IDG_DEVOLUCIONES', function (Blueprint $t) {
            $t->increments('DEVO_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('CITA_ID')->nullable();
            $t->unsignedInteger('MANI_ID')->nullable();
            $t->unsignedInteger('MARB_ID')->nullable()->comment('Si es error de despacho: el marbete que salió mal.');
            $t->unsignedInteger('PERS_ID')->nullable()->comment('Armador del marbete (cuenta en su calidad).');
            $t->string('DEVO_RUTA', 80)->nullable();
            $t->string('DEVO_CAMION', 80)->nullable();
            $t->string('DEVO_CLIENTE', 150)->nullable();
            $t->string('DEVO_SKU', 40);
            $t->string('DEVO_DESCRIPCION', 200)->nullable();
            $t->unsignedInteger('DEVO_CANTIDAD');
            $t->string('DEVO_MOTIVO', 16)->comment('rechazo | danado | vencido | error_despacho');
            $t->string('DEVO_CLASIFICACION', 12)->nullable()->comment('apto | danado | vencido | destruccion');
            $t->string('DEVO_CLASIFICADOPOR', 150)->nullable();
            $t->timestamp('DEVO_CLASIFICADOAT', 3)->nullable();
            $t->timestamp('DEVO_REPORTADOAT', 3)->nullable()->comment('Reportada al cliente / SAP (nota crédito).');
            $t->timestamp('DEVO_FECHA', 3);
            $t->string('DEVO_NOTA', 300)->nullable();
            $this->setTraza($t, 'DEVO');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('CITA_ID')->references('CITA_ID')->on('IDG_CITAS')->nullOnDelete();
            $t->foreign('MANI_ID')->references('MANI_ID')->on('IDG_MANIFIESTOS')->nullOnDelete();
            $t->foreign('MARB_ID')->references('MARB_ID')->on('IDG_MARBETES')->nullOnDelete();
            $t->index(['BODE_ID', 'DEVO_FECHA']);
        });
        $this->setComment('IDG_DEVOLUCIONES', 'IDG_DEVOLUCIONES: devoluciones que vuelven en el camión (sin inventario: se registran, no se reubican)');

        Schema::create('IDG_ENVASES', function (Blueprint $t) {
            $t->bigIncrements('ENVA_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('ENVA_MOVIMIENTO', 8)->comment('salida | retorno | ajuste');
            $t->string('ENVA_ENVASE', 40)->comment('Id del tipo de envase (BODE_CONFIG.envaseTipos).');
            $t->string('ENVA_CLIENTE', 150)->nullable();
            $t->string('ENVA_RUTA', 80)->nullable();
            $t->integer('ENVA_CANTIDAD')->comment('Positivo; el ajuste puede ser negativo.');
            $t->unsignedInteger('MANI_ID')->nullable();
            $t->unsignedInteger('CITA_ID')->nullable();
            $t->timestamp('ENVA_FECHA', 3);
            $t->string('ENVA_NOTA', 300)->nullable();
            $t->string('ENVA_POR', 150)->nullable();
            $this->setTraza($t, 'ENVA');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('MANI_ID')->references('MANI_ID')->on('IDG_MANIFIESTOS')->nullOnDelete();
            $t->foreign('CITA_ID')->references('CITA_ID')->on('IDG_CITAS')->nullOnDelete();
            $t->index(['BODE_ID', 'ENVA_RUTA', 'ENVA_CLIENTE']);
        });
        $this->setComment('IDG_ENVASES', 'IDG_ENVASES: canastas, botellas retornables y estibas que salen y vuelven (saldo = salió − volvió)');

        Schema::create('IDG_TARIFAS', function (Blueprint $t) {
            $t->increments('IDTA_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('CLIE_ID')->nullable()->comment('Cliente de OpForce (CLIENTES).');
            $t->string('IDTA_CLIENTE', 150)->comment('Nombre del cliente (de CLIENTES o escrito).');
            $t->string('IDTA_SERVICIO', 12)->comment('caja | pallet | kit | cargue | hora_extra');
            $t->decimal('IDTA_VALOR', 14, 2);
            $t->date('IDTA_DESDE');
            $t->date('IDTA_HASTA')->nullable();
            $t->string('IDTA_NOTA', 200)->nullable();
            $this->setTraza($t, 'IDTA');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('CLIE_ID')->references('CLIE_ID')->on('CLIENTES')->nullOnDelete();
            $t->index(['BODE_ID', 'IDTA_SERVICIO']);
        });
        $this->setComment('IDG_TARIFAS', 'IDG_TARIFAS: tarifa de cada servicio logístico por cliente, con vigencia');

        Schema::create('IDG_PREFACTURAS', function (Blueprint $t) {
            $t->increments('IDPF_ID');
            $t->unsignedInteger('BODE_ID');
            $t->unsignedInteger('IDPF_NUMERO')->comment('Consecutivo por bodega.');
            $t->unsignedInteger('CLIE_ID')->nullable();
            $t->string('IDPF_CLIENTE', 150);
            $t->date('IDPF_DESDE');
            $t->date('IDPF_HASTA');
            $t->jsonb('IDPF_DETALLE')->comment('Líneas: [{servicio, cantidad, tarifa, valor, base}].');
            $t->jsonb('IDPF_AJUSTES')->nullable()->comment('[{valor, motivo, por, at}]');
            $t->decimal('IDPF_SUBTOTAL', 16, 2)->default(0);
            $t->decimal('IDPF_TOTAL', 16, 2)->default(0);
            $t->decimal('IDPF_COSTO', 16, 2)->nullable()->comment('Costo de mano de obra del periodo (motor de análisis).');
            $t->string('IDPF_ESTADO', 10)->default('borrador')->comment('borrador | aprobada | exportada | anulada');
            $t->string('IDPF_APROBADAPOR', 150)->nullable();
            $t->timestamp('IDPF_APROBADAAT', 3)->nullable();
            $this->setTraza($t, 'IDPF');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
            $t->foreign('CLIE_ID')->references('CLIE_ID')->on('CLIENTES')->nullOnDelete();
            $t->unique(['BODE_ID', 'IDPF_NUMERO']);
        });
        $this->setComment('IDG_PREFACTURAS', 'IDG_PREFACTURAS: prefacturas logísticas por cliente y periodo');

        Schema::create('IDG_EQUIPOS', function (Blueprint $t) {
            $t->increments('EQUI_ID');
            $t->unsignedInteger('BODE_ID');
            $t->string('EQUI_CODIGO', 40);
            $t->string('EQUI_NOMBRE', 120)->nullable();
            $t->string('EQUI_TIPO', 12)->comment('montacargas | bateria | celular | escaner | otro');
            $t->unsignedInteger('ACFI_ID')->nullable()->comment('Equipo del módulo Mantenimiento (ACTIVOS_FICHAS): su plan y su estado viven allá.');
            $t->boolean('EQUI_ACTIVO')->default(true);
            $this->setTraza($t, 'EQUI');
            $t->foreign('BODE_ID')->references('BODE_ID')->on('IDG_BODEGAS');
        });
        DB::statement('CREATE UNIQUE INDEX idg_equipos_codigo_unico ON "IDG_EQUIPOS" ("BODE_ID", "EQUI_CODIGO") WHERE "EQUI_FECHAELIMINADO" IS NULL');
        $this->setComment('IDG_EQUIPOS', 'IDG_EQUIPOS: equipos de la bodega (montacargas, baterías, celulares, escáneres)');

        Schema::create('IDG_EQUIPOS_USOS', function (Blueprint $t) {
            $t->increments('EQUS_ID');
            $t->unsignedInteger('EQUI_ID');
            $t->unsignedInteger('PERS_ID')->nullable();
            $t->timestamp('EQUS_INICIO', 3);
            $t->timestamp('EQUS_FIN', 3)->nullable();
            $t->decimal('EQUS_HOROMETROINICIO', 12, 1)->nullable();
            $t->decimal('EQUS_HOROMETROFIN', 12, 1)->nullable();
            $t->decimal('EQUS_HORAS', 8, 2)->nullable()->comment('Horas de uso del turno.');
            $t->string('EQUS_FALLA', 300)->nullable();
            $t->timestamp('EQUS_FALLAAT', 3)->nullable();
            $t->unsignedInteger('EQUS_OT')->nullable()->comment('Orden de trabajo creada en Mantenimiento por la falla.');
            $t->string('EQUS_ASIGNADOPOR', 150)->nullable();
            $this->setTraza($t, 'EQUS');
            $t->foreign('EQUI_ID')->references('EQUI_ID')->on('IDG_EQUIPOS');
            $t->foreign('PERS_ID')->references('PERS_ID')->on('IDG_PERSONAL')->nullOnDelete();
            $t->index(['EQUI_ID', 'EQUS_FIN']);
        });
        $this->setComment('IDG_EQUIPOS_USOS', 'IDG_EQUIPOS_USOS: quién usa cada equipo en el turno, horas de uso y fallas');

        $this->crearPermisos([
            'indega-bloquear' => 'INDEGA: bloquear y desbloquear SKU, marbetes y camiones (calidad)',
            'indega-facturar' => 'INDEGA: tarifas y prefacturas de la facturación logística',
        ], [
            'owner' => ['indega-bloquear', 'indega-facturar'],
            'admin' => ['indega-bloquear', 'indega-facturar'],
            'superlogistico' => ['indega-bloquear'],
            'coordlogistico' => ['indega-bloquear'],
        ]);
    }

    public function down(): void
    {
        foreach (['IDG_EQUIPOS_USOS', 'IDG_EQUIPOS', 'IDG_PREFACTURAS', 'IDG_TARIFAS', 'IDG_ENVASES', 'IDG_DEVOLUCIONES', 'IDG_MANIFIESTOS_PALLETS',
            'IDG_MANIFIESTOS', 'IDG_AUDITORIAS', 'IDG_BLOQUEOS', 'IDG_PORTERIA', 'IDG_CITAS'] as $tabla) {
            Schema::dropIfExists($tabla);
        }
        Schema::table('IDG_JORNADAS', fn (Blueprint $t) => $t->dropColumn('JORN_PLAN'));
        Schema::table('IDG_MARBETES', fn (Blueprint $t) => $t->dropColumn(['MARB_TIPO', 'MARB_KITTIPO', 'MARB_KITS', 'MARB_AUDITAR']));

        $ids = DB::table('permissions')->whereIn('name', ['indega-bloquear', 'indega-facturar'])->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
    }
};

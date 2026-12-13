<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * EcoGestion · Módulo de Compras (unifica la plataforma "Sistemas-Compras").
 *
 * Flujo: el solicitante pide productos para su centro de trabajo → el analista
 * arma órdenes de compra por proveedor (con cuadro comparativo de precios) →
 * hace seguimiento ítem por ítem y lo cierra con la factura o una nota → la
 * solicitud se completa y pasa al historial. Todo multiempresa (EMPLEADORES).
 *
 * Los proveedores son los de la plataforma (PROVEEDORES) y las empresas son
 * los EMPLEADORES, así los datos quedan unificados con el resto del ecosistema.
 */
class CreateComprasTables extends Migration
{
    use MigrationTrait;

    public function up()
    {
        Schema::create('CMP_CONFIGURACION', function (Blueprint $t) {
            $t->increments('CONF_ID');
            $t->unsignedBigInteger('EMPL_ID')->nullable()->comment('Empresa (EMPLEADORES). NULL = valor por defecto para todas.');
            $t->boolean('CONF_VENTANA_ACTIVA')->default(true)->comment('Si es falso se puede pedir todo el mes.');
            $t->unsignedSmallInteger('CONF_DIA_INICIO')->default(8);
            $t->unsignedSmallInteger('CONF_DIA_FIN')->default(21);
            $t->boolean('CONF_ABIERTA_EXTRA')->default(false)->comment('Apertura extraordinaria aunque la ventana esté cerrada.');
            $t->string('CONF_MENSAJE', 200)->nullable();
            $t->string('CONF_CORREOS', 1000)->nullable()->comment('Correos de analistas que reciben las nuevas solicitudes (separados por coma).');
            $this->setTraza($t, 'CONF');
        });
        $this->setComment('CMP_CONFIGURACION', 'CMP_CONFIGURACION: Ventana de solicitudes y correos del módulo de compras por empresa');

        Schema::create('CMP_CENTROS', function (Blueprint $t) {
            $t->increments('CENT_ID');
            $t->unsignedBigInteger('EMPL_ID')->nullable();
            $t->unsignedBigInteger('USER_ID')->nullable()->comment('Usuario solicitante (si ya existe en la plataforma).');
            $t->string('CENT_EMAIL')->nullable();
            $t->string('CENT_CEDULA', 30)->nullable();
            $t->string('CENT_NOMBRE')->nullable();
            $t->string('CENT_CENTROTRABAJO', 150);
            $t->string('CENT_CLIENTE', 100)->nullable();
            $t->string('CENT_CONTRATO', 100)->nullable();
            $t->string('CENT_UNIDADNEGOCIO', 100)->nullable();
            $t->string('CENT_PROYECTO', 100)->nullable();
            $t->string('CENT_SUCURSAL', 100)->nullable();
            $this->setTraza($t, 'CENT');
            $t->index(['EMPL_ID', 'USER_ID']);
        });
        $this->setComment('CMP_CENTROS', 'CMP_CENTROS: Centros de trabajo de cada solicitante con sus datos SAP (cliente, contrato, UN, proyecto, sucursal)');

        Schema::create('CMP_PRODUCTOS', function (Blueprint $t) {
            $t->increments('CPRO_ID');
            $t->unsignedBigInteger('EMPL_ID')->nullable();
            $t->string('CPRO_CODIGO', 50);
            $t->string('CPRO_DESCRIPCION', 300);
            $t->string('CPRO_GRUPO', 100)->nullable();
            $t->string('CPRO_UNIDAD', 30)->nullable();
            $t->decimal('CPRO_PRECIO', 16, 2)->default(0);
            $t->string('CPRO_CUENTAMAYOR', 30)->nullable();
            $t->string('CPRO_NOMBRECUENTAMAYOR', 150)->nullable();
            $t->string('CPRO_INDICADORIMPUESTOS', 20)->default('IVAD05');
            $t->integer('CPRO_STOCKMIN')->nullable();
            $t->integer('CPRO_STOCKMAX')->nullable();
            $t->string('CPRO_IMAGEN')->nullable()->comment('Ruta de la foto de referencia (disco public).');
            $t->boolean('CPRO_ACTIVO')->default(true);
            $this->setTraza($t, 'CPRO');
            $t->index(['EMPL_ID', 'CPRO_CODIGO']);
        });
        $this->setComment('CMP_PRODUCTOS', 'CMP_PRODUCTOS: Catálogo de productos que se pueden solicitar');

        Schema::create('CMP_PRECIOS', function (Blueprint $t) {
            $t->increments('CPRE_ID');
            $t->unsignedInteger('CPRO_ID');
            $t->foreign('CPRO_ID')->references('CPRO_ID')->on('CMP_PRODUCTOS')->cascadeOnDelete();
            $t->unsignedBigInteger('PROV_ID')->nullable()->comment('Proveedor de la plataforma, si está identificado.');
            $t->string('CPRE_PROVEEDOR', 200)->comment('Nombre del proveedor tal como se cotiza.');
            $t->decimal('CPRE_PRECIO', 16, 2);
            $this->setTraza($t, 'CPRE');
            $t->index(['CPRO_ID']);
        });
        $this->setComment('CMP_PRECIOS', 'CMP_PRECIOS: Precio de cada producto por proveedor (catálogo para comparar y elegir el mejor)');

        Schema::create('CMP_ORDENES', function (Blueprint $t) {
            $t->increments('OCOM_ID');
            $t->unsignedBigInteger('EMPL_ID')->nullable();
            $t->unsignedInteger('OCOM_NUMERO')->comment('Consecutivo por empresa (OC-0001).');
            $t->unsignedBigInteger('PROV_ID')->nullable();
            $t->string('OCOM_PROVEEDOR', 200);
            $t->string('OCOM_NIT', 30)->nullable();
            $t->string('OCOM_CONTACTO', 150)->nullable();
            $t->string('OCOM_ESTADO', 20)->default('en_proceso')->comment('en_proceso | completada');
            $t->decimal('OCOM_VALOR', 18, 2)->default(0);
            $t->text('OCOM_OBSERVACIONES')->nullable();
            $this->setTraza($t, 'OCOM');
            $t->index(['EMPL_ID', 'OCOM_ESTADO']);
        });
        $this->setComment('CMP_ORDENES', 'CMP_ORDENES: Órdenes de compra por proveedor');

        Schema::create('CMP_SOLICITUDES', function (Blueprint $t) {
            $t->increments('SOLI_ID');
            $t->unsignedBigInteger('EMPL_ID')->nullable();
            $t->unsignedInteger('SOLI_NUMERO')->comment('Consecutivo por empresa (SOL-0001).');
            $t->unsignedBigInteger('USER_ID')->nullable();
            $t->string('SOLI_NOMBRE')->nullable();
            $t->string('SOLI_EMAIL')->nullable();
            $t->string('SOLI_CENTROTRABAJO', 150);
            $t->string('SOLI_PRIORIDAD', 10)->default('media')->comment('baja | media | alta | urgente');
            $t->date('SOLI_FECHAREQUERIDA')->nullable();
            $t->text('SOLI_OBSERVACIONES')->nullable();
            $t->string('SOLI_ESTADO', 20)->default('pendiente')->comment('pendiente | en_pedido | completada | cancelada');
            $t->boolean('SOLI_COMPRADIRECTA')->default(false);
            $t->boolean('SOLI_ARCHIVADO')->default(false);
            $t->timestamp('SOLI_FECHAARCHIVADO')->nullable();
            $t->string('SOLI_MOTIVO', 500)->nullable()->comment('Motivo de cancelación.');
            $this->setTraza($t, 'SOLI');
            $t->index(['EMPL_ID', 'SOLI_ESTADO']);
            $t->index(['USER_ID']);
        });
        $this->setComment('CMP_SOLICITUDES', 'CMP_SOLICITUDES: Solicitudes de compra de los centros de trabajo');

        Schema::create('CMP_SOLICITUDES_ITEMS', function (Blueprint $t) {
            $t->increments('SITE_ID');
            $t->unsignedInteger('SOLI_ID');
            $t->foreign('SOLI_ID')->references('SOLI_ID')->on('CMP_SOLICITUDES')->cascadeOnDelete();
            $t->unsignedInteger('CPRO_ID')->nullable();
            $t->string('SITE_CODIGO', 50)->default('OTRO');
            $t->string('SITE_DESCRIPCION', 300);
            $t->decimal('SITE_CANTIDAD', 14, 2);
            $t->decimal('SITE_CANTIDADORIGINAL', 14, 2)->nullable()->comment('Cantidad del ítem antes de dividirlo entre proveedores.');
            $t->unsignedInteger('SITE_ORIGEN_ID')->nullable()->comment('Ítem del que se dividió.');
            $t->string('SITE_DETALLE', 200)->nullable()->comment('Detalle o destino de la cantidad (por defecto el centro).');
            $t->string('SITE_CLIENTE', 100)->nullable();
            $t->string('SITE_CONTRATO', 100)->nullable();
            $t->string('SITE_UNIDADNEGOCIO', 100)->nullable();
            $t->string('SITE_SUCURSAL', 100)->nullable();
            $t->string('SITE_CIUDAD', 20)->default('05001');
            $t->string('SITE_PROYECTO', 100)->nullable();
            $t->string('SITE_CUENTAMAYOR', 30)->nullable();
            $t->string('SITE_NOMBRECUENTAMAYOR', 150)->nullable();
            $t->string('SITE_INDICADORIMPUESTOS', 20)->default('IVAD05');
            $t->decimal('SITE_PRECIO', 16, 2)->default(0)->comment('Precio estimado / pactado.');
            // Orden de compra y seguimiento
            $t->unsignedInteger('OCOM_ID')->nullable();
            $t->foreign('OCOM_ID')->references('OCOM_ID')->on('CMP_ORDENES')->nullOnDelete();
            $t->string('SITE_ESTADOPEDIDO', 20)->nullable()->comment('pendiente | solicitado | completado');
            $t->timestamp('SITE_FECHASOLICITADO')->nullable();
            $t->timestamp('SITE_FECHACOMPLETADO')->nullable();
            $t->string('SITE_FACTURA')->nullable()->comment('Ruta del soporte (PDF o foto).');
            $t->string('SITE_FACTURANOMBRE')->nullable();
            $t->string('SITE_NUMEROFACTURA', 60)->nullable();
            $t->decimal('SITE_VALORFACTURA', 16, 2)->nullable();
            $t->string('SITE_NOTACIERRE', 500)->nullable();
            $this->setTraza($t, 'SITE');
            $t->index(['OCOM_ID']);
        });
        $this->setComment('CMP_SOLICITUDES_ITEMS', 'CMP_SOLICITUDES_ITEMS: Ítems de cada solicitud con su orden de compra y su cierre (factura o nota)');

        Schema::create('CMP_NOTAS', function (Blueprint $t) {
            $t->increments('NOTA_ID');
            $t->unsignedInteger('SOLI_ID');
            $t->foreign('SOLI_ID')->references('SOLI_ID')->on('CMP_SOLICITUDES')->cascadeOnDelete();
            $t->string('NOTA_TIPO', 20)->default('general')->comment('general | seguimiento | correo | sistema');
            $t->text('NOTA_TEXTO');
            $t->string('NOTA_AUTOR')->nullable();
            $this->setTraza($t, 'NOTA');
        });
        $this->setComment('CMP_NOTAS', 'CMP_NOTAS: Bitácora y notas internas de cada solicitud');

        Schema::create('CMP_ARCHIVOS', function (Blueprint $t) {
            $t->increments('ARCH_ID');
            $t->unsignedInteger('SOLI_ID');
            $t->foreign('SOLI_ID')->references('SOLI_ID')->on('CMP_SOLICITUDES')->cascadeOnDelete();
            $t->string('ARCH_NOMBRE');
            $t->string('ARCH_DESCRIPCION', 300)->nullable();
            $t->string('ARCH_RUTA');
            $t->string('ARCH_TIPO', 100)->nullable();
            $t->unsignedInteger('ARCH_TAMANO')->default(0);
            $this->setTraza($t, 'ARCH');
        });
        $this->setComment('CMP_ARCHIVOS', 'CMP_ARCHIVOS: Archivos adjuntos de cada solicitud');

        Schema::create('CMP_CUADROS', function (Blueprint $t) {
            $t->increments('CUAD_ID');
            $t->unsignedInteger('SOLI_ID')->unique();
            $t->foreign('SOLI_ID')->references('SOLI_ID')->on('CMP_SOLICITUDES')->cascadeOnDelete();
            $t->json('CUAD_DATOS')->comment('Columnas (proveedores), precios y reparto por ítem.');
            $this->setTraza($t, 'CUAD');
        });
        $this->setComment('CMP_CUADROS', 'CMP_CUADROS: Borrador del cuadro comparativo de cotizaciones de cada solicitud');

        $this->permisos();
    }

    /** Permisos del módulo y su asignación a los roles existentes. */
    protected function permisos(): void
    {
        $now = now();
        $perms = [
            'compras-solicitar' => 'Compras: crear solicitudes y ver las propias',
            'compras-gestionar' => 'Compras: atender solicitudes, armar órdenes y cerrar con factura',
            'compras-admin' => 'Compras: catálogo, centros, ventana y reportes',
            'clientes-indega' => 'Clientes: ver el portal de INDEGA · FEMSA',
            'clientes-sanimax' => 'Clientes: ver el portal de SANIMAX',
            'indicadores-ver' => 'Analítica: ver el Centro de Indicadores',
        ];
        try {
            foreach ($perms as $name => $desc) {
                if (! DB::table('permissions')->where('name', $name)->exists()) {
                    DB::table('permissions')->insert([
                        'name' => $name, 'display_name' => $desc, 'description' => $desc, 'guard_name' => 'web',
                        'PERM_CREADOPOR' => 'SYSTEM', 'PERM_FECHACREADO' => $now,
                    ]);
                }
            }
            $map = [
                'compras' => ['compras-solicitar', 'compras-gestionar'],
                'compras-admin' => ['compras-solicitar', 'compras-gestionar', 'compras-admin'],
                'empleado' => ['compras-solicitar'],
                'cliente-logistico' => ['clientes-indega'],
                'superlogistico' => ['clientes-indega'],
                'coordlogistico' => ['clientes-indega'],
                'ejecutivo' => ['indicadores-ver'],
            ];
            foreach ($map as $role => $names) {
                $roleId = DB::table('roles')->where('name', $role)->value('id');
                if (! $roleId) {
                    continue;
                }
                foreach ($names as $n) {
                    $pid = DB::table('permissions')->where('name', $n)->value('id');
                    if ($pid && ! DB::table('role_has_permissions')->where(['permission_id' => $pid, 'role_id' => $roleId])->exists()) {
                        DB::table('role_has_permissions')->insert(['permission_id' => $pid, 'role_id' => $roleId]);
                    }
                }
            }
            app()[PermissionRegistrar::class]->forgetCachedPermissions();
        } catch (Throwable $e) {
            echo PHP_EOL.'      No fue posible crear los permisos de compras: '.$e->getMessage().PHP_EOL;
        }
    }

    public function down()
    {
        foreach (['CMP_CUADROS', 'CMP_ARCHIVOS', 'CMP_NOTAS', 'CMP_SOLICITUDES_ITEMS', 'CMP_SOLICITUDES', 'CMP_ORDENES', 'CMP_PRECIOS', 'CMP_PRODUCTOS', 'CMP_CENTROS', 'CMP_CONFIGURACION'] as $t) {
            Schema::dropIfExists($t);
        }
    }
}

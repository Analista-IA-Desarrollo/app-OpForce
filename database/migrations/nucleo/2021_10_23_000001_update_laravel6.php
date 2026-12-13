<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

class UpdateLaravel6 extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // Jobs
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropColumn('reserved');
            $table->index('queue');
        });

        // Menu
        Schema::rename('MENUS', 'menus');

        // User
        Schema::table('users', function (Blueprint $table) {
            // $table->bigIncrements('id')->change();
            $table->timestamp('email_verified_at')->nullable();
            $table->renameColumn('created_at', 'USER_FECHACREADO');
            $table->renameColumn('modified_at', 'USER_FECHAMODIFICADO');
            $table->renameColumn('deleted_at', 'USER_FECHAELIMINADO');
        });

        // Roles y perfiles con Spatie
        // roles
        Schema::table('roles', function (Blueprint $table) {
            // $table->bigIncrements('id')->change();
            $table->string('guard_name')->default('web');
            $table->dropUnique('roles_name_unique');
            $table->unique(['name', 'guard_name'], 'roles_name_unique');
            $table->string('ROLE_CREADOPOR')->default('owner');
            $table->renameColumn('created_at', 'ROLE_FECHACREADO');
            $table->string('ROLE_MODIFICADOPOR')->nullable();
            $table->renameColumn('updated_at', 'ROLE_FECHAMODIFICADO');
            $table->string('ROLE_ELIMINADOPOR')->nullable();
            $table->renameColumn('deleted_at', 'ROLE_FECHAELIMINADO');
        });
        Schema::table('roles', function (Blueprint $table) {
            $table->string('ROLE_CREADOPOR')->default(null)->change();
        });

        // permissions
        Schema::table('permissions', function (Blueprint $table) {
            // $table->bigIncrements('id')->change();
            $table->string('guard_name')->default('web');
            $table->dropUnique('permissions_name_unique');
            $table->unique(['name', 'guard_name'], 'permissions_name_unique');
            $table->string('PERM_CREADOPOR')->default('owner');
            $table->renameColumn('created_at', 'PERM_FECHACREADO');
            $table->string('PERM_MODIFICADOPOR')->nullable();
            $table->renameColumn('updated_at', 'PERM_FECHAMODIFICADO');
            $table->string('PERM_ELIMINADOPOR')->nullable();
            $table->renameColumn('deleted_at', 'PERM_FECHAELIMINADO');
        });
        Schema::table('permissions', function (Blueprint $table) {
            $table->string('PERM_CREADOPOR')->default(null)->change();
        });

        // permission_role
        Schema::rename('permission_role', 'role_has_permissions');

        // role_user
        Schema::table('role_user', function (Blueprint $table) {
            $table->string('model_type')->default('App\Models\User');
            $table->renameColumn('user_id', 'model_id');
            $table->dropPrimary();
            $table->dropForeign('role_user_user_id_foreign');
            $table->primary(['role_id', 'model_id', 'model_type']);
            $table->index(['model_id', 'model_type'], 'model_has_roles_model_id_model_type_index');
        });
        Schema::table('role_user', function (Blueprint $table) {
            $table->string('model_type')->default(null)->change();
        });
        Schema::rename('role_user', 'model_has_roles');

        // model_has_permissions
        Schema::create('model_has_permissions', function (Blueprint $table) {
            $table->unsignedBigInteger('permission_id');
            $table->string('model_type');
            $table->unsignedBigInteger('model_id');
            $table->index(['model_id', 'model_type'], 'model_has_permissions_model_id_model_type_index');
            $table->primary(['permission_id', 'model_id', 'model_type']);
            $table->foreign('permission_id')
                ->references('id')
                ->on('permissions')
                ->onDelete('cascade');
        });

        // cache
        app('cache')
            ->store(config('permission.cache.store') != 'default' ? config('permission.cache.store') : null)
            ->forget(config('permission.cache.key'));
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        // Jobs
        Schema::table('jobs', function (Blueprint $table) {
            $table->dropIndex('jobs_queue_index');
            $table->tinyInteger('reserved')->unsigned()->nullable();
            $table->index(['queue', 'reserved', 'reserved_at']);
        });

        // Menu
        Schema::rename('menus', 'MENUS');

        // User
        Schema::table('users', function (Blueprint $table) {
            // $table->increments('id')->change();
            $table->dropColumn('email_verified_at');
            $table->renameColumn('USER_FECHACREADO', 'created_at');
            $table->renameColumn('USER_FECHAMODIFICADO', 'modified_at');
            $table->renameColumn('USER_FECHAELIMINADO', 'deleted_at');
        });

        // Roles y perfiles con Spatie
        Schema::table('roles', function (Blueprint $table) {
            // $table->increments('id')->change();
            $table->dropColumn('guard_name');
            $table->unique('name');
            $table->dropColumn('ROLE_CREADOPOR');
            $table->renameColumn('ROLE_FECHACREADO', 'created_at');
            $table->dropColumn('ROLE_MODIFICADOPOR');
            $table->renameColumn('ROLE_FECHAMODIFICADO', 'updated_at');
            $table->dropColumn('ROLE_ELIMINADOPOR');
            $table->renameColumn('ROLE_FECHAELIMINADO', 'deleted_at');
        });
        Schema::table('permissions', function (Blueprint $table) {
            // $table->increments('id')->change();
            $table->dropColumn('guard_name');
            $table->unique('name');
            $table->dropColumn('PERM_CREADOPOR');
            $table->renameColumn('PERM_FECHACREADO', 'created_at');
            $table->dropColumn('PERM_MODIFICADOPOR');
            $table->renameColumn('PERM_FECHAMODIFICADO', 'updated_at');
            $table->dropColumn('PERM_ELIMINADOPOR');
            $table->renameColumn('PERM_FECHAELIMINADO', 'deleted_at');
        });
        Schema::rename('role_has_permissions', 'permission_role');
        Schema::rename('model_has_roles', 'role_user');
        Schema::table('role_user', function (Blueprint $table) {
            $table->dropColumn('model_type');
            $table->renameColumn('model_id', 'user_id');

            $table->primary(['role_id', 'user_id']);
            // $table->dropIndex('model_has_permissions_model_id_model_type_index');

            $table->foreign('user_id')->references('id')->on('users')
                ->onUpdate('cascade')->onDelete('cascade');
        });
        Schema::dropIfExists('model_has_permissions');
    }
}

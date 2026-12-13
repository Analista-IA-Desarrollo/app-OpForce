<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'TRAMITES_ROLES';

    private $commentTabla = 'Asignación de roles a un trámite. Si el usuario autenticado tiene el rol necesario, podrá crear el trámite.';

    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->foreignId('TRAM_ID')
                ->comment('Referencia al trámite.')
                ->constrained('TRAMITES', 'TRAM_ID');

            $table->foreignId('ROLE_ID')
                ->comment('Llave foranea con roles. Define los roles que pueden crear el trámite.')
                ->constrained('roles', 'id');

            $table->primary(['TRAM_ID', 'ROLE_ID']);
        });

        $this->setComment($this->nomTabla, $this->commentTabla);
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::dropIfExists($this->nomTabla);
    }
};

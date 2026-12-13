<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    use MigrationTrait;

    private $nomTabla = 'CLIENTES_TOKENS';

    private $commentTabla = 'Almacena los tokens generados para url enviadas por correo.';

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create($this->nomTabla, function (Blueprint $table) {
            $table->increments('CLTK_ID')
                ->comment('Valor autonumérico, llave primaria de la tabla.');

            $table->foreignId('CLIE_ID')
                ->constrained('CLIENTES', 'CLIE_ID')
                ->comment('Relación con el cliente.');

            $table->string('CLTK_TOKEN')->unique()
                ->comment('Token único.');

            $table->timestamp('CLTK_EXPIRES_AT')
                ->comment('Fecha de expiración.');

            $table->boolean('CLTK_USED')->default(false)
                ->comment('Para evitar reutilización.');

            $table->string('CLTK_REQLOCATION')->nullable()
                ->comment('Ubicación geográfica obtenida con la ip que realiza la petición.');

            $this->setTraza($table, 'CLTK');
        });
        $this->setComment($this->nomTabla, $this->commentTabla);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists($this->nomTabla);
    }
};

<?php

use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Plataforma · Mi asistente de correo: tabla CORREO_ASISTENTES (una fila por persona).
| Guarda la conexión con Google (tokens CIFRADOS con la APP_KEY) y lo que la persona le enseñó a su
| asistente: configuración, entrenamiento, memoria y decisiones por conversación.
| El correo en sí NO se guarda: se lee de Gmail cada vez.
*/
return new class extends Migration
{
    use MigrationTrait;

    private string $tabla = 'CORREO_ASISTENTES';

    public function up(): void
    {
        Schema::create($this->tabla, function (Blueprint $table) {
            $table->increments('CRAS_ID')->comment('Llave primaria.');
            $table->unsignedInteger('USER_ID')->unique()->comment('Usuario de EcoGestion dueño del asistente.');
            $table->string('CRAS_EMAIL', 150)->nullable()->comment('Cuenta de Gmail conectada (la confirma Google).');
            $table->string('CRAS_NOMBRE', 150)->nullable()->comment('Nombre de la cuenta de Google.');
            $table->text('CRAS_TOKENREFRESCO')->nullable()->comment('Token de refresco de Google, cifrado.');
            $table->text('CRAS_TOKENACCESO')->nullable()->comment('Token de acceso de Google, cifrado.');
            $table->timestamp('CRAS_TOKENVENCE')->nullable()->comment('Cuándo vence el token de acceso.');
            $table->string('CRAS_ALCANCES', 500)->nullable()->comment('Permisos que la persona aceptó.');
            $table->timestamp('CRAS_CONECTADO')->nullable()->comment('Cuándo conectó su Gmail.');
            $table->text('CRAS_CONFIG')->nullable()->comment('JSON: nivel de ayuda, horario, avisos.');
            $table->text('CRAS_ENTRENAMIENTO')->nullable()->comment('JSON: rol, VIP, palabras clave, etiquetas, reglas, plantillas, estilo.');
            $table->text('CRAS_MEMORIA')->nullable()->comment('JSON: hechos que la persona le contó al asistente.');
            $table->text('CRAS_ESTADOS')->nullable()->comment('JSON: decisiones por conversación (esperar hasta, leer luego…).');
            $table->text('CRAS_PROGRESO')->nullable()->comment('JSON: conversaciones despachadas hoy y racha.');
            $this->setTraza($table, 'CRAS');
            $table->foreign('USER_ID')->references('id')->on('users')->cascadeOnDelete();
        });
        $this->setComment($this->tabla, 'Mi asistente de correo: conexión con Gmail y entrenamiento de cada persona');
        $this->crearPermisos(['correo-asistente' => 'Plataforma · Mi asistente de correo: usarlo'], ['*' => ['correo-asistente']]);
    }

    public function down(): void
    {
        Schema::dropIfExists($this->tabla);
    }
};

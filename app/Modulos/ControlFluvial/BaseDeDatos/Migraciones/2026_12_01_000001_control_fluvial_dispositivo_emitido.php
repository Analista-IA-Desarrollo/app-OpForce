<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Auditoría 2026-12: vida máxima del token de la app de campo.
|
| El token se renueva (+48 h) en cada sincronización; sin tope duraba para siempre. DISP_EMITIDO guarda
| cuándo se emitió (CampoDispositivosServicio::emitir) y verificar() lo da por vencido a los 30 días.
| Nullable: los celulares que ya tienen token se toman como «emitidos ahora» (empiezan a contar en su
| próxima renovación), así nadie queda por fuera al desplegar.
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('FLU_DISPOSITIVOS', function (Blueprint $t) {
            $t->timestamp('DISP_EMITIDO')->nullable()->comment('Emisión del token vigente (vida máxima 30 días).');
        });
    }

    public function down(): void
    {
        Schema::table('FLU_DISPOSITIVOS', function (Blueprint $t) {
            $t->dropColumn('DISP_EMITIDO');
        });
    }
};

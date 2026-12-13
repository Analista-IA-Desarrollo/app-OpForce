<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
| Auditoría 2026-12: el token del correo de aprobación de prefacturas se ligaba solo al cliente
| (servía para aprobar/rechazar cualquier prefactura del mismo cliente). Ahora guarda la prefactura.
| Nullable: los tokens anteriores quedan sin prefactura y ya no sirven para aprobar (vencen a los 5 días).
*/
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('CLIENTES_TOKENS', function (Blueprint $table) {
            $table->unsignedInteger('PRFA_ID')->nullable()->after('CLIE_ID')
                ->comment('Prefactura a la que corresponde el token (aprobación por correo).');
            $table->index('PRFA_ID');
        });
    }

    public function down(): void
    {
        Schema::table('CLIENTES_TOKENS', function (Blueprint $table) {
            $table->dropIndex(['PRFA_ID']);
            $table->dropColumn('PRFA_ID');
        });
    }
};

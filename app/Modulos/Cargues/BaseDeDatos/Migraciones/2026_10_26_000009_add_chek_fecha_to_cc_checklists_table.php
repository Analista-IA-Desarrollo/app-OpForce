<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class AddChekFechaToCcChecklistsTable extends Migration
{
    private $nomTabla = 'CC_CHECKLISTS';

    public function up()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->date('CHEK_FECHA')
                ->nullable()
                ->after('CARG_ID')
                ->comment('Fecha del Check List (editable; se sugiere con la fecha del cargue, pero puede cambiarse).');
        });
    }

    public function down()
    {
        Schema::table($this->nomTabla, function (Blueprint $table) {
            $table->dropColumn('CHEK_FECHA');
        });
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Iguala producción con lo que dejan las migraciones (revisión de diciembre de 2026). En producción estas dos
 * piezas existían antes de sus migraciones, que las saltaron al ver la columna o la tabla ya creada:
 *  - CC_NOVEDADES.TERC_ID: bigint sin llave → integer (como TERCEROS.TERC_ID) con llave hacia TERCEROS.
 *  - CC_PLANTAS: la traza de creación (PLNT_CREADOPOR, PLNT_FECHACREADO) pasa a obligatoria, y sus dos
 *    restricciones únicas toman el nombre actual (cc_plantas_plnt_*_unique en vez de cc_plantas_planta_*).
 * Cada cambio se aplica solo si los datos lo permiten; si no, avisa y lo deja como está.
 */
return new class extends Migration
{
    private const LLAVE_NOVEDADES = 'cc_novedades_terc_id_foreign';

    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        if (Schema::hasColumn('CC_NOVEDADES', 'TERC_ID') && ! $this->tieneLlave('CC_NOVEDADES', 'TERC_ID')) {
            $huerfanos = DB::table('CC_NOVEDADES as n')->whereNotNull('n.TERC_ID')
                ->whereNotExists(fn ($q) => $q->from('TERCEROS as t')->whereColumn('t.TERC_ID', 'n.TERC_ID'))->count();
            if ($huerfanos === 0) {
                DB::statement('ALTER TABLE "CC_NOVEDADES" ALTER COLUMN "TERC_ID" TYPE integer');
                DB::statement('ALTER TABLE "CC_NOVEDADES" ADD CONSTRAINT "'.self::LLAVE_NOVEDADES.'" FOREIGN KEY ("TERC_ID") REFERENCES "TERCEROS" ("TERC_ID")');
            } else {
                echo PHP_EOL."      CC_NOVEDADES.TERC_ID: {$huerfanos} novedad(es) con un tercero que no existe; no se agregó la llave.".PHP_EOL;
            }
        }

        foreach (['PLNT_CREADOPOR', 'PLNT_FECHACREADO'] as $columna) {
            if (Schema::hasColumn('CC_PLANTAS', $columna)) {
                $vacios = DB::table('CC_PLANTAS')->whereNull($columna)->count();
                if ($vacios === 0) {
                    DB::statement(sprintf('ALTER TABLE "CC_PLANTAS" ALTER COLUMN "%s" SET NOT NULL', $columna));
                } else {
                    echo PHP_EOL."      CC_PLANTAS.{$columna}: {$vacios} planta(s) sin dato; se deja opcional.".PHP_EOL;
                }
            }
        }

        // Únicos de CC_PLANTAS con el nombre de cuando las columnas eran PLANTA_*: mismo nombre que dan las migraciones.
        foreach (['codigo', 'nombre'] as $campo) {
            $viejo = "cc_plantas_planta_{$campo}_unique";
            if (DB::selectOne("select 1 as x from pg_constraint where conname = ? and conrelid = '\"CC_PLANTAS\"'::regclass", [$viejo])) {
                DB::statement(sprintf('ALTER TABLE "CC_PLANTAS" RENAME CONSTRAINT "%s" TO "cc_plantas_plnt_%s_unique"', $viejo, $campo));
            }
        }
    }

    public function down(): void
    {
        // No se revierte: devolver la columna a bigint sin llave solo reabriría la diferencia.
    }

    private function tieneLlave(string $tabla, string $columna): bool
    {
        return (bool) DB::selectOne(
            "select 1 as x from pg_constraint k join pg_attribute a on a.attrelid = k.conrelid and a.attnum = any(k.conkey)
             where k.contype = 'f' and k.conrelid = ?::regclass and a.attname = ?",
            ['"'.$tabla.'"', $columna]
        );
    }
};

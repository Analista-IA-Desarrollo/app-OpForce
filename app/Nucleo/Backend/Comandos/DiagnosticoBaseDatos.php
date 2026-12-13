<?php

namespace App\Nucleo\Backend\Comandos;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Revisa la integridad de la base de datos sin tocar nada:
 *  - columnas *_ID que apuntan a otra tabla pero no tienen llave foránea,
 *    con cuántos registros huérfanos tienen hoy;
 *  - columnas de relación sin índice;
 *  - relaciones con tipos distintos (integer vs bigint).
 *
 * Con --crear-indices crea los índices que faltan (CONCURRENTLY, sin bloquear).
 * Con --crear-llaves agrega las llaves foráneas que no tienen huérfanos
 * (las que sí tienen huérfanos solo se reportan para limpiarlas primero).
 */
class DiagnosticoBaseDatos extends Command
{
    protected $signature = 'eco:bd-diagnostico
        {--crear-indices : Crea los índices que faltan en columnas de relación}
        {--crear-llaves : Agrega las llaves foráneas que no tienen registros huérfanos}
        {--json= : Guarda el resultado en un archivo JSON}';

    protected $description = 'Diagnóstico de normalización e integridad de la base de datos (llaves, índices y tipos)';

    public function handle(): int
    {
        if (DB::getDriverName() !== 'pgsql') {
            $this->error('Este diagnóstico está hecho para PostgreSQL.');

            return self::FAILURE;
        }
        $esquema = DB::selectOne('select current_schema() as s')->s;
        $r = $this->analizar($esquema);

        $this->info("Esquema {$esquema}: {$r['tablas']} tablas, {$r['llaves']} llaves foráneas.");
        $this->newLine();
        $this->line('<comment>Relaciones sin llave foránea</comment>');
        $this->table(['Tabla', 'Columna', 'Apunta a', 'Huérfanos'], $r['sinLlave']->map(fn ($x) => [$x['tabla'], $x['columna'], $x['ref'], $x['huerfanos']])->all());
        $this->line('<comment>Columnas de relación sin índice: '.$r['sinIndice']->count().'</comment>');
        $this->line('<comment>Relaciones con tipos distintos (integer/bigint): '.$r['tipos']->count().'</comment> — funcionan, pero conviene unificarlas a bigint al migrar.');
        if ($r['sinPk']->isNotEmpty()) {
            $this->line('<comment>Tablas sin llave primaria:</comment> '.$r['sinPk']->implode(', '));
        }

        if ($this->option('json')) {
            file_put_contents($this->option('json'), json_encode($r, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
        }
        if ($this->option('crear-indices')) {
            foreach ($r['sinIndice'] as $x) {
                $nombre = static::nombre($x['tabla'], $x['columna'], 'idx');
                DB::statement(sprintf('CREATE INDEX CONCURRENTLY IF NOT EXISTS "%s" ON "%s"."%s" ("%s")', $nombre, $esquema, $x['tabla'], $x['columna']));
                $this->line("  índice {$nombre}");
            }
        }
        if ($this->option('crear-llaves')) {
            foreach ($r['sinLlave'] as $x) {
                if ($x['huerfanos'] > 0) {
                    $this->warn("  omitida {$x['tabla']}.{$x['columna']}: {$x['huerfanos']} huérfanos (límpielos primero)");

                    continue;
                }
                $nombre = static::nombre($x['tabla'], $x['columna'], 'fk');
                $accion = $x['nulo'] ? 'SET NULL' : 'RESTRICT';
                DB::statement(sprintf('ALTER TABLE "%1$s"."%2$s" ADD CONSTRAINT "%3$s" FOREIGN KEY ("%4$s") REFERENCES "%1$s"."%5$s" ("%4$s") ON DELETE %6$s NOT VALID', $esquema, $x['tabla'], $nombre, $x['columna'], $x['ref'], $accion));
                DB::statement(sprintf('ALTER TABLE "%s"."%s" VALIDATE CONSTRAINT "%s"', $esquema, $x['tabla'], $nombre));
                $this->line("  llave {$nombre}");
            }
        }

        return self::SUCCESS;
    }

    /** @return array{tablas:int, llaves:int, sinLlave:Collection, sinIndice:Collection, tipos:Collection, sinPk:Collection} */
    public function analizar(string $esquema): array
    {
        $tablas = collect(DB::select("select table_name as t from information_schema.tables where table_schema = ? and table_type = 'BASE TABLE'", [$esquema]))->pluck('t');
        $pks = collect(DB::select("select c.conrelid::regclass::text as t, array_to_string(array_agg(a.attname order by a.attnum), ',') as cols
            from pg_constraint c join pg_attribute a on a.attrelid = c.conrelid and a.attnum = any(c.conkey)
            where c.contype = 'p' and c.connamespace = ?::regnamespace group by 1", [$esquema]))
            ->mapWithKeys(fn ($r) => [trim(preg_replace('/^.*\./', '', $r->t), '"') => explode(',', $r->cols)]);
        // columna de llave primaria simple -> tabla dueña (la de nombre más corto si hay varias)
        $duenos = $pks->filter(fn ($c) => count($c) === 1)->map(fn ($c, $t) => ['t' => $t, 'c' => $c[0]])
            ->groupBy('c')->map(fn ($g) => $g->pluck('t')->sortBy(fn ($t) => strlen($t))->values());
        $columnas = collect(DB::select('select table_name as t, column_name as c, data_type as d, is_nullable as n from information_schema.columns where table_schema = ?', [$esquema]));
        $tipo = $columnas->mapWithKeys(fn ($c) => [$c->t.'.'.$c->c => $c->d]);
        $fks = collect(DB::select("select c.conrelid::regclass::text as t, a.attname as c from pg_constraint c
            join pg_attribute a on a.attrelid = c.conrelid and a.attnum = c.conkey[1]
            where c.contype = 'f' and c.connamespace = ?::regnamespace", [$esquema]))
            ->map(fn ($r) => trim(preg_replace('/^.*\./', '', $r->t), '"').'.'.$r->c)->flip();
        $indices = collect(DB::select('select t.relname as t, a.attname as c from pg_index i join pg_class t on t.oid = i.indrelid
            join pg_attribute a on a.attrelid = t.oid and a.attnum = i.indkey[0] where t.relnamespace = ?::regnamespace', [$esquema]))
            ->map(fn ($r) => $r->t.'.'.$r->c)->flip();

        $sinLlave = collect();
        $sinIndice = collect();
        $tipos = collect();
        foreach ($columnas as $c) {
            $refs = ($duenos[$c->c] ?? collect())->reject(fn ($t) => $t === $c->t)->values();
            $pkPropia = $pks[$c->t] ?? [];
            if ($refs->isEmpty() || (count($pkPropia) === 1 && $pkPropia[0] === $c->c)) {
                continue;
            }
            $ref = $refs->first();
            if (! isset($fks[$c->t.'.'.$c->c])) {
                $huerfanos = (int) DB::selectOne(sprintf('select count(*) as n from "%1$s"."%2$s" h where h."%3$s" is not null and not exists (select 1 from "%1$s"."%4$s" r where r."%3$s" = h."%3$s")', $esquema, $c->t, $c->c, $ref))->n;
                $sinLlave->push(['tabla' => $c->t, 'columna' => $c->c, 'ref' => $ref, 'huerfanos' => $huerfanos, 'nulo' => $c->n === 'YES']);
            }
            if (! isset($indices[$c->t.'.'.$c->c])) {
                $sinIndice->push(['tabla' => $c->t, 'columna' => $c->c]);
            }
            $tr = $tipo[$ref.'.'.$c->c] ?? null;
            if ($tr && $tr !== $c->d) {
                $tipos->push(['tabla' => $c->t, 'columna' => $c->c, 'tipo' => $c->d, 'ref' => $ref, 'tipoRef' => $tr]);
            }
        }

        return [
            'tablas' => $tablas->count(), 'llaves' => $fks->count(),
            'sinLlave' => $sinLlave->sortBy(['tabla', 'columna'])->values(), 'sinIndice' => $sinIndice->sortBy(['tabla', 'columna'])->values(),
            'tipos' => $tipos->values(), 'sinPk' => $tablas->reject(fn ($t) => $pks->has($t))->values(),
        ];
    }

    public static function nombre(string $tabla, string $columna, string $sufijo): string
    {
        $n = strtolower($tabla.'_'.$columna.'_'.$sufijo);

        return strlen($n) <= 63 ? $n : substr($n, 0, 54).'_'.substr(md5($n), 0, 8);
    }
}

<?php

/*
 * Manuales · cambia las personas reales de la COPIA (zafora_manuales) por personas ficticias, para que en los
 * manuales no salgan nombres, cédulas, correos ni teléfonos reales. SOLO corre en la copia; en otra base no hace nada.
 *   docker cp scripts/manuales/anonimizar.php zafora-manuales:/tmp/ && docker exec zafora-manuales php /tmp/anonimizar.php
 * Es determinista: el mismo nombre real siempre da el mismo nombre ficticio (en todas las tablas), y se puede repetir.
 * Los usuarios de ejemplo «manual.*» no se tocan.
 */

use Illuminate\Support\Facades\DB;

$raiz = is_dir(__DIR__.'/../../vendor') ? __DIR__.'/../..' : '/var/www/html';
require $raiz.'/vendor/autoload.php';
$app = require $raiz.'/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$base = config('database.connections.'.config('database.default').'.database');
if ($base !== 'zafora_manuales') {
    fwrite(STDERR, "anonimizar: la base es «{$base}», no zafora_manuales. No hago nada.\n");
    exit(1);
}

$nombres = ['LAURA', 'ANDRÉS', 'CAMILA', 'JUAN PABLO', 'VALENTINA', 'SANTIAGO', 'DANIELA', 'FELIPE', 'MARÍA JOSÉ', 'CARLOS ANDRÉS',
    'PAULA', 'SEBASTIÁN', 'NATALIA', 'DIEGO', 'CATALINA', 'JORGE', 'ISABEL', 'MIGUEL ÁNGEL', 'LUISA', 'OSCAR',
    'DIANA', 'JULIÁN', 'ADRIANA', 'MAURICIO', 'CAROLINA', 'HERNÁN', 'MÓNICA', 'RICARDO', 'SANDRA', 'ÉDGAR',
    'ÁNGELA', 'WILSON', 'PATRICIA', 'FABIO', 'LORENA', 'ALEJANDRO', 'XIMENA', 'GUSTAVO', 'TATIANA', 'RAÚL'];
$apellidos = ['GÓMEZ', 'RÍOS', 'CASTAÑO', 'MEJÍA', 'OSPINA', 'VALENCIA', 'ARANGO', 'CÁRDENAS', 'QUINTERO', 'SALAZAR',
    'RENDÓN', 'BETANCUR', 'ZAPATA', 'MONTOYA', 'GIRALDO', 'ESCOBAR', 'HENAO', 'LONDOÑO', 'CARDONA', 'MURILLO',
    'PALACIOS', 'ORTIZ', 'VARGAS', 'ROJAS', 'BERMÚDEZ', 'CORTÉS', 'NAVARRO', 'SUÁREZ', 'PEÑA', 'MOSQUERA',
    'BARRERA', 'CUERVO', 'LOZANO', 'ACOSTA', 'MARÍN', 'VILLEGAS', 'TORO', 'URIBE', 'PARRA', 'DUQUE'];
$arr = fn ($l) => "ARRAY['".implode("','", $l)."']";

DB::unprepared(<<<SQL
create or replace function pg_temp.zm_h(t text, k int) returns int language sql immutable as \$\$ select abs(hashtext(t || '#' || k)) \$\$;
create or replace function pg_temp.zm_n(t text) returns text language sql immutable as \$\$
  select case when t is null or btrim(t) = '' then t else (
    select case when t = upper(t) then n else initcap(lower(n)) end from (select
      ({$arr($nombres)})[1 + pg_temp.zm_h(t, 1) % 40] || ' ' || ({$arr($apellidos)})[1 + pg_temp.zm_h(t, 2) % 40] || ' ' || ({$arr($apellidos)})[1 + pg_temp.zm_h(t, 3) % 40] as n) x)
  end \$\$;
create or replace function pg_temp.zm_c(t text) returns text language sql immutable as \$\$
  select case when t is null or btrim(t) = '' then t else '10' || lpad((pg_temp.zm_h(t, 4) % 100000000)::text, 8, '0') end \$\$;
create or replace function pg_temp.zm_t(t text) returns text language sql immutable as \$\$
  select case when t is null or btrim(t) = '' then t else '3' || lpad((pg_temp.zm_h(t, 5) % 1000000000)::text, 9, '0') end \$\$;
create or replace function pg_temp.zm_plano(t text) returns text language sql immutable as \$\$
  select regexp_replace(translate(lower(t), 'áéíóúñü', 'aeiounu'), '[^a-z]', '', 'g') \$\$;
create or replace function pg_temp.zm_u(t text) returns text language sql immutable as \$\$
  select case when t is null or btrim(t) = '' then t else
    left(pg_temp.zm_plano(({$arr($nombres)})[1 + pg_temp.zm_h(t, 1) % 40]), 1) || pg_temp.zm_plano(({$arr($apellidos)})[1 + pg_temp.zm_h(t, 2) % 40]) end \$\$;
create or replace function pg_temp.zm_e(t text) returns text language sql immutable as \$\$
  select case when t is null or btrim(t) = '' or t ilike '%@ejemplo.%' then t else
    pg_temp.zm_u(t) || (pg_temp.zm_h(t, 6) % 100)::text || '@ejemplo.com' end \$\$;
SQL);

// Nombres de personas reales, tomados ANTES de cambiar nada: al final se cambian donde aparezcan (trámites, proveedores,
// roles, «ingresado por»…). /tmp/reales.txt (opcional, un nombre por línea) agrega nombres sacados de la base real.
DB::unprepared(<<<'SQL'
create temp table zm_reales as select distinct upper(btrim(n)) as n from (
  select name as n from users where username not like 'manual.%' and email not like '%@ejemplo.com'
  union select "TERC_NOMBRE" from "TERCEROS") x where length(btrim(n)) > 8 and btrim(n) like '% %';
SQL);
DB::unprepared(<<<'SQL'
create temp table zm_cedulas as select distinct btrim(c) as n from (
  select cedula::text as c from users where username not like 'manual.%' and email not like '%@ejemplo.com'
  union select "TERC_IDENTIFICACION"::text from "TERCEROS") x where length(btrim(c)) >= 6;
SQL);
if (is_file('/tmp/cedulas.txt')) {
    foreach (array_chunk(array_filter(array_map('trim', file('/tmp/cedulas.txt'))), 500) as $lote) {
        DB::insert('insert into zm_cedulas (n) select unnest(?::text[])', ['{'.implode(',', $lote).'}']);
    }
}
if (is_file('/tmp/reales.txt')) {
    foreach (array_chunk(array_filter(array_map('trim', file('/tmp/reales.txt'))), 200) as $lote) {
        DB::insert('insert into zm_reales (n) select upper(unnest(?::text[]))', ['{'.implode(',', array_map(fn ($x) => '"'.str_replace('"', '', $x).'"', $lote)).'}']);
    }
}

// [tabla, [columna => tipo], filtro opcional]   n nombre completo · c cédula · e correo · t teléfono
$mapa = [
    ['TERCEROS', ['TERC_NOMBRE' => 'n', 'TERC_IDENTIFICACION' => 'c'], "\"TERC_NOMBRE\" !~* '\\m(S\\.?A\\.?S|LTDA|S\\.A|E\\.U|COOPERATIVA|TRANSPORTES?|SERVICIOS|EMPRESA)\\M'"],
    ['INFRA_ACTAS', ['INAC_PERSONANOMBRE' => 'n', 'INAC_PERSONADOCUMENTO' => 'c']],
    ['INFRA_ESPECIFICACIONES', ['INES_USUARIONOMBRE' => 'n', 'INES_USUARIOCORREO' => 'e', 'INES_USUARIOANTERIOR' => 'n']],
    ['INFRA_HISTORIAL', ['INHI_AUTORNOMBRE' => 'n']],
    ['INFRA_MANTENIMIENTOS', ['INMA_RESPONSABLECORREO' => 'e']],
    ['TIC_SOLICITUDES', ['TISO_SOLICITANTENOMBRE' => 'n', 'TISO_SOLICITANTECORREO' => 'e', 'TISO_RESPONSABLECORREO' => 'e']],
    ['TIC_SOLICITUDES_NOTAS', ['TISN_AUTORNOMBRE' => 'n']],
    ['TIC_KPI_NOTAS', ['TIKN_AUTORNOMBRE' => 'n']],
    ['TIC_PROYECTOS', ['TIPR_RESPONSABLECORREO' => 'e']],
    ['TIC_PROYECTOS_NOTAS', ['TIPN_AUTORNOMBRE' => 'n']],
    ['TIC_PROYECTOS_TAREAS', ['TIPT_RESPONSABLECORREO' => 'e']],
    ['TIC_DOCUMENTOS', ['TIDO_RESPONSABLECORREO' => 'e']],
    ['TIC_DIRECTORIO', ['TIDI_CORREO' => 'e']],
    ['TIC_ENCUESTAS_RESPUESTAS', ['TIER_NOMBRE' => 'n', 'TIER_CORREO' => 'e']],
    ['TIC_COBERTURA', ['TICB_CORREO' => 'e']],
    ['TIC_PRESUPUESTO_NOMINA', ['TPNO_NOMBRE' => 'n']],
    ['CMP_SOLICITUDES', ['SOLI_NOMBRE' => 'n', 'SOLI_EMAIL' => 'e']],
    ['CMP_CENTROS', ['CENT_CEDULA' => 'c', 'CENT_EMAIL' => 'e']],
    ['CMP_NOTAS', ['NOTA_AUTOR' => 'n']],
    ['CC_CHECKLIST_CONDUCTORES', ['CDCT_NOMBRE' => 'n']],
    ['CC_CHECKLISTS', ['CHEK_RESP_CARGUE_NOMBRE' => 'n', 'CHEK_CONDUCTOR' => 'n', 'CHEK_CELULAR' => 't']],
    ['CC_CHECKLIST_TEMPERATURAS', ['CKTE_RESPONSABLE_NOMBRE' => 'n']],
    ['CC_PERFILES_TEMPERATURAS_DETALLES', ['PTDE_RESPONSABLE' => 'n']],
    ['ORDENES_TRABAJOS', ['ORTR_NOMBRERECIBE' => 'n', 'ORTR_CORREORECIBE' => 'e', 'ORTR_TECNICO' => 'n']],
    ['IDG_BITACORA', ['BITA_ACTORNOMBRE' => 'n', 'BITA_PERSONA' => 'n']],
    ['FLU_MOVIMIENTOS', ['MOVI_AUTOR' => 'n']],
    ['T2_HISTORIAL', ['T2HI_NOMBRE' => 'n']],
    ['CORREO_ASISTENTES', ['CRAS_NOMBRE' => 'n', 'CRAS_EMAIL' => 'e'], "\"CRAS_EMAIL\" not ilike '%@ejemplo.%'"],
    ['EMPLEADORES', ['EMPL_NOMBREREPRESENTANTE' => 'n', 'EMPL_CEDULAREPRESENTANTE' => 'c', 'EMPL_CORREO' => 'e', 'EMPL_CORREOADICIONAL' => 'e',
        'EMPL_CORREOCOPIA' => 'e', 'EMPL_CORREOSST' => 'e', 'EMPL_CORREOCOPIASST' => 'e', 'EMPL_TELEFONO' => 't']],
    ['CLIENTES', ['CLIE_NOMBREREPRESENTANTE' => 'n', 'CLIE_CEDULAREPRESENTANTE' => 'c', 'CLIE_CORREOCOPIA' => 'e', 'CLIE_CORREOFACTURA' => 'e',
        'CLIE_CORREONOTIFICACIONES' => 'e', 'CLIE_TELEFONO' => 't']],
    ['PROVEEDORES', ['PROV_NIT' => 'c', 'PROV_RAZONSOCIAL' => 'n', 'PROV_NOMBRECOMERCIAL' => 'n'], "\"PROV_RAZONSOCIAL\" !~* '\\m(S\\.?A\\.?S|LTDA|S\\.A|E\\.U|COOPERATIVA)\\M'"], // persona natural: su NIT es su cédula
    ['PROVEEDORES', ['PROV_CORREOCOPIA' => 'e', 'PROV_CORREOFACTURA' => 'e', 'PROV_CORREONOTIFICACIONES' => 'e', 'PROV_TELEFONO' => 't']],
    ['CLIENTESCONTRATOS', ['CLCO_EMAILNOTIFICACION' => 'e']],
    ['TRAMITES', ['TRAM_CORREOSNOTIFICACION' => 'e']],
    ['PROSPECTOS', ['PROS_CEDULA' => 'c', 'PROS_CELULAR' => 't', 'PROS_TELEFONO' => 't', 'PROS_CORREO' => 'e', 'PROS_CORREOADICIONAL' => 'e', 'PROS_NOMBREHUELLERO' => 'n']],
    ['CMP_CONFIGURACION', ['CONF_CORREOS' => 'e']],
];

// tipo de la columna (algunas cédulas y teléfonos son numéricos), o null si no existe
$tipoDe = fn ($t, $c) => DB::selectOne('select format_type(a.atttypid, a.atttypmod) as t from pg_attribute a where a.attrelid = to_regclass(?) and a.attname = ? and not a.attisdropped', ['"'.$t.'"', $c])?->t;
foreach ($mapa as $fila) {
    [$tabla, $cols] = $fila;
    $donde = $fila[2] ?? null;
    $sets = [];
    foreach ($cols as $c => $tipo) {
        if ($tipoCol = $tipoDe($tabla, $c)) {
            $sets[] = "\"$c\" = pg_temp.zm_$tipo(\"$c\"::text)::$tipoCol";
        }
    }
    if (! $sets) {
        continue;
    }
    $n = DB::update("update \"$tabla\" set ".implode(', ', $sets).($donde ? " where $donde" : ''));
    echo "✓ $tabla: $n\n";
}

// Usuarios (menos los de ejemplo «manual.*»): nombre, cédula, correo y usuario únicos
$n = DB::update(<<<'SQL'
update users set
  cedula = case when cedula is null then null else pg_temp.zm_c(cedula || id) end,
  username = pg_temp.zm_u(name) || id,
  email = pg_temp.zm_u(name) || id || '@ejemplo.com',
  name = pg_temp.zm_n(name)
where username not like 'manual.%' and email not like '%@ejemplo.com'
SQL);
echo "✓ users: $n\n";

// «Creado / modificado por»: guardan el usuario o la cédula de quien hizo el cambio
$porCols = DB::select("select table_name t, column_name c from information_schema.columns where table_schema = current_schema()
  and data_type in ('character varying', 'text') and column_name ~ '(CREADOPOR|MODIFICADOPOR|ELIMINADOPOR|MOVIDOPOR|ACTUALIZADOPOR)$'");
$total = 0;
foreach ($porCols as $p) {
    $total += DB::update("update \"{$p->t}\" set \"{$p->c}\" = pg_temp.zm_u(\"{$p->c}\") where \"{$p->c}\" is not null and \"{$p->c}\" <> '' and \"{$p->c}\" not like 'manual.%'");
}
echo '✓ creado/modificado por: '.count($porCols)." columnas, $total valores\n";

// Barrido final: cualquier texto que sea exactamente el nombre de una persona real
$cols = DB::select("select table_name t, column_name c from information_schema.columns where table_schema = current_schema() and data_type in ('character varying', 'text')");
$total = 0;
foreach ($cols as $p) {
    $total += DB::update("update \"{$p->t}\" set \"{$p->c}\" = pg_temp.zm_n(\"{$p->c}\") where upper(btrim(\"{$p->c}\")) in (select n from zm_reales)");
}
echo "✓ barrido de nombres reales: $total valores
";

// Cédulas reales (sueltas o dentro de un texto) y correos personales (gmail, hotmail…) en cualquier columna de texto
$t1 = $t2 = 0;
foreach ($cols as $p) {
    if (preg_match('/^(password|remember_token|payload)$/i', $p->c)) {
        continue;
    }
    // parte el texto en trozos de dígitos / no dígitos y cambia solo los trozos que son una cédula real
    $t1 += DB::update("update \"{$p->t}\" set \"{$p->c}\" = (select string_agg(case when m[1] in (select n from zm_cedulas) then pg_temp.zm_c(m[1]) else m[1] end, '' order by o)
        from regexp_matches(\"{$p->c}\", '(\d+|\D+)', 'g') with ordinality as x(m, o))
        where \"{$p->c}\" ~ '\d{6,}' and exists (select 1 from zm_cedulas z where position(z.n in \"{$p->c}\") > 0)");
    $t2 += DB::update("update \"{$p->t}\" set \"{$p->c}\" = regexp_replace(\"{$p->c}\", '[A-Za-z0-9._%+-]+@(gmail|hotmail|yahoo|outlook|live)\.[A-Za-z.]+', 'persona@ejemplo.com', 'gi')
        where \"{$p->c}\" ~* '@(gmail|hotmail|yahoo|outlook|live)\.'");
}
echo "✓ cédulas reales: $t1 · correos personales: $t2
";

// Historiales internos que guardan copias de datos personales: en la copia no hacen falta
foreach (['audits', 'failed_jobs', 'password_resets'] as $tabla) {
    if (DB::selectOne('select to_regclass(?) as r', ['"'.$tabla.'"'])->r) {
        DB::statement("truncate \"$tabla\"");
    }
}
echo "✓ auditoría, trabajos fallidos y restablecimientos vaciados
";

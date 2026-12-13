<?php

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\CalendarioLaboralServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\LimitesSlaServicio;
use App\Nucleo\Concerns\MigrationTrait;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\PermissionRegistrar;

/**
 * Las solicitudes de usuario de Gestión Humana (ingreso por reemplazo o cargo nuevo, y retiro) pasan a ser casos de la
 * mesa de ayuda de TI (decisión del usuario: una sola tabla, un solo servicio, un solo camino de correo).
 *  - TIC_SOLICITUDES: TERC_ID (persona que ingresa o se retira) y TISO_DATOS (jsonb: datos del formulario y respuesta de TI).
 *  - TIC_DIRECTORIO: TERC_ID (el correo corporativo enlazado al tercero).
 *  - TIC_CATALOGOS: línea «Gestión de usuarios» y tipos «Ingreso de usuario» / «Retiro de usuario».
 *  - Las filas de GH_SOLICITUDES_TI pasan a casos (su historial a TIC_SOLICITUDES_NOTAS) y se borran sus tablas.
 *  - Permisos: se conserva gh-solicitudes-ti-crear (Gestión Humana crea estos casos); se quita gh-solicitudes-ti-atender
 *    (TI los atiende con sus permisos tic-*).
 * down() recrea las tablas de Gestión Humana vacías y quita las columnas (los casos migrados se quedan en TIC_SOLICITUDES).
 */
return new class extends Migration
{
    use MigrationTrait;

    private const ATENDER = 'gh-solicitudes-ti-atender';

    /** Estado de Gestión Humana → TISO_ESTADO. */
    private const ESTADO = ['PENDIENTE' => 'nueva', 'EN_PROCESO' => 'en_curso', 'COMPLETADA' => 'cerrada', 'RECHAZADA' => 'cerrada', 'ANULADA' => 'cerrada'];

    /** Empresa del formulario de Gestión Humana → compañía de la Plataforma TI. */
    private const EMPRESA = ['PROSERVIS TEMPORALES' => 'Proservis Temporales', 'SIAMO' => 'Siamo Servicios', 'AFFINE' => 'Affine', 'SAMALO' => 'Samalo',
        'ANFIBIA' => 'Anfibia Transportes', 'MENDIOLA' => 'Mendiola'];

    public function up(): void
    {
        if (! Schema::hasColumn('TIC_SOLICITUDES', 'TERC_ID')) {
            Schema::table('TIC_SOLICITUDES', function (Blueprint $t) {
                $t->unsignedInteger('TERC_ID')->nullable()->comment('Gestión de usuarios: persona que ingresa o se retira (TERCEROS)');
                $t->index('TERC_ID');
            });
        }
        if (! Schema::hasColumn('TIC_SOLICITUDES', 'TISO_DATOS')) {
            Schema::table('TIC_SOLICITUDES', function (Blueprint $t) {
                $t->jsonb('TISO_DATOS')->nullable()->comment('Gestión de usuarios: datos del formulario de Gestión Humana y respuesta de TI');
            });
        }
        if (! Schema::hasColumn('TIC_DIRECTORIO', 'TERC_ID')) {
            Schema::table('TIC_DIRECTORIO', function (Blueprint $t) {
                $t->unsignedInteger('TERC_ID')->nullable()->comment('Tercero dueño del correo');
                $t->index('TERC_ID');
            });
        }

        $ahora = now();
        foreach (['LineaSoporte' => [PlataformaTiCatalogo::LINEA_USUARIOS], 'Tipo' => [PlataformaTiCatalogo::TIPO_INGRESO, PlataformaTiCatalogo::TIPO_RETIRO]] as $lista => $valores) {
            $orden = (int) DB::table('TIC_CATALOGOS')->where('TICT_LISTA', $lista)->max('TICT_ORDEN');
            foreach ($valores as $v) {
                DB::table('TIC_CATALOGOS')->insertOrIgnore(['TICT_LISTA' => $lista, 'TICT_VALOR' => $v, 'TICT_ORDEN' => ++$orden, 'TICT_ACTIVO' => true,
                    'TICT_CREADOPOR' => 'SYSTEM', 'TICT_FECHACREADO' => $ahora]);
            }
        }

        if (Schema::hasTable('GH_SOLICITUDES_TI')) {
            DB::transaction(fn () => $this->migrarSolicitudes());
            Schema::dropIfExists('GH_SOLICITUDES_TI_HISTORIAL');
            Schema::dropIfExists('GH_SOLICITUDES_TI');
        }

        $ids = DB::table('permissions')->where('name', self::ATENDER)->pluck('id');
        DB::table('role_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('model_has_permissions')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('id', $ids)->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    /** Cada solicitud de Gestión Humana → un caso de la línea «Gestión de usuarios», con su historial como notas. */
    private function migrarSolicitudes(): void
    {
        $lim = null;
        try {
            $cfg = ConfiguracionTiServicio::todo();
            $y = (int) date('Y');
            $lim = new LimitesSlaServicio(new CalendarioLaboralServicio($cfg, ConfiguracionTiServicio::festivos([$y - 1, $y, $y + 1], $cfg)), $cfg);
        } catch (Throwable) {
            // sin configuración los límites quedan vacíos
        }

        foreach (DB::table('GH_SOLICITUDES_TI')->whereNull('GHST_FECHAELIMINADO')->orderBy('GHST_ID')->get() as $g) {
            $ingreso = $g->GHST_TIPO !== 'RETIRO';
            $empresa = self::EMPRESA[$g->GHST_EMPRESA] ?? ConfiguracionTiServicio::empresaCanonica($g->GHST_EMPRESA);
            $fecha = $g->GHST_FECHA ? substr((string) $g->GHST_FECHA, 0, 10) : null;
            $datos = array_filter([
                'tipo' => $g->GHST_TIPO, 'codigo_gh' => 'GH-'.str_pad((string) $g->GHST_ID, 4, '0', STR_PAD_LEFT),
                'cedula' => $g->GHST_CEDULA, 'nombre' => $g->GHST_NOMBRE, 'empresa' => $empresa, 'ciudad' => $g->GHST_CIUDAD, 'cargo' => $g->GHST_CARGO,
                'fecha' => $fecha, 'celular' => $g->GHST_CELULAR, 'jefe' => $g->GHST_JEFE, 'comentario' => $g->GHST_COMENTARIO,
                'reemplaza' => $g->GHST_REEMPLAZATERC || $g->GHST_REEMPLAZANOMBRE ? array_filter(['terc_id' => $g->GHST_REEMPLAZATERC ? (int) $g->GHST_REEMPLAZATERC : null,
                    'nombre' => $g->GHST_REEMPLAZANOMBRE, 'cargo' => $g->GHST_REEMPLAZACARGO, 'correo' => $g->GHST_REEMPLAZACORREO]) : null,
                'correo_solicitado' => $g->GHST_CORREOSOLICITADO, 'correo_actual' => $g->GHST_CORREOACTUAL, 'equipo' => $g->GHST_EQUIPO,
                'sistemas' => json_decode((string) $g->GHST_SISTEMAS, true) ?: null,
                'correo_asignado' => $g->GHST_CORREOASIGNADO, 'sistemas_entregados' => json_decode((string) $g->GHST_SISTEMASENTREGADOS, true) ?: null,
                'respuesta' => $g->GHST_RESPUESTA, 'respuesta_para' => $g->GHST_RESPUESTAPARA, 'respuesta_envio' => $g->GHST_RESPUESTAENVIO,
                'resultado' => ['COMPLETADA' => 'completada', 'RECHAZADA' => 'rechazada', 'ANULADA' => 'anulada'][$g->GHST_ESTADO] ?? null,
                'motivo' => $g->GHST_MOTIVO,
                'efecto_aplicado' => $g->GHST_ESTADO === 'COMPLETADA' ? (string) $g->GHST_FECHACIERRE : null,
            ], fn ($v) => $v !== null && $v !== '' && $v !== []);

            $tipoTxt = ['REEMPLAZO' => 'Ingreso · reemplazo', 'CARGO_NUEVO' => 'Ingreso · cargo nuevo', 'RETIRO' => 'Retiro'][$g->GHST_TIPO] ?? $g->GHST_TIPO;
            $desc = [$tipoTxt.' de '.$g->GHST_NOMBRE.' (C.C. '.$g->GHST_CEDULA.')', 'Empresa: '.$empresa.($g->GHST_CIUDAD ? ' · '.$g->GHST_CIUDAD : ''),
                ($ingreso ? 'Fecha de ingreso: ' : 'Fecha de retiro: ').$fecha];
            if ($g->GHST_CARGO) {
                $desc[] = 'Cargo: '.$g->GHST_CARGO;
            }
            if ($g->GHST_REEMPLAZANOMBRE) {
                $desc[] = 'Reemplaza a: '.$g->GHST_REEMPLAZANOMBRE.($g->GHST_REEMPLAZACORREO ? ' ('.$g->GHST_REEMPLAZACORREO.')' : '');
            }
            if ($g->GHST_COMENTARIO) {
                $desc[] = 'Comentario: '.$g->GHST_COMENTARIO;
            }
            $desc[] = 'Migrada de la solicitud '.$datos['codigo_gh'].' de Gestión Humana.';

            $estado = self::ESTADO[$g->GHST_ESTADO] ?? 'nueva';
            $creado = new DateTimeImmutable((string) $g->GHST_FECHACREADO);
            $l = $lim?->limites('Media', $creado);
            $venceSol = $l['resolucion'] ?? null;
            if ($fecha) {
                $f = new DateTimeImmutable($fecha.($ingreso ? ' 08:00:00' : ' 18:00:00'));
                $venceSol = $venceSol && $venceSol > $f ? $venceSol : $f;
            }
            $cerrado = $g->GHST_FECHACIERRE ?: ($estado === 'cerrada' ? $g->GHST_FECHAMODIFICADO : null);
            $id = (int) DB::table('TIC_SOLICITUDES')->insertGetId([
                'TISO_TITULO' => mb_substr($tipoTxt.' · '.$g->GHST_NOMBRE, 0, 300), 'TISO_DESCRIPCION' => implode("\n", $desc),
                'TISO_ORIGEN' => 'formulario', 'TISO_EMPRESA' => $empresa, 'EMPL_ID' => ConfiguracionTiServicio::emplId($empresa) ?? ($g->EMPL_ID ?: null),
                'TISO_LINEA' => PlataformaTiCatalogo::LINEA_USUARIOS, 'TISO_TIPO' => $ingreso ? PlataformaTiCatalogo::TIPO_INGRESO : PlataformaTiCatalogo::TIPO_RETIRO,
                'TISO_PRIORIDAD' => 'media', 'TISO_ESTADO' => $estado,
                'USER_ID' => $g->GHST_SOLICITANTE, 'TISO_SOLICITANTENOMBRE' => $g->GHST_SOLICITANTENOMBRE, 'TISO_SOLICITANTECORREO' => $g->GHST_SOLICITANTECORREO,
                'TISO_ASIGNADO' => $g->GHST_ATIENDE, 'TISO_FECHAASIGNADO' => $g->GHST_ATIENDE ? ($g->GHST_FECHATOMADA ?: $g->GHST_FECHAMODIFICADO) : null,
                'TISO_FECHAPRIMERARESPUESTA' => $g->GHST_FECHATOMADA ?: ($cerrado ?: null),
                'TISO_FECHARESOLUCION' => $estado === 'cerrada' ? $cerrado : null, 'TISO_FECHACIERRE' => $estado === 'cerrada' ? $cerrado : null,
                'TISO_VENCERESPUESTA' => isset($l['respuesta']) ? $l['respuesta']->format('Y-m-d H:i:s') : null,
                'TISO_VENCESOLUCION' => $venceSol?->format('Y-m-d H:i:s'),
                'TISO_REINCIDENTE' => false, 'TISO_REAPERTURAS' => 0,
                'TERC_ID' => $g->TERC_ID, 'TISO_DATOS' => json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'TISO_CREADOPOR' => $g->GHST_CREADOPOR ?: 'SYSTEM', 'TISO_FECHACREADO' => $g->GHST_FECHACREADO,
                'TISO_MODIFICADOPOR' => $g->GHST_MODIFICADOPOR, 'TISO_FECHAMODIFICADO' => $g->GHST_FECHAMODIFICADO,
            ], 'TISO_ID');

            $nombres = ['PENDIENTE' => 'Pendiente', 'EN_PROCESO' => 'En proceso', 'COMPLETADA' => 'Completada', 'RECHAZADA' => 'Rechazada', 'ANULADA' => 'Anulada'];
            foreach (DB::table('GH_SOLICITUDES_TI_HISTORIAL')->where('GHST_ID', $g->GHST_ID)->orderBy('GHSH_ID')->get() as $h) {
                DB::table('TIC_SOLICITUDES_NOTAS')->insert([
                    'TISO_ID' => $id, 'USER_ID' => $h->USER_ID, 'TISN_TIPO' => 'estado', 'TISN_AUTORNOMBRE' => $h->GHSH_AUTOR,
                    'TISN_TEXTO' => 'Gestión Humana · '.($nombres[$h->GHSH_ESTADO] ?? $h->GHSH_ESTADO).($h->GHSH_NOTA ? ': '.$h->GHSH_NOTA : '').($h->GHSH_AUTOR ? ' ('.$h->GHSH_AUTOR.')' : ''),
                    'TISN_CREADOPOR' => $h->GHSH_CREADOPOR ?: 'SYSTEM', 'TISN_FECHACREADO' => $h->GHSH_FECHACREADO,
                ]);
            }
            if (in_array($g->GHST_ESTADO, ['RECHAZADA', 'ANULADA'], true)) {
                DB::table('TIC_SOLICITUDES_NOTAS')->insert([
                    'TISO_ID' => $id, 'TISN_TIPO' => 'comentario', 'TISN_AUTORNOMBRE' => 'Sistema',
                    'TISN_TEXTO' => 'Solicitud '.mb_strtolower($nombres[$g->GHST_ESTADO]).' en Gestión Humana'.($g->GHST_MOTIVO ? ': '.$g->GHST_MOTIVO : '.'),
                    'TISN_CREADOPOR' => 'SYSTEM', 'TISN_FECHACREADO' => $cerrado ?: now(),
                ]);
            }
        }
    }

    public function down(): void
    {
        // Tablas de Gestión Humana vacías (la estructura de 2026_12_05_000001); los casos migrados se quedan en TIC_SOLICITUDES.
        if (! Schema::hasTable('GH_SOLICITUDES_TI')) {
            Schema::create('GH_SOLICITUDES_TI', function (Blueprint $t) {
                $t->increments('GHST_ID');
                $t->string('GHST_TIPO', 20);
                $t->string('GHST_ESTADO', 20)->default('PENDIENTE');
                $t->unsignedInteger('TERC_ID')->nullable();
                $t->string('GHST_CEDULA', 20);
                $t->string('GHST_NOMBRE', 150);
                $t->string('GHST_EMPRESA', 80);
                $t->unsignedInteger('EMPL_ID')->nullable();
                $t->string('GHST_CIUDAD', 80)->nullable();
                $t->string('GHST_CARGO', 150)->nullable();
                $t->date('GHST_FECHA');
                $t->string('GHST_CELULAR', 30)->nullable();
                $t->string('GHST_JEFE', 150)->nullable();
                $t->text('GHST_COMENTARIO')->nullable();
                $t->unsignedInteger('GHST_REEMPLAZATERC')->nullable();
                $t->string('GHST_REEMPLAZANOMBRE', 150)->nullable();
                $t->string('GHST_REEMPLAZACARGO', 150)->nullable();
                $t->string('GHST_REEMPLAZACORREO', 150)->nullable();
                $t->string('GHST_CORREOSOLICITADO', 150)->nullable();
                $t->string('GHST_CORREOACTUAL', 150)->nullable();
                $t->string('GHST_EQUIPO', 20)->nullable();
                $t->json('GHST_SISTEMAS')->nullable();
                $t->unsignedBigInteger('GHST_SOLICITANTE')->nullable();
                $t->string('GHST_SOLICITANTENOMBRE', 150)->nullable();
                $t->string('GHST_SOLICITANTECORREO', 150)->nullable();
                $t->unsignedBigInteger('GHST_ATIENDE')->nullable();
                $t->timestamp('GHST_FECHATOMADA')->nullable();
                $t->timestamp('GHST_FECHACIERRE')->nullable();
                $t->string('GHST_CORREOASIGNADO', 150)->nullable();
                $t->json('GHST_SISTEMASENTREGADOS')->nullable();
                $t->text('GHST_RESPUESTA')->nullable();
                $t->string('GHST_RESPUESTAPARA', 500)->nullable();
                $t->string('GHST_RESPUESTAENVIO', 300)->nullable();
                $t->text('GHST_MOTIVO')->nullable();
                $this->setTraza($t, 'GHST');
            });
        }
        if (! Schema::hasTable('GH_SOLICITUDES_TI_HISTORIAL')) {
            Schema::create('GH_SOLICITUDES_TI_HISTORIAL', function (Blueprint $t) {
                $t->increments('GHSH_ID');
                $t->unsignedInteger('GHST_ID');
                $t->string('GHSH_ESTADOANTES', 20)->nullable();
                $t->string('GHSH_ESTADO', 20);
                $t->text('GHSH_NOTA')->nullable();
                $t->unsignedBigInteger('USER_ID')->nullable();
                $t->string('GHSH_AUTOR', 150)->nullable();
                $this->setTraza($t, 'GHSH');
                $t->foreign('GHST_ID')->references('GHST_ID')->on('GH_SOLICITUDES_TI');
            });
        }
        $this->crearPermisos([self::ATENDER => 'Atender las solicitudes de usuario de Gestión Humana (TI)'],
            ['ti-admin' => [self::ATENDER], 'ti-equipo' => [self::ATENDER], 'admin' => [self::ATENDER]]);

        DB::table('TIC_CATALOGOS')->where(fn ($q) => $q->where('TICT_LISTA', 'LineaSoporte')->where('TICT_VALOR', PlataformaTiCatalogo::LINEA_USUARIOS))
            ->orWhere(fn ($q) => $q->where('TICT_LISTA', 'Tipo')->whereIn('TICT_VALOR', [PlataformaTiCatalogo::TIPO_INGRESO, PlataformaTiCatalogo::TIPO_RETIRO]))->delete();
        foreach ([['TIC_DIRECTORIO', 'TERC_ID'], ['TIC_SOLICITUDES', 'TISO_DATOS'], ['TIC_SOLICITUDES', 'TERC_ID']] as [$tabla, $col]) {
            if (Schema::hasColumn($tabla, $col)) {
                Schema::table($tabla, function (Blueprint $t) use ($col) {
                    if ($col === 'TERC_ID') {
                        $t->dropIndex([$col]);
                    }
                    $t->dropColumn($col);
                });
            }
        }
    }
};

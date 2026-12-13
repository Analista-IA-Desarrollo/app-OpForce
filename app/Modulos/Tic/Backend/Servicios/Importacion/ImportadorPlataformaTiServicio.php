<?php

namespace App\Modulos\Tic\Backend\Servicios\Importacion;

use App\Modulos\Infraestructura\Backend\Servicios\InfraestructuraServicio;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\CostoCasoServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\EncuestaServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\PresupuestoServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\ReincidenciaServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Throwable;

/**
 * Importa la Plataforma TI desde el .xlsx del Sheet (§1.24). Idempotente: busca por *_CODIGOPTI (o por la clave
 * natural: correo, NIT, lista+valor…) y actualiza; nunca duplica. Con $simular todo corre dentro de una transacción
 * que se deshace al final, así el reporte de --dry-run cuenta exactamente lo que haría.
 *
 * Entradas: libro principal (pestañas de SCHEMA) y, opcionales, el libro de presupuesto (pestañas por compañía +
 * FACTURAS), el inventario FOR-TI-004 y el directorio CORREOS CORPORATIVOS. Si esas hojas vienen dentro del libro
 * principal también se leen de ahí.
 */
class ImportadorPlataformaTiServicio
{
    public const AUTOR = 'PLATAFORMA-TI';

    public const PASOS = ['Config', 'Catalogos', 'Usuarios', 'Inventario', 'Casos', 'Proyectos', 'Tareas', 'Requerimientos', 'Comentarios', 'InvHistorial', 'Mantenimientos',
        'Cobertura', 'IndHistorial', 'Proveedores', 'EncRondas', 'EncRespuestas', 'Documentos', 'Presupuesto', 'FACTURAS', 'Notificaciones', 'Directorio', 'Avisos'];

    public array $reporte = ['pestanas' => [], 'avisos' => [], 'correosSinUsuario' => [], 'empresasSinEmpleador' => [], 'fechasNoReconocidas' => [], 'usuariosCreados' => []];

    protected ConversionTi $cv;

    protected array $usuarios = [];        // correo → id

    protected array $nombres = [];         // nombre (normalizado) → correo (hoja Usuarios)

    protected array $casos = [];           // C-0001 → TISO_ID

    protected array $proyectos = [];       // P-0001 → [TIPR_ID, EMPL_ID, Empresa, Linea]

    protected array $tareas = [];          // T-0001 → TIPT_ID

    protected array $equipos = [];         // EQ-0001 → ACFI_ID

    protected array $mants = [];           // MT-0001 → INMA_ID

    protected array $rondas = [];          // ER-0001 → TIEN_ID

    protected array $roles = [];

    protected string $ahora;

    protected ?int $anio = null;

    public function __construct(
        protected LectorLibro $libro,
        protected ?LectorLibro $presupuesto = null,
        protected ?LectorLibro $inventario = null,
        protected ?LectorLibro $directorio = null,
        protected array $solo = [],
    ) {
        $this->cv = new ConversionTi;
        $this->ahora = now()->format('Y-m-d H:i:s');
    }

    /* ================================================================ general */

    public function ejecutar(bool $simular = false, ?int $anioPresupuesto = null): array
    {
        $this->anio = $anioPresupuesto;
        $this->validar();
        DB::beginTransaction();
        try {
            foreach (self::PASOS as $paso) {
                if ($this->solo && ! in_array($paso, $this->solo, true) && ! in_array($paso, ['Usuarios'], true)) {
                    $this->precargar($paso);

                    continue;
                }
                $this->{'paso'.$paso}();
            }
            $simular ? DB::rollBack() : DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            throw $e;
        }
        Cache::forget(ConfiguracionTiServicio::CACHE);
        $this->reporte['fechasNoReconocidas'] = array_slice(array_values(array_unique($this->cv->fechasRaras)), 0, 50);
        $this->reporte['correosSinUsuario'] = array_values(array_unique($this->reporte['correosSinUsuario']));
        $this->reporte['empresasSinEmpleador'] = array_values(array_unique($this->reporte['empresasSinEmpleador']));
        sort($this->reporte['correosSinUsuario']);

        return $this->reporte;
    }

    /** Paso 0: encabezados de SCHEMA (orden libre) y pestañas presentes. */
    protected function validar(): void
    {
        foreach (PlataformaTiCatalogo::SCHEMA as $hoja => $cols) {
            if (! $this->libro->tiene($hoja)) {
                $this->reporte['avisos'][] = "No está la pestaña «{$hoja}»: se omite.";

                continue;
            }
            $t = $this->libro->tabla($hoja, $cols);
            if ($t['faltan']) {
                $this->reporte['avisos'][] = "En «{$hoja}» faltan las columnas: ".implode(', ', $t['faltan']).' (quedan vacías).';
            }
        }
    }

    /** Con --solo, carga los mapas de códigos de lo ya importado para que las referencias cruzadas funcionen. */
    protected function precargar(string $paso): void
    {
        match ($paso) {
            'Inventario' => $this->equipos = DB::table('INFRA_ESPECIFICACIONES')->whereNotNull('INES_CODIGOPTI')->pluck('ACFI_ID', 'INES_CODIGOPTI')->all(),
            'Casos' => $this->casos = DB::table('TIC_SOLICITUDES')->whereNotNull('TISO_CODIGOPTI')->pluck('TISO_ID', 'TISO_CODIGOPTI')->all(),
            'Proyectos' => $this->proyectos = DB::table('TIC_PROYECTOS')->whereNotNull('TIPR_CODIGOPTI')->get()->mapWithKeys(fn ($p) => [$p->TIPR_CODIGOPTI => [$p->TIPR_ID, $p->EMPL_ID, $p->TIPR_EMPRESA, $p->TIPR_LINEA]])->all(),
            'Tareas' => $this->tareas = DB::table('TIC_PROYECTOS_TAREAS')->whereNotNull('TIPT_CODIGOPTI')->pluck('TIPT_ID', 'TIPT_CODIGOPTI')->all(),
            'Mantenimientos' => $this->mants = DB::table('INFRA_MANTENIMIENTOS')->whereNotNull('INMA_CODIGOPTI')->pluck('INMA_ID', 'INMA_CODIGOPTI')->all(),
            'EncRondas' => $this->rondas = DB::table('TIC_ENCUESTAS')->whereNotNull('TIEN_CODIGOPTI')->pluck('TIEN_ID', 'TIEN_CODIGOPTI')->all(),
            default => null,
        };
    }

    protected function cuenta(string $hoja, string $que, int $n = 1): void
    {
        $this->reporte['pestanas'][$hoja] ??= ['leidas' => 0, 'creadas' => 0, 'actualizadas' => 0, 'omitidas' => 0];
        $this->reporte['pestanas'][$hoja][$que] += $n;
    }

    protected function tabla(string $hoja): array
    {
        $t = $this->libro->tabla($hoja, PlataformaTiCatalogo::SCHEMA[$hoja] ?? []);
        if ($t['filas']) {
            $this->cuenta($hoja, 'leidas', count($t['filas']));
        }

        return $t['filas'];
    }

    /**
     * Inserta o actualiza por una clave. Pone las trazas: creado por PLATAFORMA-TI con la fecha original.
     *
     * @return array{0:int,1:bool} [id, creado]
     */
    protected function guardar(string $tabla, string $pref, array $clave, array $datos, ?string $creado = null, ?string $modificado = null, string $hoja = ''): array
    {
        $pk = $pref.'_ID';
        $ex = DB::table($tabla)->where($clave)->value($pk);
        if ($ex) {
            DB::table($tabla)->where($pk, $ex)->update($datos + [$pref.'_MODIFICADOPOR' => self::AUTOR, $pref.'_FECHAMODIFICADO' => $modificado ?? $this->ahora, $pref.'_FECHAELIMINADO' => null, $pref.'_ELIMINADOPOR' => null]);
            $hoja && $this->cuenta($hoja, 'actualizadas');

            return [(int) $ex, false];
        }
        $id = DB::table($tabla)->insertGetId($clave + $datos + [$pref.'_CREADOPOR' => self::AUTOR, $pref.'_FECHACREADO' => $creado ?? $this->ahora, $pref.'_FECHAMODIFICADO' => $modificado], $pk);
        $hoja && $this->cuenta($hoja, 'creadas');

        return [(int) $id, true];
    }

    protected function empresa(mixed $texto): array
    {
        $e = ConfiguracionTiServicio::empresaCanonica(ConversionTi::texto($texto));
        $id = $e === '' ? null : ConfiguracionTiServicio::emplId($e);
        if ($e !== '' && ! $id) {
            $this->reporte['empresasSinEmpleador'][] = $e;
        }

        return [$e === '' ? null : mb_substr($e, 0, 80), $id];
    }

    /** users.id por correo (minúsculas); anota los que no existen. */
    protected function usuario(mixed $correo, bool $anotar = true): ?int
    {
        $c = Texto::correo($correo);
        if ($c === '') {
            return null;
        }
        if (! $this->usuarios) {
            $this->usuarios = DB::table('users')->get(['id', 'email'])->mapWithKeys(fn ($u) => [mb_strtolower($u->email) => (int) $u->id])->all();
        }
        if (! isset($this->usuarios[$c]) && $anotar) {
            $this->reporte['correosSinUsuario'][] = $c;
        }

        return $this->usuarios[$c] ?? null;
    }

    protected function rolId(string $nombre): ?int
    {
        return $this->roles[$nombre] ??= DB::table('roles')->where('name', $nombre)->where('guard_name', 'web')->value('id');
    }

    /* ======================================================= 1. Config y catálogos */

    protected function pasoConfig(): void
    {
        foreach ($this->tabla('Config') as $r) {
            $k = ConversionTi::texto($r['Clave'] ?? null, 60);
            if (! $k || in_array($k, PlataformaTiCatalogo::CONFIG_NO_IMPORTAR, true) || str_starts_with($k, 'acceso_clave')) {
                $this->cuenta('Config', 'omitidas');

                continue;
            }
            $v = $r['Valor'] ?? null;
            $v = $v instanceof \DateTimeInterface ? $v->format('Y-m-d') : ConversionTi::texto($v, 1000);
            $this->guardar('TIC_CONFIGURACION', 'TICF', ['TICF_CLAVE' => $k], ['TICF_VALOR' => $v], hoja: 'Config');
            if ($k === 'anio_presupuesto' && $v && ! $this->anio) {
                $this->anio = (int) $v;
            }
        }
    }

    protected function pasoCatalogos(): void
    {
        $orden = [];
        foreach ($this->tabla('Catalogos') as $r) {
            $l = ConversionTi::texto($r['Lista'] ?? null, 30);
            $v = ConversionTi::texto($r['Valor'] ?? null, 100);
            if (! $l || ! $v) {
                $this->cuenta('Catalogos', 'omitidas');

                continue;
            }
            $orden[$l] = ($orden[$l] ?? 0) + 1;
            $this->guardar('TIC_CATALOGOS', 'TICT', ['TICT_LISTA' => $l, 'TICT_VALOR' => $v], ['TICT_ORDEN' => $orden[$l], 'TICT_ACTIVO' => true], hoja: 'Catalogos');
        }
    }

    /* ================================================================ 2. Usuarios */

    /**
     * Resuelve cada correo en users. Si no existe se crea un usuario liviano (D4): sin contraseña utilizable,
     * entra por código al correo. Rol spatie según la hoja (ti-admin, ti-equipo, ti-gerencia, ti-solicitante).
     * TIC_PERFILES guarda línea, costo hora y si está activo en el equipo.
     */
    protected function pasoUsuarios(): void
    {
        foreach ($this->tabla('Usuarios') as $r) {
            $correo = Texto::correo($r['Email'] ?? '');
            $nombre = ConversionTi::texto($r['Nombre'] ?? null, 255) ?: ($correo ? explode('@', $correo)[0] : null);
            if (! $correo) {
                $this->cuenta('Usuarios', 'omitidas');

                continue;
            }
            $this->nombres[Texto::encabezado($nombre)] = $correo;
            $rol = ConversionTi::deLista($r['Rol'] ?? '', array_keys(PlataformaTiCatalogo::ROL_A_SPATIE), 'Solicitante');
            $id = $this->usuario($correo, false);
            if (! $id) {
                $id = $this->crearUsuarioLiviano($correo, $nombre);
            }
            $rid = $this->rolId(PlataformaTiCatalogo::ROL_A_SPATIE[$rol]);
            if ($rid && ! DB::table('model_has_roles')->where(['role_id' => $rid, 'model_id' => $id, 'model_type' => 'App\Models\User'])->exists()) {
                DB::table('model_has_roles')->insert(['role_id' => $rid, 'model_id' => $id, 'model_type' => 'App\Models\User']);
            }
            $this->guardar('TIC_PERFILES', 'TIPF', ['USER_ID' => $id], [
                'TIPF_LINEA' => ConversionTi::texto($r['Linea'] ?? null, 150),
                'TIPF_ACTIVO' => ConversionTi::texto($r['Activo'] ?? null) !== 'No',
                'TIPF_COSTOHORA' => max(0, Texto::numero($r['CostoHora'] ?? 0)),
            ], hoja: 'Usuarios');
        }
        if (class_exists(PermissionRegistrar::class)) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    protected function crearUsuarioLiviano(string $correo, ?string $nombre): int
    {
        $username = $correo;
        if (DB::table('users')->where('username', $username)->exists()) {
            $username = mb_substr($correo, 0, 240).'-pti';
        }
        $id = (int) DB::table('users')->insertGetId([
            'name' => $nombre ?: $correo, 'username' => $username, 'email' => $correo,
            'cedula' => 'PTI-'.substr(hash('sha256', $correo), 0, 16),
            'password' => Hash::make(Str::random(40)), // sin contraseña utilizable: entra por código al correo (D4)
            'USER_CREADOPOR' => self::AUTOR, 'USER_FECHACREADO' => $this->ahora,
        ], 'id');
        $this->usuarios[$correo] = $id;
        $this->reporte['usuariosCreados'][] = $correo;
        $rid = $this->rolId('ti-solicitante');
        if ($rid) {
            DB::table('model_has_roles')->insertOrIgnore(['role_id' => $rid, 'model_id' => $id, 'model_type' => 'App\Models\User']);
        }

        return $id;
    }

    /** Correo de una persona escrita por nombre (Autor de comentarios, IngresoPor…). */
    protected function correoDeNombre(?string $nombre): ?string
    {
        return $nombre ? ($this->nombres[Texto::encabezado($nombre)] ?? null) : null;
    }

    /* ============================================================== 3. Inventario */

    protected function pasoInventario(): void
    {
        $hoja = 'Inventario';
        if ($this->inventario || $this->libro->tiene('FOR-TI-004')) {
            $lib = $this->inventario ?? $this->libro;
            $nom = $lib->tiene('FOR-TI-004') ? 'FOR-TI-004' : $lib->nombres()[0];
            $filas = $this->cv->tablaForTi004($lib->filas($nom));
            $hoja = 'FOR-TI-004';
            $this->cuenta($hoja, 'leidas', count($filas));
        } else {
            $filas = $this->tabla('Inventario');
        }
        if (! $filas) {
            return;
        }
        $grupo = InfraestructuraServicio::grupoTi()->ACGR_ID;
        $max = (int) DB::table('INFRA_ESPECIFICACIONES')->where('INES_CODIGOPTI', 'like', 'EQ-%')->selectRaw('max(substring("INES_CODIGOPTI" from 4)::int) m')->value('m');
        foreach ($filas as $r) {
            $id = ConversionTi::texto($r['ID'] ?? null, 12);
            if ($id && preg_match('/^EQ-(\d+)$/', $id, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }
        $tiposZ = PlataformaTiCatalogo::INV_TIPO_A_ZAFORA;
        foreach ($filas as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12) ?: 'EQ-'.str_pad((string) ++$max, 4, '0', STR_PAD_LEFT); // invAsegurarIdsExterno_
            $tipo = ConversionTi::deLista($r['Tipo'] ?? '', PlataformaTiCatalogo::INV_TIPOS, ConversionTi::texto($r['Tipo'] ?? null) ?? '');
            $estado = ConversionTi::deLista($r['Estado'] ?? '', PlataformaTiCatalogo::INV_ESTADOS, 'Activo');
            [$acfiEstado, $tecnico] = PlataformaTiCatalogo::INV_ESTADO_A_ZAFORA[$estado];
            [$empresa, $empl] = $this->empresa($r['Empresa'] ?? null);
            $marca = ConversionTi::texto($r['Marca'] ?? null, 50);
            $modelo = ConversionTi::texto($r['Modelo'] ?? null, 50);
            $serial = ConversionTi::texto($r['Serial'] ?? null, 50);
            $serial = $serial ? mb_strtoupper(preg_replace('/\s+/', '', $serial)) : null;
            $acfi = [
                'ACFI_DESCRIPCION' => mb_substr(trim($tipo.' · '.trim($marca.' '.$modelo), ' ·') ?: 'Equipo de TI', 0, 100),
                'ACFI_MARCA' => $marca, 'ACFI_MODELO' => $modelo, 'ACFI_SERIAL' => $serial,
                'ACFI_ESTADO' => $acfiEstado, 'EMPL_ID' => $empl, 'ACGR_ID' => $grupo,
                'ACFI_FECHACOMPRA' => $this->cv->dia($r['FechaFactura'] ?? null, true, "$hoja $cod FechaFactura"),
                'ACFI_PRECIOCOMPRA' => ($v = ConversionTi::invDinero($r['ValorCompra'] ?? 0)) > 0 && $v < 2e9 ? (int) round($v) : null,
                'ACFI_FECHAULTIMOMTTO' => $this->cv->dia($r['UltMantenimiento'] ?? null, true, "$hoja $cod UltMantenimiento"),
                'ACFI_OBSERVACIONES' => ConversionTi::texto($r['Observaciones'] ?? null, 1000),
                'ACFI_FECHABAJA' => $acfiEstado === 'BAJA' ? ($this->cv->dia($r['Actualizado'] ?? null) ?? null) : null,
            ];
            $ines = [
                'INES_TIPO' => $tiposZ[$tipo] ?? 'otro', 'INES_ESTADOTECNICO' => $tecnico, 'INES_ESTADOPTI' => $estado, 'INES_EMPRESATEXTO' => $empresa,
                'INES_CIUDAD' => ConversionTi::texto($r['Ciudad'] ?? null, 60), 'INES_PROCESO' => ConversionTi::texto($r['Proceso'] ?? null, 80),
                'INES_CARGO' => ConversionTi::texto($r['Cargo'] ?? null, 100), 'INES_USUARIONOMBRE' => ConversionTi::texto($r['Usuario'] ?? null, 150),
                'INES_USUARIOANTERIOR' => ConversionTi::texto($r['UsuarioAnterior'] ?? null, 150), 'INES_USUARIOCORREO' => Texto::correo($r['Correo'] ?? '') ?: null,
                'INES_ETIQUETA' => ConversionTi::texto($r['Etiqueta'] ?? null, 40), 'INES_SISTEMAOPERATIVO' => ConversionTi::texto($r['SO'] ?? null, 60),
                'INES_HOSTNAME' => ConversionTi::texto($r['NombreEquipo'] ?? null, 60), 'INES_PROCESADOR' => ConversionTi::texto($r['Procesador'] ?? null, 100),
                'INES_RAMGB' => ($x = ConversionTi::invGb($r['RamGB'] ?? 0)) > 0 ? $x : null, 'INES_DISCOGB' => ($x = ConversionTi::invGb($r['DiscoGB'] ?? 0)) > 0 ? $x : null,
                'INES_TIPODISCO' => ConversionTi::deLista($r['TipoDisco'] ?? '', ['Sólido', 'Mecánico'], '') ?: null,
                'INES_ANTIVIRUS' => ($a = ConversionTi::texto($r['Antivirus'] ?? null)) === null ? null : Texto::siNo($a),
                'INES_OFFICE' => ConversionTi::texto($r['Office'] ?? null, 60), 'INES_CUENTA' => ConversionTi::texto($r['Cuenta'] ?? null, 150),
                'INES_ANYDESK' => ConversionTi::texto($r['AnyDesk'] ?? null, 40), 'INES_CARGADORMODELO' => ConversionTi::texto($r['CargadorModelo'] ?? null, 60),
                'INES_CARGADORSERIAL' => ConversionTi::texto($r['CargadorSerial'] ?? null, 60), 'INES_LINEA' => ConversionTi::texto($r['Celular'] ?? null, 20),
                'INES_FORMACOMPRA' => ConversionTi::texto($r['FormaCompra'] ?? null, 20), 'INES_PROVEEDORNOMBRE' => ConversionTi::texto($r['Proveedor'] ?? null, 150),
                'INES_FACTURA' => ConversionTi::texto($r['Factura'] ?? null, 40), 'INES_INGRESOPOR' => ConversionTi::texto($r['IngresoPor'] ?? null, 150),
                'INES_FECHAINGRESO' => $this->cv->dia($r['FechaIngreso'] ?? null, true, "$hoja $cod FechaIngreso"),
            ];
            $existe = DB::table('INFRA_ESPECIFICACIONES')->where('INES_CODIGOPTI', $cod)->value('ACFI_ID');
            $mod = $this->cv->ts($r['Actualizado'] ?? null);
            if ($existe) {
                DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $existe)->update($acfi + ['ACFI_MODIFICADOPOR' => self::AUTOR, 'ACFI_FECHAMODIFICADO' => $mod ?? $this->ahora]);
                DB::table('INFRA_ESPECIFICACIONES')->where('ACFI_ID', $existe)->update($ines + ['INES_MODIFICADOPOR' => self::AUTOR, 'INES_FECHAMODIFICADO' => $mod ?? $this->ahora, 'INES_FECHAELIMINADO' => null]);
                $this->cuenta($hoja, 'actualizadas');
                $this->equipos[$cod] = (int) $existe;

                continue;
            }
            $acfiId = (int) DB::table('ACTIVOS_FICHAS')->insertGetId($acfi + [
                'ACFI_CODIGO' => InfraestructuraServicio::siguienteCodigo(), 'ACFI_CREADOPOR' => self::AUTOR,
                'ACFI_FECHACREADO' => $this->cv->ts($r['FechaIngreso'] ?? null) ?? $this->ahora, 'ACFI_FECHAMODIFICADO' => $mod,
            ], 'ACFI_ID');
            DB::table('INFRA_ESPECIFICACIONES')->insert($ines + ['ACFI_ID' => $acfiId, 'INES_CODIGOPTI' => $cod, 'INES_CREADOPOR' => self::AUTOR, 'INES_FECHACREADO' => $this->ahora, 'INES_FECHAMODIFICADO' => $mod]);
            $this->cuenta($hoja, 'creadas');
            $this->equipos[$cod] = $acfiId;
        }
    }

    /* ================================================================== 4-6. Casos */

    protected function pasoCasos(): void
    {
        $filas = $this->tabla('Casos');
        $estados = PlataformaTiCatalogo::ESTADO_CASO_A_ZAFORA;
        foreach ($filas as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            if (! $cod) {
                $this->cuenta('Casos', 'omitidas');

                continue;
            }
            [$empresa, $empl] = $this->empresa($r['Empresa'] ?? null);
            $solCorreo = Texto::correo($r['EmailSolicitante'] ?? '');
            $resCorreo = Texto::correo($r['Responsable'] ?? '');
            $estado = ConversionTi::deLista($r['Estado'] ?? '', PlataformaTiCatalogo::ESTADOS_CASO, 'Nuevo');
            $cal = (int) Texto::numero($r['Calificacion'] ?? 0);
            $equipo = ConversionTi::texto($r['EquipoID'] ?? null);
            $origen = mb_strtolower((string) ConversionTi::texto($r['Origen'] ?? null));
            $d = [
                'TISO_TITULO' => ConversionTi::texto($r['Asunto'] ?? null, 300) ?? '(sin asunto)', 'TISO_DESCRIPCION' => ConversionTi::texto($r['Descripcion'] ?? null),
                'TISO_PRIORIDAD' => ConversionTi::prioridad($r['Prioridad'] ?? 'Media'), 'TISO_ESTADO' => $estados[$estado],
                'USER_ID' => $this->usuario($solCorreo), 'TISO_ASIGNADO' => $this->usuario($resCorreo), 'EMPL_ID' => $empl, 'TISO_EMPRESA' => $empresa,
                'TISO_ORIGEN' => $origen === 'formulario' ? 'formulario' : ($origen === '' ? null : 'manual'),
                'TISO_LINEA' => ConversionTi::texto($r['Linea'] ?? null, 80), 'TISO_SOLICITANTENOMBRE' => ConversionTi::texto($r['Solicitante'] ?? null, 150),
                'TISO_SOLICITANTECORREO' => $solCorreo ?: null, 'TISO_RESPONSABLECORREO' => $resCorreo ?: null,
                'TISO_FECHAASIGNADO' => $this->cv->ts($r['Asignado'] ?? null, "Casos $cod Asignado"),
                'TISO_FECHAPRIMERARESPUESTA' => $this->cv->ts($r['PrimeraRespuesta'] ?? null, "Casos $cod PrimeraRespuesta"),
                'TISO_FECHARESOLUCION' => $this->cv->ts($r['Resuelto'] ?? null, "Casos $cod Resuelto"),
                'TISO_REINCIDENTE' => ReincidenciaServicio::marcado(ConversionTi::texto($r['Reincidente'] ?? null)) || Texto::siNo($r['Reincidente'] ?? ''),
                'TISO_VENCERESPUESTA' => $this->cv->ts($r['LimiteRespuesta'] ?? null, "Casos $cod LimiteRespuesta"),
                'TISO_VENCESOLUCION' => $this->cv->ts($r['LimiteResolucion'] ?? null, "Casos $cod LimiteResolucion"),
                'TISO_ALERTARESP' => $this->cv->ts($r['AlertaResp'] ?? null), 'TISO_ALERTASLA' => $this->cv->ts($r['AlertaSLA'] ?? null),
                'TISO_ALERTAPREVRESP' => $this->cv->ts($r['AlertaPrevResp'] ?? null), 'TISO_ALERTAPREVSLA' => $this->cv->ts($r['AlertaPrevSLA'] ?? null),
                'TISO_CLIENTE' => ConversionTi::texto($r['Cliente'] ?? null, 100), 'TISO_NEGOCIO' => ConversionTi::texto($r['Negocio'] ?? null, 100), 'TISO_TIPO' => ConversionTi::texto($r['Tipo'] ?? null, 100),
                'TISO_FECHAINICIO' => $this->cv->ts($r['Inicio'] ?? null, "Casos $cod Inicio"),
                'TISO_HORAS' => Texto::numero($r['Horas'] ?? 0), 'TISO_COSTOHORA' => Texto::numero($r['CostoHora'] ?? 0), 'TISO_COSTO' => Texto::numero($r['Costo'] ?? 0),
                'TISO_FECHACIERRE' => $this->cv->ts($r['Cerrado'] ?? null, "Casos $cod Cerrado"),
                'TISO_CALIFICACION' => $cal > 0 ? min(5, $cal) : null, 'TISO_REAPERTURAS' => max(0, (int) Texto::numero($r['Reaperturas'] ?? 0)),
                'TISO_CAIDADESDE' => $this->cv->ts($r['CaidaDesde'] ?? null), 'TISO_CAIDAHASTA' => $this->cv->ts($r['CaidaHasta'] ?? null),
                'ACFI_ID' => $equipo ? ($this->equipos[$equipo] ?? null) : null,
            ];
            if ($equipo && ! $d['ACFI_ID']) {
                $this->reporte['avisos'][] = "Casos $cod: el equipo $equipo no está en el inventario.";
            }
            [$id] = $this->guardar('TIC_SOLICITUDES', 'TISO', ['TISO_CODIGOPTI' => $cod], $d, $this->cv->ts($r['Creado'] ?? null, "Casos $cod Creado"), $this->cv->ts($r['Actualizado'] ?? null), 'Casos');
            $this->casos[$cod] = $id;
        }
        // 2.ª pasada: caso relacionado
        foreach ($filas as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            $rel = ConversionTi::texto($r['CasoRelacionado'] ?? null);
            if ($cod && isset($this->casos[$cod])) {
                $relId = $rel ? ($this->casos[$rel] ?? null) : null;
                if ($rel && ! $relId) {
                    $this->reporte['avisos'][] = "Casos $cod: el caso relacionado $rel no existe.";
                }
                DB::table('TIC_SOLICITUDES')->where('TISO_ID', $this->casos[$cod])->update(['TISO_RELACIONADO' => $relId]);
            }
        }
        // adjuntos: una línea 'nombre|url' por archivo → TIC_ADJUNTOS con el enlace original
        foreach ($filas as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            if (! $cod || ! isset($this->casos[$cod])) {
                continue;
            }
            foreach (ConversionTi::adjuntos($r['Adjuntos'] ?? '') as $a) {
                $this->cuenta('Casos.Adjuntos', 'leidas');
                $this->guardar('TIC_ADJUNTOS', 'TIAJ', ['TISO_ID' => $this->casos[$cod], 'TIAJ_NOMBRE' => mb_substr($a['nombre'], 0, 200)], ['TIAJ_URLEXTERNA' => $a['url'] ? mb_substr($a['url'], 0, 500) : null], hoja: 'Casos.Adjuntos');
            }
        }
    }

    /* ============================================== 7. Proyectos, tareas, requerimientos */

    protected function pasoProyectos(): void
    {
        foreach ($this->tabla('Proyectos') as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            if (! $cod) {
                $this->cuenta('Proyectos', 'omitidas');

                continue;
            }
            [$empresa, $empl] = $this->empresa($r['Empresa'] ?? null);
            $resp = Texto::correo($r['Responsable'] ?? '');
            $estado = ConversionTi::deLista($r['Estado'] ?? '', PlataformaTiCatalogo::ESTADOS_PROYECTO, 'Planeado');
            $linea = ConversionTi::texto($r['Linea'] ?? null, 30);
            $d = [
                'TIPR_NOMBRE' => ConversionTi::texto($r['Nombre'] ?? null, 150) ?? '(sin nombre)', 'TIPR_DESCRIPCION' => ConversionTi::texto($r['Descripcion'] ?? null),
                'EMPL_ID' => $empl, 'TIPR_EMPRESA' => $empresa, 'TIPR_LINEA' => $linea, 'TIPR_RESPONSABLE' => $this->usuario($resp), 'TIPR_RESPONSABLECORREO' => $resp ?: null,
                'TIPR_ESTADO' => $estado, 'TIPR_FASE' => PlataformaTiCatalogo::FASE_POR_ESTADO_PROYECTO[$estado], 'TIPR_PRIORIDAD' => ConversionTi::prioridad($r['Prioridad'] ?? 'Media'),
                'TIPR_FECHAINICIO' => $this->cv->dia($r['Inicio'] ?? null), 'TIPR_FECHAFINPLAN' => $this->cv->dia($r['Compromiso'] ?? null), 'TIPR_FECHAFINREAL' => $this->cv->dia($r['Cierre'] ?? null),
                'TIPR_AVANCEMANUAL' => max(0, min(100, (int) Texto::numero($r['AvanceManual'] ?? 0))),
                'TIPR_FECHAFINPLANORIGINAL' => $this->cv->dia($r['CompromisoOrig'] ?? null), 'TIPR_REPROGRAMACIONES' => max(0, (int) Texto::numero($r['Reprogramaciones'] ?? 0)),
                'TIPR_BENEFICIOMENSUAL' => min(1e12, max(0, Texto::numero($r['BeneficioMensual'] ?? 0))), 'TIPR_MINUTOSTAREA' => max(0, Texto::numero($r['MinutosTarea'] ?? 0)),
                'TIPR_VECESMES' => max(0, Texto::numero($r['VecesMes'] ?? 0)), 'TIPR_OBLIGATORIO' => Texto::siNo($r['Obligatorio'] ?? ''),
                'TIPR_COSTODIRECTO' => min(1e12, max(0, Texto::numero($r['CostoDirecto'] ?? 0))), 'TIPR_COSTOMENSUAL' => min(1e12, max(0, Texto::numero($r['CostoMensual'] ?? 0))),
                'TIPR_HORIZONTEMESES' => in_array((int) Texto::numero($r['HorizonteMeses'] ?? 12), [12, 24, 36], true) ? (int) Texto::numero($r['HorizonteMeses']) : 12,
            ];
            [$id] = $this->guardar('TIC_PROYECTOS', 'TIPR', ['TIPR_CODIGOPTI' => $cod], $d, $this->cv->ts($r['Creado'] ?? null, "Proyectos $cod Creado"), hoja: 'Proyectos');
            $this->proyectos[$cod] = [$id, $empl, $empresa, $linea];
        }
    }

    protected function pasoTareas(): void
    {
        $orden = 0;
        foreach ($this->tabla('Tareas') as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            if (! $cod) {
                $this->cuenta('Tareas', 'omitidas');

                continue;
            }
            $pcod = ConversionTi::texto($r['ProyectoID'] ?? null);
            $p = $pcod ? ($this->proyectos[$pcod] ?? null) : null;
            if ($pcod && ! $p) {
                $this->reporte['avisos'][] = "Tareas $cod: el proyecto $pcod no existe (queda como tarea suelta).";
            }
            [$empresa, $empl] = $p ? [$p[2], $p[1]] : $this->empresa($r['Empresa'] ?? null);
            $resp = Texto::correo($r['Responsable'] ?? '');
            $estado = ConversionTi::deLista($r['Estado'] ?? '', PlataformaTiCatalogo::ESTADOS_TAREA, 'Por hacer');
            $d = [
                'TIPR_ID' => $p[0] ?? null, 'TIPT_NOMBRE' => ConversionTi::texto($r['Titulo'] ?? null, 200) ?? '(sin título)', 'TIPT_RESPONSABLE' => $this->usuario($resp), 'TIPT_RESPONSABLECORREO' => $resp ?: null,
                'EMPL_ID' => $empl, 'TIPT_EMPRESA' => $empresa, 'TIPT_LINEA' => $p[3] ?? ConversionTi::texto($r['Linea'] ?? null, 30),
                'TIPT_ESTADO' => $estado, 'TIPT_HECHA' => $estado === 'Hecha', 'TIPT_PRIORIDAD' => ConversionTi::prioridad($r['Prioridad'] ?? 'Media'),
                'TIPT_SPRINT' => ConversionTi::texto($r['Sprint'] ?? null, 40), 'TIPT_FECHALIMITE' => $this->cv->dia($r['Compromiso'] ?? null), 'TIPT_FECHAHECHA' => $this->cv->dia($r['Cierre'] ?? null),
                'TIPT_DESCRIPCION' => ConversionTi::texto($r['Descripcion'] ?? null), 'TIPT_HORASEST' => max(0, min(5000, Texto::numero($r['HorasEst'] ?? 0))),
                'TIPT_FASE' => ConversionTi::texto($r['Fase'] ?? null, 30), 'TIPT_FECHAINICIO' => $this->cv->dia($r['Inicio'] ?? null), 'TIPT_ORDEN' => ++$orden,
            ];
            [$id] = $this->guardar('TIC_PROYECTOS_TAREAS', 'TIPT', ['TIPT_CODIGOPTI' => $cod], $d, $this->cv->ts($r['Creada'] ?? null, "Tareas $cod Creada"), hoja: 'Tareas');
            $this->tareas[$cod] = $id;
        }
    }

    protected function pasoRequerimientos(): void
    {
        foreach ($this->tabla('Requerimientos') as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            $p = $this->proyectos[ConversionTi::texto($r['ProyectoID'] ?? null) ?? ''] ?? null;
            if (! $cod || ! $p) {
                $this->cuenta('Requerimientos', 'omitidas');

                continue;
            }
            $t = ConversionTi::texto($r['TareaID'] ?? null);
            $this->guardar('TIC_REQUERIMIENTOS', 'TIRQ', ['TIRQ_CODIGOPTI' => $cod], [
                'TIPR_ID' => $p[0], 'TIRQ_CODIGO' => ConversionTi::texto($r['Codigo'] ?? null, 20), 'TIRQ_TIPO' => ConversionTi::deLista($r['Tipo'] ?? '', ['Funcional', 'No funcional'], 'Funcional'),
                'TIRQ_TITULO' => ConversionTi::texto($r['Titulo'] ?? null, 160) ?? '(sin título)', 'TIRQ_DESCRIPCION' => ConversionTi::texto($r['Descripcion'] ?? null, 600),
                'TIRQ_CRITERIO' => ConversionTi::texto($r['Criterio'] ?? null, 400), 'TIRQ_PRIORIDAD' => ConversionTi::texto($r['Prioridad'] ?? null, 10),
                'TIRQ_CATEGORIA' => ConversionTi::texto($r['Categoria'] ?? null, 40), 'TIPT_ID' => $t ? ($this->tareas[$t] ?? null) : null,
            ], $this->cv->ts($r['Creado'] ?? null), hoja: 'Requerimientos');
        }
    }

    /* ================================================================ 8. Comentarios */

    protected function pasoComentarios(): void
    {
        foreach ($this->tabla('Comentarios') as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            $tipo = ConversionTi::texto($r['Tipo'] ?? null);
            $ref = (string) ConversionTi::texto($r['Ref'] ?? null);
            $texto = (string) ConversionTi::texto($r['Texto'] ?? null);
            $autor = ConversionTi::texto($r['Autor'] ?? null, 150);
            $correoAutor = Texto::correo($autor) ?: $this->correoDeNombre($autor);
            $uid = $correoAutor ? $this->usuario($correoAutor, false) : null;
            $fecha = $this->cv->ts($r['Fecha'] ?? null, "Comentarios $cod Fecha");
            $publico = Texto::siNo($r['Publico'] ?? 'Sí');
            if (! $cod || $texto === '') {
                $this->cuenta('Comentarios', 'omitidas');

                continue;
            }
            if ($tipo === 'Caso' && isset($this->casos[$ref])) {
                $this->guardar('TIC_SOLICITUDES_NOTAS', 'TISN', ['TISN_CODIGOPTI' => $cod], [
                    'TISO_ID' => $this->casos[$ref], 'USER_ID' => $uid, 'TISN_AUTORNOMBRE' => $autor, 'TISN_TEXTO' => $texto,
                    'TISN_TIPO' => $autor === 'Sistema' ? 'sistema' : ($publico ? 'comentario' : 'interna'), 'TISN_EVENTO' => ReincidenciaServicio::eventoDeTexto($texto, (string) $autor),
                ], $fecha, hoja: 'Comentarios');
            } elseif (in_array($tipo, ['Proyecto', 'Tarea'], true) && ($tipo === 'Proyecto' ? isset($this->proyectos[$ref]) : isset($this->tareas[$ref]))) {
                $tid = $tipo === 'Tarea' ? $this->tareas[$ref] : null;
                $pid = $tipo === 'Proyecto' ? $this->proyectos[$ref][0] : DB::table('TIC_PROYECTOS_TAREAS')->where('TIPT_ID', $tid)->value('TIPR_ID');
                $this->guardar('TIC_PROYECTOS_NOTAS', 'TIPN', ['TIPN_CODIGOPTI' => $cod], [
                    'TIPR_ID' => $pid, 'TIPT_ID' => $tid, 'USER_ID' => $uid, 'TIPN_AUTORNOMBRE' => $autor, 'TIPN_TEXTO' => $texto, 'TIPN_PUBLICO' => $publico,
                    'TIPN_EVENTO' => str_starts_with(ltrim($texto), 'Reprogramado:') ? 'reprogramacion' : null,
                ], $fecha, hoja: 'Comentarios');
            } elseif ($tipo === 'Indicador') {
                [$ind, $ym, $emp] = array_pad(explode('|', $ref), 3, '');
                [$empresa, $empl] = $emp === '' || $emp === 'consolidado' ? [null, null] : $this->empresa($emp);
                $this->guardar('TIC_KPI_NOTAS', 'TIKN', ['TIKN_CODIGOPTI' => $cod], [
                    'TIKN_INDICADOR' => mb_substr($ind, 0, 30), 'TIKN_PERIODO' => preg_match('/^\d{4}-\d{2}$/', $ym) ? $ym : null, 'EMPL_ID' => $empl, 'TIKN_EMPRESA' => $empresa,
                    'USER_ID' => $uid, 'TIKN_AUTORNOMBRE' => $autor, 'TIKN_TEXTO' => mb_substr($texto, 0, 600),
                ], $fecha, hoja: 'Comentarios');
            } else {
                $this->cuenta('Comentarios', 'omitidas');
                $this->reporte['avisos'][] = "Comentarios $cod: no encontré el registro $tipo $ref.";
            }
        }
    }

    /* ======================================== 9. Hoja de vida y mantenimientos */

    protected function pasoInvHistorial(): void
    {
        foreach ($this->tabla('InvHistorial') as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            $eq = $this->equipos[ConversionTi::texto($r['Equipo'] ?? null) ?? ''] ?? null;
            if (! $cod || ! $eq) {
                $this->cuenta('InvHistorial', 'omitidas');

                continue;
            }
            $autor = ConversionTi::texto($r['Autor'] ?? null, 150);
            $correo = Texto::correo($autor) ?: $this->correoDeNombre($autor);
            $f = $this->cv->ts($r['Fecha'] ?? null, "InvHistorial $cod") ?? $this->ahora;
            $this->guardar('INFRA_HISTORIAL', 'INHI', ['INHI_CODIGOPTI' => $cod], [
                'ACFI_ID' => $eq, 'INHI_FECHA' => $f, 'USER_ID' => $correo ? $this->usuario($correo, false) : null, 'INHI_AUTORNOMBRE' => $autor,
                'INHI_TIPO' => ConversionTi::texto($r['Tipo'] ?? null, 15) ?? 'Edición', 'INHI_DETALLE' => ConversionTi::texto($r['Detalle'] ?? null, 500),
            ], $f, hoja: 'InvHistorial');
        }
    }

    protected function pasoMantenimientos(): void
    {
        foreach ($this->tabla('Mantenimientos') as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            $eqCod = ConversionTi::texto($r['EquipoID'] ?? null) ?? '';
            $eq = $this->equipos[$eqCod] ?? null;
            $prog = $this->cv->dia($r['Programada'] ?? null, false, "Mantenimientos $cod Programada");
            if (! $cod || ! $eq || ! $prog) {
                $this->cuenta('Mantenimientos', 'omitidas');
                $cod && $this->reporte['avisos'][] = "Mantenimientos $cod: ".(! $eq ? "el equipo $eqCod no está en el inventario." : 'sin fecha programada.');

                continue;
            }
            [$empresa, $empl] = $this->empresa($r['Empresa'] ?? null);
            $resp = Texto::correo($r['Responsable'] ?? '');
            $hora = ConversionTi::texto($r['Hora'] ?? null);
            $datos = $r['ActaDatos'] ?? null;
            $datos = is_string($datos) && $datos !== '' ? json_decode($datos, true) : null;
            $min = (int) Texto::numero($r['Minutos'] ?? 0);
            [$id] = $this->guardar('INFRA_MANTENIMIENTOS', 'INMA', ['INMA_CODIGOPTI' => $cod], [
                'ACFI_ID' => $eq, 'EMPL_ID' => $empl, 'INMA_EMPRESA' => $empresa, 'INMA_PROGRAMADA' => $prog,
                'INMA_HORA' => $hora !== null && is_numeric($hora) && $hora >= 0 && $hora <= 1439 ? (int) $hora : null,
                'INMA_HECHA' => $this->cv->dia($r['Hecha'] ?? null, false, "Mantenimientos $cod Hecha"), 'INMA_RESPONSABLE' => $this->usuario($resp), 'INMA_RESPONSABLECORREO' => $resp ?: null,
                'INMA_NOTAS' => ConversionTi::texto($r['Notas'] ?? null, 800), 'INMA_MINUTOS' => $min > 0 ? max(5, min(600, $min)) : null,
                'INMA_COSTOHORA' => Texto::numero($r['CostoHora'] ?? 0), 'INMA_COSTO' => Texto::numero($r['Costo'] ?? 0),
                'INMA_ACTAESTADO' => ConversionTi::texto($r['ActaEstado'] ?? null, 12), 'INMA_ACTAENVIADA' => $this->cv->ts($r['ActaEnviada'] ?? null),
                'INMA_ACTADATOS' => is_array($datos) ? json_encode($datos, JSON_UNESCAPED_UNICODE) : null,
            ], $this->cv->ts($r['Creado'] ?? null), hoja: 'Mantenimientos');
            $this->mants[$cod] = $id;
            // archivos (enlaces de Drive): se descargan después con tic:importar-archivos
            $archivos = [];
            if ($u = ConversionTi::texto($r['Acta'] ?? null)) {
                $archivos[] = ['acta', null, $u];
            }
            if ($u = ConversionTi::texto($r['ActaFirmada'] ?? null)) {
                $archivos[] = ['acta-firmada', null, $u];
            }
            $fotos = json_decode((string) ($r['Fotos'] ?? ''), true);
            foreach (is_array($fotos) ? $fotos : [] as $f) {
                if (! empty($f['u'])) {
                    $archivos[] = ['fotos', $f['n'] ?? null, $f['u']];
                }
            }
            foreach ($archivos as [$tipo, $nombre, $url]) {
                $this->cuenta('Mantenimientos.Archivos', 'leidas');
                $this->guardar('INFRA_MANT_ARCHIVOS', 'INMR', ['INMA_ID' => $id, 'INMR_TIPO' => $tipo, 'INMR_URLEXTERNA' => mb_substr($url, 0, 500)], [
                    'INMR_DRIVEID' => ConversionTi::driveId($url), 'INMR_VIGENTE' => true,
                ] + ($nombre ? ['INMR_ARCHIVONOMBRE' => mb_substr($nombre, 0, 255)] : []), hoja: 'Mantenimientos.Archivos');
            }
        }
    }

    /* =========================================== 10. Cobertura, KPI, encuesta, documentos */

    protected function pasoCobertura(): void
    {
        foreach ($this->tabla('Cobertura') as $r) {
            $correo = Texto::correo($r['Email'] ?? '');
            $sis = ConversionTi::texto($r['Sistema'] ?? null, 80);
            if (! $correo || ! $sis) {
                $this->cuenta('Cobertura', 'omitidas');

                continue;
            }
            $this->guardar('TIC_COBERTURA', 'TICB', ['TICB_SISTEMA' => $sis, 'TICB_CORREO' => $correo], ['USER_ID' => $this->usuario($correo), 'TICB_CODIGOPTI' => ConversionTi::texto($r['ID'] ?? null, 12)], hoja: 'Cobertura');
        }
    }

    protected function pasoIndHistorial(): void
    {
        foreach ($this->tabla('IndHistorial') as $r) {
            $ind = ConversionTi::texto($r['Indicador'] ?? null, 30);
            $per = $r['Periodo'] ?? null;
            $per = $per instanceof \DateTimeInterface ? $per->format('Y-m') : substr((string) ConversionTi::texto($per), 0, 7);
            if (! $ind || ! preg_match('/^\d{4}-\d{2}$/', $per)) {
                $this->cuenta('IndHistorial', 'omitidas');

                continue;
            }
            $emp = ConversionTi::texto($r['Empresa'] ?? null);
            [$empresa, $empl] = ! $emp || mb_strtolower($emp) === 'consolidado' ? ['consolidado', null] : $this->empresa($emp);
            $this->guardar('TIC_KPI_HISTORIAL', 'TIKH', ['TIKH_INDICADOR' => $ind, 'TIKH_ALCANCE' => $empresa, 'TIKH_PERIODO' => $per], [
                'EMPL_ID' => $empl, 'TIKH_RESULTADO' => Texto::numero($r['Resultado'] ?? 0), 'TIKH_NUMERADOR' => Texto::numero($r['Numerador'] ?? 0),
                'TIKH_DENOMINADOR' => Texto::numero($r['Denominador'] ?? 0), 'TIKH_CODIGOPTI' => ConversionTi::texto($r['ID'] ?? null, 12),
            ], hoja: 'IndHistorial');
        }
    }

    protected function pasoProveedores(): void
    {
        foreach ($this->tabla('Proveedores') as $r) {
            $nit = PresupuestoServicio::nit($r['NIT'] ?? '');
            if ($nit === '') {
                $this->cuenta('Proveedores', 'omitidas');

                continue;
            }
            $this->guardar('TIC_PROVEEDORES', 'TIPV', ['TIPV_NIT' => mb_substr($nit, 0, 20)], [
                'TIPV_NOMBRE' => ConversionTi::texto($r['Nombre'] ?? null, 200), 'TIPV_CATEGORIA' => ConversionTi::texto($r['Categoria'] ?? null, 100),
            ], modificado: $this->cv->ts($r['Actualizado'] ?? null), hoja: 'Proveedores');
        }
    }

    protected function pasoEncRondas(): void
    {
        foreach ($this->tabla('EncRondas') as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            if (! $cod) {
                $this->cuenta('EncRondas', 'omitidas');

                continue;
            }
            $ym = $r['Ym'] ?? null;
            $ym = $ym instanceof \DateTimeInterface ? $ym->format('Y-m') : substr((string) ConversionTi::texto($ym), 0, 7);
            $sis = EncuestaServicio::sistemas($r['Sistemas'] ?? null);
            [$id] = $this->guardar('TIC_ENCUESTAS', 'TIEN', ['TIEN_CODIGOPTI' => $cod], [
                'TIEN_PERIODO' => ConversionTi::texto($r['Periodo'] ?? null, 10) ?? '', 'TIEN_YM' => preg_match('/^\d{4}-\d{2}$/', $ym) ? $ym : substr($this->ahora, 0, 7),
                'TIEN_NOMBRE' => ConversionTi::texto($r['Nombre'] ?? null, 100) ?? 'Encuesta de sistemas', 'TIEN_TIPO' => ConversionTi::deLista($r['Tipo'] ?? '', ['Normal', 'Prueba'], 'Normal'),
                'TIEN_ESTADO' => ConversionTi::deLista($r['Estado'] ?? '', ['Programada', 'Abierta', 'Cerrada', 'Cancelada', 'Omitida'], 'Cerrada'),
                'TIEN_CREADA' => $this->cv->ts($r['Creada'] ?? null), 'TIEN_CIERRA' => $this->cv->dia($r['Cierra'] ?? null), 'TIEN_SISTEMAS' => json_encode($sis, JSON_UNESCAPED_UNICODE),
                'TIEN_CREADOR' => ConversionTi::texto($r['Creador'] ?? null, 150), 'TIEN_AUTO' => Texto::siNo($r['Auto'] ?? ''), 'TIEN_RECORDADA' => $this->cv->ts($r['Recordada'] ?? null),
                'TIEN_ENVIO' => $this->cv->dia($r['Envio'] ?? null), 'TIEN_REPETIR' => Texto::siNo($r['Repetir'] ?? ''),
            ], $this->cv->ts($r['Creada'] ?? null), hoja: 'EncRondas');
            $this->rondas[$cod] = $id;
        }
    }

    protected function pasoEncRespuestas(): void
    {
        foreach ($this->tabla('EncRespuestas') as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            $ron = $this->rondas[ConversionTi::texto($r['Ronda'] ?? null) ?? ''] ?? null;
            $correo = Texto::correo($r['Correo'] ?? '');
            if (! $cod || ! $ron || ! $correo) {
                $this->cuenta('EncRespuestas', 'omitidas');

                continue;
            }
            [$empresa, $empl] = $this->empresa($r['Empresa'] ?? null);
            $cal = json_decode((string) ($r['Calificaciones'] ?? ''), true);
            $com = json_decode((string) ($r['Comentarios'] ?? ''), true);
            $existe = DB::table('TIC_ENCUESTAS_RESPUESTAS')->where('TIER_CODIGOPTI', $cod)->exists();
            $this->guardar('TIC_ENCUESTAS_RESPUESTAS', 'TIER', ['TIER_CODIGOPTI' => $cod], [
                'TIEN_ID' => $ron, 'TIER_CORREO' => $correo, 'TIER_NOMBRE' => ConversionTi::texto($r['Nombre'] ?? null, 150), 'EMPL_ID' => $empl, 'TIER_EMPRESA' => $empresa,
                'TIER_ENVIADA' => $this->cv->ts($r['Enviada'] ?? null), 'TIER_RESPONDIO' => $this->cv->ts($r['Respondio'] ?? null),
                'TIER_CALIFICACIONES' => is_array($cal) ? json_encode($cal, JSON_UNESCAPED_UNICODE) : null, 'TIER_COMENTARIOS' => is_array($com) ? json_encode($com, JSON_UNESCAPED_UNICODE) : null,
            ] + ($existe ? [] : ['TIER_TOKEN' => Str::random(40)]), hoja: 'EncRespuestas'); // los enlaces ?s= viejos dejan de servir (D19)
        }
    }

    protected function pasoDocumentos(): void
    {
        foreach ($this->tabla('Documentos') as $r) {
            $cod = ConversionTi::texto($r['ID'] ?? null, 12);
            $nombre = ConversionTi::texto($r['Nombre'] ?? null, 200);
            if (! $cod || ! $nombre) {
                $this->cuenta('Documentos', 'omitidas');

                continue;
            }
            $emp = ConversionTi::texto($r['Empresa'] ?? null);
            $todas = $emp === 'Todas';
            [$empresa, $empl] = $todas ? [null, null] : $this->empresa($emp);
            $resp = Texto::correo($r['Responsable'] ?? '');
            $drive = ConversionTi::texto($r['DriveID'] ?? null, 80);
            $this->guardar('TIC_DOCUMENTOS', 'TIDO', ['TIDO_CODIGOPTI' => $cod], [
                'TIDO_CODIGO' => ConversionTi::texto($r['Codigo'] ?? null, 40), 'TIDO_NOMBRE' => $nombre, 'TIDO_TIPO' => ConversionTi::texto($r['Tipo'] ?? null, 30),
                'EMPL_ID' => $empl, 'TIDO_EMPRESA' => $empresa, 'TIDO_TODAS' => $todas, 'TIDO_PROCESO' => ConversionTi::texto($r['Proceso'] ?? null, 80),
                'TIDO_VERSION' => ConversionTi::texto($r['Version'] ?? null, 20), 'TIDO_ESTADO' => ConversionTi::deLista($r['Estado'] ?? '', ['Vigente', 'En revisión', 'Borrador', 'Obsoleto'], 'Vigente'),
                'TIDO_RESPONSABLE' => $this->usuario($resp), 'TIDO_RESPONSABLECORREO' => $resp ?: null, 'TIDO_FECHA' => $this->cv->dia($r['Fecha'] ?? null), 'TIDO_REVISION' => $this->cv->dia($r['Revision'] ?? null),
                'TIDO_ENLACE' => ConversionTi::texto($r['Enlace'] ?? null, 500), 'TIDO_DESCRIPCION' => ConversionTi::texto($r['Descripcion'] ?? null, 500),
                'TIDO_ETIQUETAS' => ConversionTi::texto($r['Etiquetas'] ?? null, 200), 'TIDO_ENTIDAD' => ConversionTi::texto($r['Entidad'] ?? null, 100), 'TIDO_ALCANCE' => ConversionTi::texto($r['Alcance'] ?? null, 300),
                'TIDO_DRIVEID' => $drive ?: ConversionTi::driveId(ConversionTi::texto($r['Enlace'] ?? null)), 'TIDO_RUTA' => ConversionTi::texto($r['Ruta'] ?? null, 300),
                'TIDO_ORIGEN' => ConversionTi::texto($r['Origen'] ?? null, 10), 'TIDO_MODIFICADODRIVE' => $this->cv->ts($r['Modificado'] ?? null),
                'TIDO_ENCABEZADO' => ConversionTi::texto($r['Encabezado'] ?? null, 6), 'TIDO_LEIDOMODIFICADO' => $this->cv->ts($r['Leido'] ?? null),
            ], $this->cv->ts($r['Creado'] ?? null), $this->cv->ts($r['Actualizado'] ?? null), 'Documentos');
        }
    }

    /* ============================================ 11-12. Presupuesto y facturas */

    protected function libroPresupuesto(): ?LectorLibro
    {
        if ($this->presupuesto) {
            return $this->presupuesto;
        }
        foreach (PlataformaTiCatalogo::EMPRESAS as $e) {
            if ($this->libro->tiene($e)) {
                return $this->libro;
            }
        }

        return null;
    }

    /** Pestañas por compañía (readCompanyExt_): reemplaza la nómina y los gastos del año (idempotente). */
    protected function pasoPresupuesto(): void
    {
        $lib = $this->libroPresupuesto();
        if (! $lib) {
            return;
        }
        $anio = $this->anio ?: (int) (DB::table('TIC_CONFIGURACION')->where('TICF_CLAVE', 'anio_presupuesto')->value('TICF_VALOR') ?: date('Y'));
        $srv = new PresupuestoServicio;
        foreach (PlataformaTiCatalogo::EMPRESAS as $nombre) {
            if (! $lib->tiene($nombre)) {
                throw new \RuntimeException('En el presupuesto no encontré la pestaña "'.$nombre.'". El nombre debe ser idéntico.');
            }
            $e = $srv->leerPestana($nombre, $lib->filas($nombre));
            $empl = ConfiguracionTiServicio::emplId($nombre);
            DB::table('TIC_PRESUPUESTO_NOMINA')->where('TPNO_ANIO', $anio)->where('TPNO_EMPRESA', $nombre)->delete();
            DB::table('TIC_PRESUPUESTO_GASTOS')->where('TPGA_ANIO', $anio)->where('TPGA_EMPRESA', $nombre)->delete();
            $traza = fn ($p) => [$p.'_CREADOPOR' => self::AUTOR, $p.'_FECHACREADO' => $this->ahora];
            foreach ($e['colaboradores'] as $i => $c) {
                $fila = ['TPNO_ANIO' => $anio, 'EMPL_ID' => $empl, 'TPNO_EMPRESA' => $nombre, 'TPNO_ORDEN' => $i + 1, 'TPNO_NOMBRE' => mb_substr($c['nombre'], 0, 150), 'TPNO_CARGO' => mb_substr($c['cargo'], 0, 150) ?: null,
                    'TPNO_SALARIO' => $c['salario'], 'TPNO_AUXTRANSPORTE' => $c['auxTransporte'], 'TPNO_OTROAUXILIO' => $c['otroAuxilio'], 'TPNO_BONIFNOPREST' => $c['bonifNoPrest'], 'TPNO_BONIFPREST' => $c['bonifPrest'],
                    'TPNO_SALUD' => $c['aportes']['salud'], 'TPNO_PENSION' => $c['aportes']['pension'], 'TPNO_ARL' => $c['aportes']['arl'], 'TPNO_CAJA' => $c['aportes']['caja'], 'TPNO_ICBF' => $c['aportes']['icbf'], 'TPNO_SENA' => $c['aportes']['sena'],
                    'TPNO_CESANTIAS' => $c['prestacionesDetalle']['cesantias'], 'TPNO_INTCESANTIAS' => $c['prestacionesDetalle']['intCesantias'], 'TPNO_PRIMA' => $c['prestacionesDetalle']['prima'], 'TPNO_VACACIONES' => $c['prestacionesDetalle']['vacaciones'],
                    'TPNO_COSTOMENSUAL' => $c['costoMensual'], 'TPNO_MESINI' => $c['mesIni'], 'TPNO_MESFIN' => $c['mesFin'], 'USER_ID' => $this->usuarioPorNombre($c['nombre'])] + $traza('TPNO');
                foreach ($c['meses'] as $m => $v) {
                    $fila['TPNO_M'.str_pad((string) ($m + 1), 2, '0', STR_PAD_LEFT)] = $v;
                }
                DB::table('TIC_PRESUPUESTO_NOMINA')->insert($fila);
            }
            foreach ($e['gastos'] as $i => $g) {
                $fila = ['TPGA_ANIO' => $anio, 'EMPL_ID' => $empl, 'TPGA_EMPRESA' => $nombre, 'TPGA_ORDEN' => $i + 1, 'TPGA_CATEGORIA' => mb_substr($g['categoria'], 0, 100), 'TPGA_CONCEPTO' => mb_substr($g['concepto'], 0, 200)] + $traza('TPGA');
                foreach ($g['meses'] as $m => $v) {
                    $fila['TPGA_M'.str_pad((string) ($m + 1), 2, '0', STR_PAD_LEFT)] = $v;
                }
                DB::table('TIC_PRESUPUESTO_GASTOS')->insert($fila);
            }
            $this->cuenta('Presupuesto '.$nombre, 'creadas', count($e['colaboradores']) + count($e['gastos']));
        }
    }

    /** Colaborador del presupuesto → usuario del equipo con el mismo nombre (mismoNombre_), para el costo hora. */
    protected function usuarioPorNombre(string $nombre): ?int
    {
        foreach ($this->nombres as $n => $correo) {
            if (CostoCasoServicio::mismoNombre($n, $nombre)) {
                return $this->usuario($correo, false);
            }
        }

        return null;
    }

    protected function pasoFACTURAS(): void
    {
        $lib = $this->presupuesto && $this->presupuesto->tiene('FACTURAS') ? $this->presupuesto : ($this->libro->tiene('FACTURAS') ? $this->libro : null);
        if (! $lib) {
            return;
        }
        $facs = (new PresupuestoServicio)->leerFacturas($lib->filas('FACTURAS'));
        $this->cuenta('FACTURAS', 'leidas', count($facs));
        foreach ($facs as $f) {
            [$empresa, $empl] = $this->empresa($f['Compania']);
            $clave = hash('sha256', implode('|', [$f['Mensaje'], $f['NIT'], $f['Factura'], $f['Fecha'], round($f['Total'], 2)]));
            $d = [
                'TIFA_FECHA' => $f['Fecha'] ?: null, 'EMPL_ID' => $empl, 'TIFA_EMPRESA' => $empresa, 'TIFA_PROVEEDOR' => mb_substr($f['Proveedor'], 0, 200) ?: null,
                'TIFA_NIT' => mb_substr($f['NIT'], 0, 20) ?: null, 'TIFA_NUMERO' => mb_substr($f['Factura'], 0, 40), 'TIFA_CATEGORIA' => mb_substr($f['Categoria'], 0, 100) ?: null,
                'TIFA_CONCEPTO' => mb_substr($f['Concepto'], 0, 200) ?: null, 'TIFA_SUBTOTAL' => $f['Subtotal'], 'TIFA_IVA' => $f['IVA'], 'TIFA_TOTAL' => $f['Total'],
                'TIFA_ESTADO' => ConversionTi::deLista($f['Estado'], ['Procesada', 'Por revisar', 'Por clasificar', 'Ignorada'], 'Procesada'),
                'TIFA_ORIGEN' => mb_substr($f['Origen'], 0, 300) ?: null, 'TIFA_MENSAJEID' => mb_substr($f['Mensaje'], 0, 40) ?: null,
            ];
            $porNumero = $f['Factura'] !== '' && $f['NIT'] !== '' ? DB::table('TIC_FACTURAS')->where('TIFA_NIT', $d['TIFA_NIT'])->where('TIFA_NUMERO', $d['TIFA_NUMERO'])->whereNull('TIFA_FECHAELIMINADO')->value('TIFA_ID') : null;
            if ($porNumero && ! DB::table('TIC_FACTURAS')->where('TIFA_CLAVEIMPORTACION', $clave)->exists()) {
                DB::table('TIC_FACTURAS')->where('TIFA_ID', $porNumero)->update($d + ['TIFA_MODIFICADOPOR' => self::AUTOR, 'TIFA_FECHAMODIFICADO' => $this->ahora]);
                $this->cuenta('FACTURAS', 'actualizadas');

                continue;
            }
            $this->guardar('TIC_FACTURAS', 'TIFA', ['TIFA_CLAVEIMPORTACION' => $clave], $d, hoja: 'FACTURAS');
        }
    }

    /* ======================================== 13-15. Notificaciones, directorio, avisos */

    protected function pasoNotificaciones(): void
    {
        $filas = $this->tabla('Notificaciones');
        if (! $filas || DB::table('TIC_NOTIFICACIONES')->where('TINF_RESULTADO', 'like', '%[importado]')->exists()) {
            $filas && $this->cuenta('Notificaciones', 'omitidas', count($filas)); // ya se importaron una vez: es solo histórico

            return;
        }
        foreach ($filas as $r) {
            $f = $this->cv->ts($r['Fecha'] ?? null);
            if (! $f) {
                continue;
            }
            DB::table('TIC_NOTIFICACIONES')->insert([
                'TINF_FECHA' => $f, 'TINF_TIPO' => ConversionTi::texto($r['Tipo'] ?? null, 40) ?? '', 'TINF_PARA' => ConversionTi::texto($r['Para'] ?? null, 1000),
                'TINF_ASUNTO' => ConversionTi::texto($r['Asunto'] ?? null, 300), 'TINF_RESULTADO' => mb_substr((string) ConversionTi::texto($r['Resultado'] ?? null), 0, 480).' [importado]',
            ]);
            $this->cuenta('Notificaciones', 'creadas');
        }
    }

    /** CORREOS CORPORATIVOS (dirLeer_ gs:6690-6710): upsert por correo. */
    protected function pasoDirectorio(): void
    {
        $lib = $this->directorio ?? $this->libro;
        $hoja = null;
        foreach ($lib->nombres() as $n) {
            if (preg_match('/correos?\s*corporativos?/i', $n)) {
                $hoja = $n;
            }
        }
        if (! $hoja && $this->directorio) {
            $hoja = $lib->nombres()[0] ?? null;
        }
        if (! $hoja) {
            return;
        }
        $filas = $lib->filas($hoja);
        if (! $filas) {
            return;
        }
        $enc = array_map(fn ($v) => Texto::encabezado($v), $filas[0]);
        $col = function (array $nombres) use ($enc): int {
            foreach ($enc as $i => $e) {
                if (in_array($e, $nombres, true)) {
                    return $i;
                }
            }

            return -1;
        };
        $cN = $col(['nombres', 'nombre']);
        $cC = $col(['correo']);
        $cE = $col(['estado']);
        $cEm = $col(['empresa']);
        if ($cN < 0 || $cC < 0) {
            $this->reporte['avisos'][] = 'El directorio no tiene las columnas NOMBRES y CORREO.';

            return;
        }
        foreach (array_slice($filas, 1) as $f) {
            if ($f === []) {
                continue;
            }
            $this->cuenta('Directorio', 'leidas');
            $nombre = trim((string) ($f[$cN] ?? ''));
            $correo = Texto::correo($f[$cC] ?? '');
            if (! $correo || $nombre === '' || in_array(mb_strtolower($nombre), ['libre', 'na', 'n/a'], true)) {
                $this->cuenta('Directorio', 'omitidas');

                continue;
            }
            $activo = $cE < 0 || mb_strtolower(trim((string) ($f[$cE] ?? ''))) === 'active';
            $empTxt = $cEm >= 0 ? trim((string) ($f[$cEm] ?? '')) : '';
            [$empresa, $empl] = $empTxt === '' ? [null, null] : $this->empresa($empTxt);
            $this->guardar('TIC_DIRECTORIO', 'TIDI', ['TIDI_CORREO' => mb_substr($correo, 0, 150)], [
                'TIDI_NOMBRE' => mb_substr($nombre, 0, 150), 'TIDI_CLAVE' => mb_substr(self::claveNombre($nombre), 0, 150), 'TIDI_EMPRESA' => $empresa ?? ($empTxt ? mb_substr($empTxt, 0, 80) : null),
                'EMPL_ID' => $empl, 'TIDI_ACTIVO' => $activo,
            ], hoja: 'Directorio');
        }
    }

    /** dirClave_ (gs:6684): sin tildes, minúsculas, sin partículas, palabras ordenadas. */
    public static function claveNombre(string $n): string
    {
        $p = array_filter(preg_split('/\s+/', trim(preg_replace('/[^a-z0-9ñ ]/', ' ', mb_strtolower(Texto::sinTildes($n))))), fn ($w) => $w !== '' && ! in_array($w, ['de', 'del', 'la', 'las', 'los', 'y'], true));
        sort($p);

        return implode(' ', $p);
    }

    /**
     * Paso 15: marcas de TIC_AVISOS para que el primer día no se reenvíen avisos viejos (§1.24): cierre (contador
     * al máximo + 1) para casos Resueltos de hace más de días × máx; sin-asignar y escalamientos de casos con más
     * de 30 días; informe mensual del mes anterior.
     */
    protected function pasoAvisos(): void
    {
        $cfg = ConfiguracionTiServicio::todo();
        $diasMax = (int) $cfg['recordatorio_cierre_dias'] * (int) $cfg['recordatorio_cierre_max'];
        $marcar = function (string $tipo, string $clave, int $n = 1) {
            DB::table('TIC_AVISOS')->updateOrInsert(['TIAV_TIPO' => $tipo, 'TIAV_CLAVE' => $clave], ['TIAV_CONTADOR' => $n, 'TIAV_ULTIMO' => $this->ahora]);
            $this->cuenta('Avisos sembrados', 'creadas');
        };
        $hace = fn (int $d) => now()->subDays($d)->format('Y-m-d H:i:s');
        foreach (DB::table('TIC_SOLICITUDES')->whereNotNull('TISO_CODIGOPTI')->where('TISO_ESTADO', 'resuelta')->where('TISO_FECHARESOLUCION', '<', $hace($diasMax))->pluck('TISO_CODIGOPTI') as $c) {
            $marcar('cierre', $c, (int) $cfg['recordatorio_cierre_max'] + 1);
        }
        foreach (DB::table('TIC_SOLICITUDES')->whereNotNull('TISO_CODIGOPTI')->where('TISO_FECHACREADO', '<', $hace(30))->pluck('TISO_CODIGOPTI') as $c) {
            foreach (['sin-asignar', 'escala-sin-tomar', 'escala-vencido'] as $t) {
                $marcar($t, $c);
            }
        }
        $marcar('informe-mensual', now()->subMonthNoOverflow()->format('Y-m'));
    }
}

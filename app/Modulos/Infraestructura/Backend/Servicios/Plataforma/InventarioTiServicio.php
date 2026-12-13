<?php

namespace App\Modulos\Infraestructura\Backend\Servicios\Plataforma;

use App\Modulos\Activos\Backend\Modelos\ActivoFicha;
use App\Modulos\Infraestructura\Backend\Modelos\Especificacion;
use App\Modulos\Infraestructura\Backend\Modelos\Historial;
use App\Modulos\Infraestructura\Backend\Servicios\InfraestructuraServicio;
use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo;
use App\Modulos\Tic\Backend\Servicios\Motor\ConfiguracionTiServicio;
use App\Modulos\Tic\Backend\Servicios\Motor\Fecha;
use App\Modulos\Tic\Backend\Servicios\Motor\PlataformaTiPermisos;
use App\Modulos\Tic\Backend\Servicios\Motor\Texto;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Inventario de equipos de la Plataforma TI dentro de Infraestructura (§1.12, §1.13, §3.7).
 * Un equipo = ACTIVOS_FICHAS (hoja de vida del activo) + INFRA_ESPECIFICACIONES (ficha técnica y datos del FOR-TI-004).
 * Trabaja con los nombres de campo del original (Empresa, Usuario, Tipo, Estado…) para que pantallas, exportación y
 * reglas sean las mismas; aquí se traducen a las columnas de OpForce. Cada cambio deja su rastro en INFRA_HISTORIAL.
 */
class InventarioTiServicio
{
    /** Campo de la Plataforma TI → [tabla a|e, columna, largo máximo o tipo]. */
    public const CAMPOS = [
        'Empresa' => ['e', 'INES_EMPRESATEXTO', 80], 'Ciudad' => ['e', 'INES_CIUDAD', 60], 'Proceso' => ['e', 'INES_PROCESO', 80], 'Cargo' => ['e', 'INES_CARGO', 100],
        'Usuario' => ['e', 'INES_USUARIONOMBRE', 150], 'UsuarioAnterior' => ['e', 'INES_USUARIOANTERIOR', 150], 'Correo' => ['e', 'INES_USUARIOCORREO', 150],
        'Tipo' => ['e', 'INES_TIPO', 'tipo'], 'Etiqueta' => ['e', 'INES_ETIQUETA', 40], 'Estado' => ['e', 'INES_ESTADOPTI', 'estado'], 'SO' => ['e', 'INES_SISTEMAOPERATIVO', 60],
        'Marca' => ['a', 'ACFI_MARCA', 50], 'Modelo' => ['a', 'ACFI_MODELO', 50], 'Serial' => ['a', 'ACFI_SERIAL', 50], 'NombreEquipo' => ['e', 'INES_HOSTNAME', 60],
        'Procesador' => ['e', 'INES_PROCESADOR', 100], 'RamGB' => ['e', 'INES_RAMGB', 'gb'], 'DiscoGB' => ['e', 'INES_DISCOGB', 'gb'], 'TipoDisco' => ['e', 'INES_TIPODISCO', 'disco'],
        'Antivirus' => ['e', 'INES_ANTIVIRUS', 'sino'], 'Office' => ['e', 'INES_OFFICE', 60], 'Cuenta' => ['e', 'INES_CUENTA', 150], 'AnyDesk' => ['e', 'INES_ANYDESK', 40],
        'Observaciones' => ['a', 'ACFI_OBSERVACIONES', 1000], 'CargadorModelo' => ['e', 'INES_CARGADORMODELO', 60], 'CargadorSerial' => ['e', 'INES_CARGADORSERIAL', 60],
        'Celular' => ['e', 'INES_LINEA', 20], 'FormaCompra' => ['e', 'INES_FORMACOMPRA', 20], 'ValorCompra' => ['a', 'ACFI_PRECIOCOMPRA', 'dinero'],
        'Proveedor' => ['e', 'INES_PROVEEDORNOMBRE', 150], 'Factura' => ['e', 'INES_FACTURA', 40], 'FechaFactura' => ['a', 'ACFI_FECHACOMPRA', 'fecha'],
        'IngresoPor' => ['e', 'INES_INGRESOPOR', 150], 'FechaIngreso' => ['e', 'INES_FECHAINGRESO', 'fecha'], 'UltMantenimiento' => ['a', 'ACFI_FECHAULTIMOMTTO', 'fecha'],
        // Red y licencias (antes solo en la pantalla vieja de Infraestructura; no van en el FOR-TI-004)
        'IP' => ['e', 'INES_IP', 'ip'], 'MAC' => ['e', 'INES_MAC', 30], 'IMEI' => ['e', 'INES_IMEI', 30], 'Licencias' => ['e', 'INES_LICENCIAS', 500],
    ];

    /** Etiquetas en pantalla (INV.etiquetas gs:2921). */
    public const ETIQUETAS = [
        'ID' => 'ID', 'Empresa' => 'Compañía', 'Ciudad' => 'Ciudad', 'Proceso' => 'Proceso', 'Cargo' => 'Cargo', 'Usuario' => 'Usuario actual', 'UsuarioAnterior' => 'Usuario anterior',
        'Tipo' => 'Tipo de equipo', 'Etiqueta' => 'Etiqueta', 'Estado' => 'Estado', 'SO' => 'Sistema operativo', 'Marca' => 'Marca', 'Serial' => 'Serial', 'Modelo' => 'Modelo',
        'NombreEquipo' => 'Nombre del equipo', 'Procesador' => 'Procesador', 'RamGB' => 'RAM (GB)', 'DiscoGB' => 'Disco (GB)', 'TipoDisco' => 'Tipo de disco', 'Antivirus' => 'Antivirus',
        'Office' => 'Office', 'Cuenta' => 'Cuenta registrada / licencia', 'AnyDesk' => 'AnyDesk', 'Observaciones' => 'Observaciones', 'CargadorModelo' => 'Cargador (modelo)',
        'CargadorSerial' => 'Cargador (serial)', 'Celular' => 'Celular asignado', 'FormaCompra' => 'Forma de compra', 'ValorCompra' => 'Valor de compra', 'Proveedor' => 'Proveedor',
        'Factura' => 'Factura', 'FechaFactura' => 'Fecha de factura', 'IngresoPor' => 'Ingresado por', 'FechaIngreso' => 'Fecha de ingreso', 'UltMantenimiento' => 'Último mantenimiento',
        'Correo' => 'Correo del usuario', 'IP' => 'Dirección IP', 'MAC' => 'Dirección MAC', 'IMEI' => 'IMEI', 'Licencias' => 'Software licenciado',
    ];

    /** Solo Admin y Equipo. */
    public const SENSIBLES = ['Cuenta', 'AnyDesk', 'Celular'];

    /** Solo Admin y Gerencia. */
    public const COSTOS = ['ValorCompra', 'FormaCompra', 'Proveedor', 'Factura', 'FechaFactura'];

    /* ----------------------------------------------------------------- permisos */

    /** Capacidades del usuario en el inventario (§2.2). */
    public static function permisos($usuario = null): array
    {
        $p = new PlataformaTiPermisos($usuario);
        $gestiona = $p->tiene('infra-gestionar');

        return [
            'ver' => $gestiona || $p->tiene('infra-ver'),
            'gestionar' => $gestiona,
            'borrar' => $p->esAdmin(),
            'admin' => $p->esAdmin(),
            'costos' => $p->verCostos(),
            'sensibles' => $p->verSensiblesInventario(),
        ];
    }

    public static function autorizar(string $que, ?array $perm = null): array
    {
        $perm ??= self::permisos();
        abort_unless($perm[$que] ?? false, 403, $que === 'ver' ? 'No tienes permiso para ver el inventario de TI.' : 'No tienes permiso para esta acción del inventario de TI.');

        return $perm;
    }

    /* ----------------------------------------------------------------- lectura */

    public static function cfg(): array
    {
        return ConfiguracionTiServicio::todo();
    }

    public static function hoy(): string
    {
        return Fecha::ahora()->format('Y-m-d');
    }

    /** Equipos de TI: los de un grupo de activos tecnológico o con ficha técnica (como InfraestructuraServicio::equipos). */
    protected static function consulta()
    {
        $grupos = DB::table('ACTIVOS_GRUPOS')->where('ACGR_TECNOLOGIA', true)->pluck('ACGR_ID')->all();

        return DB::table('ACTIVOS_FICHAS as a')
            ->leftJoin('INFRA_ESPECIFICACIONES as e', fn ($j) => $j->on('e.ACFI_ID', '=', 'a.ACFI_ID')->whereNull('e.INES_FECHAELIMINADO'))
            ->whereNull('a.ACFI_FECHAELIMINADO')
            ->where(fn ($q) => $q->whereIn('a.ACGR_ID', $grupos ?: [0])->orWhereNotNull('e.INES_ID'))
            ->select('a.*', 'e.INES_ID', 'e.INES_TIPO', 'e.INES_PROCESADOR', 'e.INES_RAMGB', 'e.INES_SISTEMAOPERATIVO', 'e.INES_HOSTNAME', 'e.INES_LINEA', 'e.INES_ESTADOTECNICO',
                'e.INES_CODIGOPTI', 'e.INES_EMPRESATEXTO', 'e.INES_CIUDAD', 'e.INES_PROCESO', 'e.INES_CARGO', 'e.INES_USUARIONOMBRE', 'e.INES_USUARIOANTERIOR', 'e.INES_USUARIOCORREO',
                'e.INES_ETIQUETA', 'e.INES_ESTADOPTI', 'e.INES_DISCOGB', 'e.INES_TIPODISCO', 'e.INES_ANTIVIRUS', 'e.INES_OFFICE', 'e.INES_CUENTA', 'e.INES_ANYDESK', 'e.INES_CARGADORMODELO',
                'e.INES_CARGADORSERIAL', 'e.INES_FORMACOMPRA', 'e.INES_PROVEEDORNOMBRE', 'e.INES_FACTURA', 'e.INES_INGRESOPOR', 'e.INES_FECHAINGRESO', 'e.INES_IP', 'e.INES_MAC', 'e.INES_IMEI', 'e.INES_LICENCIAS');
    }

    protected static function empresaDeEmpleador(): array
    {
        $out = [];
        foreach (ConfiguracionTiServicio::equivalencias() as $nombre => $id) {
            if ($id && ! isset($out[(int) $id])) {
                $out[(int) $id] = $nombre;
            }
        }

        return $out;
    }

    /** Fila con los nombres de la Plataforma TI. */
    protected static function mapear(object $x, array $empl): array
    {
        $d = fn ($v) => $v === null ? '' : substr((string) $v, 0, 10);
        $s = fn ($v) => $v === null ? '' : (string) $v;
        $tipo = ReglasInventario::tipoNombre($x->INES_TIPO ?? 'otro');

        return [
            'id' => (int) $x->ACFI_ID, 'ID' => $x->INES_CODIGOPTI ?: $x->ACFI_CODIGO, 'Codigo' => $x->ACFI_CODIGO, 'tipo' => $x->INES_TIPO ?: 'otro',
            'Empresa' => $s($x->INES_EMPRESATEXTO) ?: ($empl[(int) $x->EMPL_ID] ?? ''), 'Ciudad' => $s($x->INES_CIUDAD), 'Proceso' => $s($x->INES_PROCESO), 'Cargo' => $s($x->INES_CARGO),
            'Usuario' => $s($x->INES_USUARIONOMBRE), 'UsuarioAnterior' => $s($x->INES_USUARIOANTERIOR), 'Correo' => $s($x->INES_USUARIOCORREO),
            'Tipo' => $tipo, 'Etiqueta' => $s($x->INES_ETIQUETA), 'Estado' => ReglasInventario::estadoDe($x->INES_ESTADOPTI, $x->ACFI_ESTADO, $x->INES_ESTADOTECNICO),
            'SO' => $s($x->INES_SISTEMAOPERATIVO), 'Marca' => $s($x->ACFI_MARCA), 'Modelo' => $s($x->ACFI_MODELO), 'Serial' => $s($x->ACFI_SERIAL), 'NombreEquipo' => $s($x->INES_HOSTNAME),
            'Procesador' => $s($x->INES_PROCESADOR), 'RamGB' => $x->INES_RAMGB === null ? 0 : (float) $x->INES_RAMGB, 'DiscoGB' => $x->INES_DISCOGB === null ? 0 : (float) $x->INES_DISCOGB,
            'TipoDisco' => $s($x->INES_TIPODISCO), 'Antivirus' => $x->INES_ANTIVIRUS === null ? '' : ($x->INES_ANTIVIRUS ? 'Sí' : 'No'), 'Office' => $s($x->INES_OFFICE),
            'Cuenta' => $s($x->INES_CUENTA), 'AnyDesk' => $s($x->INES_ANYDESK), 'Observaciones' => $s($x->ACFI_OBSERVACIONES), 'CargadorModelo' => $s($x->INES_CARGADORMODELO),
            'CargadorSerial' => $s($x->INES_CARGADORSERIAL), 'Celular' => $s($x->INES_LINEA), 'FormaCompra' => $s($x->INES_FORMACOMPRA),
            'ValorCompra' => $x->ACFI_PRECIOCOMPRA === null ? 0 : (float) $x->ACFI_PRECIOCOMPRA, 'Proveedor' => $s($x->INES_PROVEEDORNOMBRE), 'Factura' => $s($x->INES_FACTURA),
            'FechaFactura' => $d($x->ACFI_FECHACOMPRA), 'IngresoPor' => $s($x->INES_INGRESOPOR), 'FechaIngreso' => $d($x->INES_FECHAINGRESO), 'UltMantenimiento' => $d($x->ACFI_FECHAULTIMOMTTO),
            'IP' => $s($x->INES_IP), 'MAC' => $s($x->INES_MAC), 'IMEI' => $s($x->INES_IMEI), 'Licencias' => $s($x->INES_LICENCIAS),
            'Actualizado' => $x->ACFI_FECHAMODIFICADO ? substr((string) $x->ACFI_FECHAMODIFICADO, 0, 16) : '', 'TieneFicha' => (bool) $x->INES_ID,
        ];
    }

    /** Quita los campos que el rol no puede ver (invCampos_ gs:3007). */
    public static function recortar(array $r, array $perm): array
    {
        if (! ($perm['sensibles'] ?? false)) {
            foreach (self::SENSIBLES as $k) {
                unset($r[$k]);
            }
        }
        if (! ($perm['costos'] ?? false)) {
            foreach (self::COSTOS as $k) {
                unset($r[$k]);
            }
        }

        return $r;
    }

    /** Todos los equipos con alertas, puntaje y resumen (api_inventario). Sin recortar. */
    public static function evaluadas(): array
    {
        $empl = self::empresaDeEmpleador();
        $filas = self::consulta()->orderBy('a.ACFI_ID')->get()->map(fn ($x) => self::mapear($x, $empl))->all();

        return ReglasInventario::evaluar($filas, self::hoy(), self::cfg());
    }

    /** Un equipo, con sus alertas calculadas contra todo el inventario (la de etiqueta repetida necesita los demás). */
    public static function fila(int $acfi): ?array
    {
        $x = self::consulta()->where('a.ACFI_ID', $acfi)->first();
        if (! $x) {
            return null;
        }
        $r = self::mapear($x, self::empresaDeEmpleador());
        $rep = [];
        $et = mb_strtoupper(trim($r['Etiqueta']));
        if ($et !== '') {
            $n = self::consulta()->whereRaw('upper(trim(e."INES_ETIQUETA")) = ?', [$et])->get()
                ->filter(fn ($o) => ! in_array(ReglasInventario::estadoDe($o->INES_ESTADOPTI, $o->ACFI_ESTADO, $o->INES_ESTADOTECNICO), ['De baja', 'Donación'], true))->count();
            $rep[$et] = $n;
        }
        $r['riesgos'] = ReglasInventario::alertas($r, self::hoy(), self::cfg(), $rep);
        $r['puntaje'] = ReglasInventario::puntaje($r['riesgos']);
        $r['familia'] = ReglasInventario::familiaDe($r['Tipo']);

        return $r;
    }

    /** Busca por el código de la Plataforma TI (EQ-0001, el de los QR impresos), por el de OpForce (TI-0001) o por el id. */
    public static function idPorCodigo(string $codigo): ?int
    {
        $c = mb_strtoupper(trim($codigo));
        if ($c === '') {
            return null;
        }
        $id = DB::table('INFRA_ESPECIFICACIONES')->whereNull('INES_FECHAELIMINADO')->where('INES_CODIGOPTI', $c)->value('ACFI_ID')
            ?? DB::table('ACTIVOS_FICHAS')->whereNull('ACFI_FECHAELIMINADO')->where('ACFI_CODIGO', $c)->value('ACFI_ID');
        if (! $id && ctype_digit($c)) {
            $id = self::consulta()->where('a.ACFI_ID', (int) $c)->value('a.ACFI_ID');
        }

        return $id ? (int) $id : null;
    }

    public static function historial(int $acfi): array
    {
        return Historial::query()->where('ACFI_ID', $acfi)->orderByDesc('INHI_FECHA')->orderByDesc('INHI_ID')->limit(200)->get()
            ->map(fn ($h) => ['Fecha' => $h->INHI_FECHA?->format('Y-m-d H:i'), 'Autor' => $h->INHI_AUTORNOMBRE ?: $h->INHI_CREADOPOR, 'Tipo' => $h->INHI_TIPO, 'Detalle' => $h->INHI_DETALLE])->all();
    }

    /** Compañías para elegir: las de la Plataforma TI (equivalencias, D5) más las que ya estén en el inventario. */
    public static function empresas(): array
    {
        $l = array_keys(ConfiguracionTiServicio::equivalencias());
        foreach (DB::table('INFRA_ESPECIFICACIONES')->whereNull('INES_FECHAELIMINADO')->whereNotNull('INES_EMPRESATEXTO')->distinct()->pluck('INES_EMPRESATEXTO') as $e) {
            if (! in_array($e, $l, true)) {
                $l[] = $e;
            }
        }

        return $l;
    }

    /** Valores ya usados de un campo de texto (para sugerir en el formulario). */
    public static function unicos(array $filas, string $campo, int $max = 60): array
    {
        $m = [];
        foreach ($filas as $r) {
            $v = trim((string) ($r[$campo] ?? ''));
            if ($v !== '') {
                $m[$v] = ($m[$v] ?? 0) + 1;
            }
        }
        arsort($m);

        return array_slice(array_keys($m), 0, $max);
    }

    /* ----------------------------------------------------------------- escritura */

    protected static function autor(): string
    {
        $u = auth()->user();

        return (string) ($u->name ?? $u->username ?? 'Sistema');
    }

    protected static function fechaTexto(string $ymd): string
    {
        return preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m) ? "$m[3]/$m[2]/$m[1]" : $ymd;
    }

    /** Valida y normaliza lo recibido; solo quedan los campos que vienen y que el rol puede escribir. */
    protected static function normalizar(array $d, array $perm, bool $nuevo): array
    {
        $out = [];
        $err = [];
        foreach (self::CAMPOS as $k => [, , $tipo]) {
            if (! array_key_exists($k, $d)) {
                continue;
            }
            if ((in_array($k, self::SENSIBLES, true) && ! $perm['sensibles']) || (in_array($k, self::COSTOS, true) && ! $perm['costos'])) {
                continue;
            }
            $v = is_string($d[$k]) ? trim($d[$k]) : $d[$k];
            switch ($tipo) {
                case 'tipo':
                    $v = (string) $v;
                    $v = isset(ReglasInventario::TIPOS[$v]) ? $v : (ReglasInventario::tipoClave($v) ?? '');
                    break;
                case 'estado':
                    $v = in_array($v, ReglasInventario::ESTADOS, true) ? $v : 'Activo';
                    break;
                case 'gb':
                case 'dinero':
                    $n = $v === null || $v === '' ? 0 : Texto::numero($v);
                    $v = $n < 0 ? 0 : min($n, $tipo === 'gb' ? 9999999 : 2e9);
                    break;
                case 'disco':
                    $v = in_array($v, ['Sólido', 'Mecánico'], true) ? $v : '';
                    break;
                case 'sino':
                    $v = in_array($v, ['Sí', 'No'], true) ? $v : '';
                    break;
                case 'ip':
                    $v = (string) $v;
                    if ($v !== '' && filter_var($v, FILTER_VALIDATE_IP) === false) {
                        $err[$k] = 'La dirección IP no es válida.';
                    }
                    break;
                case 'fecha':
                    $v = (string) $v;
                    if ($v !== '' && ! Fecha::soloFecha($v)) {
                        $err[$k] = 'La fecha de "'.self::ETIQUETAS[$k].'" no es válida.';
                    }
                    $v = $v === '' ? '' : Fecha::soloFecha($v)?->format('Y-m-d') ?? '';
                    break;
                default:
                    $v = mb_substr(preg_replace('/\s+/u', ' ', (string) $v), 0, (int) $tipo);
            }
            $out[$k] = $v;
        }
        if (array_key_exists('Empresa', $out) || $nuevo) {
            $out['Empresa'] = mb_substr(ConfiguracionTiServicio::empresaCanonica($out['Empresa'] ?? ''), 0, 80);
            if ($out['Empresa'] === '') {
                $err['Empresa'] = 'Indica la compañía del equipo.';
            }
        }
        if ((array_key_exists('Tipo', $out) || $nuevo) && ($out['Tipo'] ?? '') === '') {
            $err['Tipo'] = 'Indica el tipo de equipo.';
        }
        if (($out['Correo'] ?? '') !== '') {
            $c = Texto::correo($out['Correo']);
            $c === '' ? $err['Correo'] = 'El correo del usuario no es válido.' : $out['Correo'] = $c;
        }
        if (($out['UltMantenimiento'] ?? '') > self::hoy()) {
            $err['UltMantenimiento'] = 'La fecha del mantenimiento no puede ser futura.';
        }
        if ($err) {
            throw ValidationException::withMessages($err);
        }

        return $out;
    }

    /**
     * Crea o actualiza un equipo (api_save('Inventario') + HOOKS_.Inventario + invHistoria_). Solo cambia los campos que
     * vienen. $nota se agrega a la hoja de vida. Con $cerrarMantenimiento = true (por defecto), cambiar la fecha del último
     * mantenimiento cierra el programado más antiguo y agenda el siguiente; MantenimientosTiServicio::ejecutar lo llama con
     * false porque cierra él mismo el que se está ejecutando (así se corrige el doble cierre del original, gs:3095 + 3557).
     *
     * $tercero: TERCEROS.TERC_ID ya identificado (p. ej. por cédula en el traspaso); si es null y cambia el usuario, se busca
     * por el nombre. Así el responsable queda en un solo modelo: ACTIVOS_FICHAS.TERC_ID + INES_USUARIO* + INFRA_HISTORIAL.
     *
     * @return int ACFI_ID
     */
    public static function guardar(array $d, ?int $acfi, array $perm, string $nota = '', bool $cerrarMantenimiento = true, ?int $tercero = null): int
    {
        $nuevo = $acfi === null;
        $antes = $nuevo ? null : self::fila($acfi);
        abort_if(! $nuevo && ! $antes, 404, 'No encontré ese equipo.');
        $r = self::normalizar($d, $perm, $nuevo);

        $tipoNombre = ReglasInventario::tipoNombre($r['Tipo'] ?? $antes['tipo'] ?? 'otro');
        if (array_key_exists('Serial', $r) && $r['Serial'] !== '' && $tipoNombre !== 'Servidor virtual') {
            $clave = ReglasInventario::serialClave($r['Serial']);
            if (! $antes || ReglasInventario::serialClave($antes['Serial']) !== $clave) {
                $otro = self::consulta()->whereRaw('upper(regexp_replace(a."ACFI_SERIAL", \'\s+\', \'\', \'g\')) = ?', [$clave])
                    ->when($acfi, fn ($q) => $q->where('a.ACFI_ID', '<>', $acfi))
                    ->where(fn ($q) => $q->whereNull('e.INES_TIPO')->orWhere('e.INES_TIPO', '<>', 'servidor_virtual'))->first();
                if ($otro) {
                    throw ValidationException::withMessages(['Serial' => 'Ya existe un equipo con ese serial ('.($otro->INES_CODIGOPTI ?: $otro->ACFI_CODIGO).').']);
                }
            }
        }

        if ($antes && array_key_exists('Usuario', $r) && $r['Usuario'] !== $antes['Usuario']) {
            if ($antes['Usuario'] !== '') {
                $r['UsuarioAnterior'] = $antes['Usuario'];
            }
            if (! array_key_exists('Correo', $d)) {
                $r['Correo'] = ''; // el correo era del usuario anterior (gs:843)
            }
        } else {
            unset($r['UsuarioAnterior']);
        }
        if ($nuevo) {
            $r['IngresoPor'] = ($r['IngresoPor'] ?? '') ?: self::autor();
            $r['FechaIngreso'] = ($r['FechaIngreso'] ?? '') ?: self::hoy();
            $r['Estado'] ??= 'Activo';
        }

        return DB::transaction(function () use ($r, $antes, $nuevo, $acfi, $nota, $cerrarMantenimiento, $tercero) {
            $a = $nuevo ? new ActivoFicha(['ACGR_ID' => InfraestructuraServicio::grupoTi()->ACGR_ID, 'ACFI_ESTADO' => 'ACTIVO']) : ActivoFicha::query()->withoutAppends()->findOrFail($acfi);
            $sp = $nuevo ? new Especificacion : Especificacion::firstOrNew(['ACFI_ID' => $acfi], ['INES_TIPO' => 'otro', 'INES_ESTADOTECNICO' => 'operativo']);
            if ($nuevo) {
                // código visible (QR) en la serie EQ-0001; ACFI_CODIGO es el código interno que exige Activos
                $a->ACFI_CODIGO = InfraestructuraServicio::siguienteCodigo();
                $sp->INES_CODIGOPTI = InfraestructuraServicio::siguienteCodigoPti();
            }
            foreach ($r as $k => $v) {
                [$t, $col, $tipo] = self::CAMPOS[$k];
                $val = match ($tipo) {
                    'sino' => $v === '' ? null : $v === 'Sí',
                    'gb' => $v > 0 ? round($v, 1) : null,
                    'dinero' => $v > 0 ? (int) round($v) : null,
                    default => $v === '' ? null : $v,
                };
                $t === 'a' ? $a->{$col} = $val : $sp->{$col} = $val;
            }
            if (array_key_exists('Empresa', $r)) {
                $a->EMPL_ID = ConfiguracionTiServicio::emplId($r['Empresa']);
            }
            if (array_key_exists('Estado', $r)) {
                [$acfiEstado, $tecnico] = PlataformaTiCatalogo::INV_ESTADO_A_ZAFORA[$r['Estado']];
                $a->ACFI_ESTADO = $acfiEstado;
                $sp->INES_ESTADOTECNICO = $tecnico;
                $a->ACFI_FECHABAJA = $acfiEstado === 'BAJA' ? ($a->ACFI_FECHABAJA ?: self::hoy()) : null;
            }
            if ($tercero !== null) {
                $a->TERC_ID = $tercero;
            } elseif (array_key_exists('Usuario', $r) && (! $antes || $r['Usuario'] !== $antes['Usuario'])) {
                $a->TERC_ID = self::terceroPorNombre($r['Usuario']);
            }
            if ($nuevo || array_intersect(array_keys($r), ['Tipo', 'Marca', 'Modelo'])) {
                $a->ACFI_DESCRIPCION = ReglasInventario::descripcion(ReglasInventario::tipoNombre($sp->INES_TIPO ?: 'otro'), $a->ACFI_MARCA, $a->ACFI_MODELO);
            }
            $a->save();
            $sp->ACFI_ID = $a->ACFI_ID;
            $sp->INES_TIPO = $sp->INES_TIPO ?: 'otro';
            $sp->save();

            self::registrarHistoria($a->ACFI_ID, $antes, $r, $nota);
            if ($cerrarMantenimiento && $antes && ($r['UltMantenimiento'] ?? '') !== '' && $r['UltMantenimiento'] !== $antes['UltMantenimiento']) {
                MantenimientosTiServicio::cerrar($a->ACFI_ID, $r['UltMantenimiento']);
            }

            return (int) $a->ACFI_ID;
        });
    }

    /** Tercero con esa cédula / documento (sin espacios ni puntos), si hay uno solo. */
    public static function terceroPorDocumento(?string $documento): ?int
    {
        $doc = preg_replace('/[\s.]/u', '', (string) $documento);
        if ($doc === '') {
            return null;
        }
        $ids = DB::table('TERCEROS')->whereNull('TERC_FECHAELIMINADO')->whereRaw("replace(replace(trim(\"TERC_IDENTIFICACION\"), '.', ''), ' ', '') = ?", [$doc])->limit(2)->pluck('TERC_ID');

        return $ids->count() === 1 ? (int) $ids->first() : null;
    }

    /** Correo del usuario de OpForce con la cédula del tercero (o la dada); vacío si no hay. */
    public static function correoDeTercero(?int $tercero, ?string $documento = null): string
    {
        $doc = $tercero ? DB::table('TERCEROS')->where('TERC_ID', $tercero)->value('TERC_IDENTIFICACION') : $documento;
        $doc = trim((string) $doc);
        if ($doc === '') {
            return '';
        }
        $correo = DB::table('users')->whereNull('USER_FECHAELIMINADO')->where('cedula', $doc)->value('email');

        return Texto::correo((string) $correo);
    }

    /** Tercero con ese nombre exacto (sin distinguir mayúsculas), si hay uno solo. */
    public static function terceroPorNombre(string $nombre): ?int
    {
        if (trim($nombre) === '') {
            return null;
        }
        $ids = DB::table('TERCEROS')->whereNull('TERC_FECHAELIMINADO')->whereRaw('upper(trim("TERC_NOMBRE")) = ?', [mb_strtoupper(trim($nombre))])->limit(2)->pluck('TERC_ID');

        return $ids->count() === 1 ? (int) $ids->first() : null;
    }

    /** Hoja de vida: alta, traspaso, estado, mantenimiento o edición (invHistoria_ gs:3086). */
    protected static function registrarHistoria(int $acfi, ?array $antes, array $r, string $nota): void
    {
        $nt = trim($nota) !== '' ? ' · '.mb_substr(trim($nota), 0, 300) : '';
        $filas = [];
        if (! $antes) {
            $filas[] = ['Alta', 'Equipo registrado'.(($r['Usuario'] ?? '') !== '' ? ' a nombre de '.$r['Usuario'] : '').$nt];
        } else {
            if (array_key_exists('Usuario', $r) && $r['Usuario'] !== $antes['Usuario']) {
                $filas[] = ['Traspaso', ($antes['Usuario'] ?: 'Sin usuario').' → '.($r['Usuario'] ?: 'Sin usuario').$nt];
            }
            if (array_key_exists('Estado', $r) && $r['Estado'] !== $antes['Estado']) {
                $filas[] = ['Estado', $antes['Estado'].' → '.$r['Estado'].$nt];
            }
            if (($r['UltMantenimiento'] ?? '') !== '' && $r['UltMantenimiento'] !== $antes['UltMantenimiento']) {
                $filas[] = ['Mantenimiento', 'Mantenimiento registrado el '.self::fechaTexto($r['UltMantenimiento']).$nt];
            }
            $cambios = [];
            foreach ($r as $k => $v) {
                if (in_array($k, ['Usuario', 'UsuarioAnterior', 'Estado', 'UltMantenimiento'], true) || ! array_key_exists($k, $antes)) {
                    continue;
                }
                $viejo = $antes[$k];
                $igual = in_array(self::CAMPOS[$k][2], ['gb', 'dinero'], true) ? abs((float) $viejo - (float) $v) < 0.001
                    : ($k === 'Tipo' ? ReglasInventario::tipoNombre((string) $v) === $viejo : (string) $viejo === (string) $v);
                if (! $igual) {
                    $cambios[] = self::ETIQUETAS[$k] ?? $k;
                }
            }
            if ($cambios) {
                $filas[] = ['Edición', 'Se cambió: '.implode(', ', $cambios).($filas ? '' : $nt)];
            }
        }
        foreach ($filas as [$tipo, $detalle]) {
            Historial::create(['ACFI_ID' => $acfi, 'INHI_FECHA' => now(), 'USER_ID' => auth()->id(), 'INHI_AUTORNOMBRE' => mb_substr(self::autor(), 0, 150),
                'INHI_TIPO' => $tipo, 'INHI_DETALLE' => mb_substr($detalle, 0, 500)]);
        }
    }

    /** Borra el equipo (solo Admin): soft delete del activo y de su ficha; los mantenimientos abiertos se quitan. */
    public static function eliminar(int $acfi): void
    {
        DB::transaction(function () use ($acfi) {
            $u = auth()->user()->username ?? 'SYSTEM';
            DB::table('INFRA_MANTENIMIENTOS')->where('ACFI_ID', $acfi)->whereNull('INMA_HECHA')->whereNull('INMA_FECHAELIMINADO')
                ->update(['INMA_FECHAELIMINADO' => now(), 'INMA_ELIMINADOPOR' => $u]);
            DB::table('INFRA_ESPECIFICACIONES')->where('ACFI_ID', $acfi)->update(['INES_FECHAELIMINADO' => now(), 'INES_ELIMINADOPOR' => $u]);
            DB::table('ACTIVOS_FICHAS')->where('ACFI_ID', $acfi)->update(['ACFI_FECHAELIMINADO' => now(), 'ACFI_ELIMINADOPOR' => $u]);
        });
    }

    /* ----------------------------------------------------------------- exportación FOR-TI-004 */

    /** Columnas y títulos del formato FOR-TI-004 (api_invExportar gs:3108). */
    public const COLUMNAS_FOR004 = [
        ['RESPONSABLE DE INGRESO', 'IngresoPor'], ['FECHA INGRESO', 'FechaIngreso'], ['EMPRESA', 'Empresa'], ['CIUDAD', 'Ciudad'], ['DIMENSION 5 (0PROCESO)', 'Proceso'], ['CARGO', 'Cargo'],
        ['USUARIO ACTUAL', 'Usuario'], ['USUARIO ANTERIOR', 'UsuarioAnterior'], ['TIPO DE EQUIPO', 'Tipo'], ['ETIQUETA DE EQUIPO', 'Etiqueta'], ['ESTADO', 'Estado'], ['SISTEMA OPERATIVO', 'SO'],
        ['MARCA', 'Marca'], ['SERIAL', 'Serial'], ['MODELO', 'Modelo'], ['NOMBRE DEL EQUIPO', 'NombreEquipo'], ['PROCESADOR', 'Procesador'], ['RAM', 'RamGB'], ['DISCO DURO', 'DiscoGB'],
        ['ANTIVIRUS', 'Antivirus'], ['OFFICE', 'Office'], ['CUENTA REGISTRADA', 'Cuenta'], ['ANYDESK', 'AnyDesk'], ['OBSERVACIONES', 'Observaciones'], ['MODELO CARGADOR', 'CargadorModelo'],
        ['SERIAL CARGADOR', 'CargadorSerial'], ['CELULAR ASIGNADO', 'Celular'], ['FORMA DE COMPRA', 'FormaCompra'], ['VALOR COMPRA DE FACTURA', 'ValorCompra'], ['PROVEEDOR A QUIEN SE COMPRA', 'Proveedor'],
        ['NUMERO DE FACTURA', 'Factura'], ['FECHA DE FACTURA', 'FechaFactura'], ['ULTIMO MANTENIMIENTO', 'UltMantenimiento'], ['CORREO DEL USUARIO', 'Correo'], ['ID PLATAFORMA', 'ID'],
    ];

    /** Encabezados y filas listos para CSV/Excel, con las columnas que el rol puede ver. */
    public static function tablaFor004(array $filas, array $perm): array
    {
        $cols = array_values(array_filter(self::COLUMNAS_FOR004, fn ($c) => ! (in_array($c[1], self::SENSIBLES, true) && ! $perm['sensibles']) && ! (in_array($c[1], self::COSTOS, true) && ! $perm['costos'])));
        $celda = function (string $k, $v) {
            if ($v === null || $v === '' || (in_array($k, ['RamGB', 'DiscoGB', 'ValorCompra'], true) && ! (float) $v)) {
                return '';
            }
            if ($k === 'RamGB' || $k === 'DiscoGB') {
                return ActaFor002::num($v).' GB';
            }
            if ($k === 'ValorCompra') {
                return (string) (int) round((float) $v);
            }
            if (in_array($k, ['FechaIngreso', 'FechaFactura', 'UltMantenimiento'], true)) {
                return self::fechaTexto((string) $v);
            }

            return (string) $v;
        };
        $out = [];
        foreach ($filas as $r) {
            $out[] = array_map(fn ($c) => $celda($c[1], $r[$c[1]] ?? ''), $cols);
        }

        return ['titulos' => array_column($cols, 0), 'filas' => $out];
    }
}

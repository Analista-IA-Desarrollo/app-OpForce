<?php

namespace App\Modulos\Infraestructura\Backend\Controladores\Plataforma;

use App\Modulos\Infraestructura\Backend\Modelos\ActaItem;
use App\Modulos\Infraestructura\Backend\Modelos\Mantenimiento;
use App\Modulos\Infraestructura\Backend\Servicios\InfraestructuraServicio;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ActaFor002;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\InventarioTiServicio as Inv;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\MantenimientosTiServicio as Mant;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasInventario as Reglas;
use App\Modulos\Infraestructura\Backend\Servicios\Plataforma\ReglasMantenimiento;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * Plataforma TI · Inventario de equipos (§3.7): lista con familias y alertas, salud, capacidad, por compañía,
 * ficha con hoja de vida, formulario, traspaso, estado, mantenimiento rápido, exportación FOR-TI-004 y QR.
 */
class InventarioTiControlador extends Controller
{
    public function __construct()
    {
        $this->middleware('auth');
    }

    public const PESTANAS = ['lista' => ['Equipos', 'fas fa-laptop'], 'salud' => ['Salud', 'fas fa-heart-pulse'], 'capacidad' => ['Capacidad y sistemas', 'fas fa-microchip'],
        'companias' => ['Por compañía y tipo', 'fas fa-building']];

    public function index(Request $request)
    {
        $perm = Inv::autorizar('ver');
        $ev = Inv::evaluadas();
        $filas = array_map(fn ($r) => Inv::recortar($r, $perm), $ev['filas']);
        usort($filas, fn ($a, $b) => [$b['puntaje'], $a['ID']] <=> [$a['puntaje'], $b['ID']]);
        $tab = array_key_exists($request->query('tab'), self::PESTANAS) ? $request->query('tab') : 'lista';

        return view('infraestructura::plataforma.inventario.index', [
            'perm' => $perm, 'filas' => $filas, 'resumen' => $ev['resumen'], 'tab' => $tab, 'pestanas' => self::PESTANAS,
            'cfg' => Inv::cfg(), 'hoy' => Inv::hoy(),
            'ciudades' => Inv::unicos($filas, 'Ciudad'), 'empresas' => Inv::unicos($filas, 'Empresa'),
        ]);
    }

    public function show(int $equipo)
    {
        $perm = Inv::autorizar('ver');
        $e = Inv::fila($equipo);
        abort_unless($e, 404, 'No encontré ese equipo.');
        $mants = Mant::lista([$equipo => $e], $perm, true);
        $casos = DB::table('TIC_SOLICITUDES')->whereNull('TISO_FECHAELIMINADO')->where('ACFI_ID', $equipo)->orderByDesc('TISO_ID')->limit(20)
            ->get(['TISO_ID', 'TISO_CODIGOPTI', 'TISO_TITULO', 'TISO_ESTADO', 'TISO_FECHACREADO']);

        // Actas de entrega/devolución/traslado/baja (firma y PDF): son el registro formal de quién recibió el equipo.
        $actas = ActaItem::query()->with('acta')->where('ACFI_ID', $equipo)->get()->pluck('acta')->filter()
            ->sortByDesc(fn ($a) => $a->INAC_FECHA?->format('Y-m-d').'-'.str_pad((string) $a->INAC_ID, 9, '0', STR_PAD_LEFT))->values();

        return view('infraestructura::plataforma.inventario.ficha', [
            'perm' => $perm, 'e' => Inv::recortar($e, $perm), 'historial' => Inv::historial($equipo), 'mants' => array_reverse($mants), 'casos' => $casos,
            'actas' => $actas, 'tiposActa' => InfraestructuraServicio::TIPOS_ACTA, 'actasGestiona' => InfraestructuraServicio::puede('gestionar'),
            'urlQr' => self::urlQr($e['ID']), 'empresas' => Inv::empresas(), 'hoy' => Inv::hoy(),
        ]);
    }

    public function create()
    {
        $perm = Inv::autorizar('gestionar');

        return $this->formulario($perm, null);
    }

    public function edit(int $equipo)
    {
        $perm = Inv::autorizar('gestionar');
        $e = Inv::fila($equipo);
        abort_unless($e, 404, 'No encontré ese equipo.');

        return $this->formulario($perm, Inv::recortar($e, $perm));
    }

    protected function formulario(array $perm, ?array $e)
    {
        $todos = Inv::evaluadas()['filas'];

        return view('infraestructura::plataforma.inventario.form', [
            'perm' => $perm, 'e' => $e, 'empresas' => Inv::empresas(), 'hoy' => Inv::hoy(),
            'sugerencias' => ['Ciudad' => Inv::unicos($todos, 'Ciudad'), 'Proceso' => Inv::unicos($todos, 'Proceso'), 'Cargo' => Inv::unicos($todos, 'Cargo'),
                'SO' => Inv::unicos($todos, 'SO'), 'Office' => Inv::unicos($todos, 'Office'), 'Marca' => Inv::unicos($todos, 'Marca'), 'Proveedor' => Inv::unicos($todos, 'Proveedor')],
        ]);
    }

    /** Campos del formulario que vienen en la petición (los nombres son los de la Plataforma TI). */
    protected function datos(Request $request): array
    {
        $d = [];
        foreach (array_keys(Inv::CAMPOS) as $k) {
            if ($request->has($k)) {
                $d[$k] = $request->input($k) ?? '';
            }
        }

        return $d;
    }

    public function store(Request $request)
    {
        $perm = Inv::autorizar('gestionar');
        $id = Inv::guardar($this->datos($request), null, $perm);
        flash_alert('Equipo registrado.', 'success');

        return redirect()->route('infra.pti.inventario.show', $id);
    }

    public function update(Request $request, int $equipo)
    {
        $perm = Inv::autorizar('gestionar');
        Inv::guardar($this->datos($request), $equipo, $perm, (string) $request->input('nota', ''));
        flash_alert('Cambios guardados.', 'success');

        return redirect()->route('infra.pti.inventario.show', $equipo);
    }

    /**
     * Traspasar a otro usuario (invFicha html:3660): Usuario nuevo*, Cédula, Correo, Cargo, Proceso, Ciudad, Motivo.
     * El responsable (ACTIVOS_FICHAS.TERC_ID) se busca por la cédula si viene; si no, por el nombre exacto.
     * Para dejar constancia firmada se hace un acta de entrega o traslado (Infraestructura › Actas).
     */
    public function traspasar(Request $request, int $equipo)
    {
        $perm = Inv::autorizar('gestionar');
        $request->validate(['Usuario' => 'required|string|max:150', 'Documento' => 'nullable|string|max:30'], ['Usuario.required' => 'Escribe el nombre del usuario nuevo.']);
        $d = ['Usuario' => (string) $request->input('Usuario'), 'Correo' => (string) $request->input('Correo', '')];
        foreach (['Cargo', 'Proceso', 'Ciudad'] as $k) {
            if (trim((string) $request->input($k, '')) !== '') {
                $d[$k] = (string) $request->input($k);
            }
        }
        $tercero = Inv::terceroPorDocumento($request->input('Documento'));
        if ($tercero && $d['Correo'] === '') {
            $d['Correo'] = Inv::correoDeTercero($tercero);
        }
        Inv::guardar($d, $equipo, $perm, (string) $request->input('Motivo', ''), true, $tercero);
        flash_alert('Equipo traspasado a '.$d['Usuario'].'.'.(trim((string) $request->input('Documento')) !== '' && ! $tercero ? ' No encontré un tercero con esa cédula; se buscó por el nombre.' : ''), 'success');

        return redirect()->route('infra.pti.inventario.show', $equipo);
    }

    /** Cambiar estado: Nuevo estado*, Motivo*. */
    public function estado(Request $request, int $equipo)
    {
        $perm = Inv::autorizar('gestionar');
        $request->validate(['Estado' => 'required|in:'.implode(',', Reglas::ESTADOS), 'Motivo' => 'required|string|max:300'],
            ['Estado.required' => 'Elige el nuevo estado.', 'Motivo.required' => 'Escribe el motivo del cambio.']);
        Inv::guardar(['Estado' => $request->input('Estado')], $equipo, $perm, (string) $request->input('Motivo'));
        if (! in_array($request->input('Estado'), ['Activo'], true)) {
            // un equipo que deja de estar activo no conserva mantenimientos pendientes
            Mant::desprogramar([$equipo]);
        }
        flash_alert('Estado actualizado.', 'success');

        return redirect()->route('infra.pti.inventario.show', $equipo);
    }

    /** Registrar mantenimiento desde la ficha: Fecha*, Qué se hizo. Cierra el programado más antiguo y agenda el siguiente. */
    public function mantenimiento(Request $request, int $equipo)
    {
        $perm = Inv::autorizar('gestionar');
        $request->validate(['Fecha' => 'required|date'], ['Fecha.required' => 'Escribe la fecha del mantenimiento.']);
        $f = substr((string) $request->input('Fecha'), 0, 10);
        $e = Inv::fila($equipo);
        abort_unless($e, 404, 'No encontré ese equipo.');
        $nota = (string) $request->input('Nota', '');
        $abierto = Mantenimiento::query()->where('ACFI_ID', $equipo)->whereNull('INMA_HECHA')->orderBy('INMA_PROGRAMADA')->first();
        if ($abierto) {
            $r = Mant::ejecutar($abierto, $f, $nota, $request->input('Minutos'));
            flash_alert('Mantenimiento registrado.'.($r['siguiente'] ? ' Se programó el siguiente.' : ''), 'success');

            return redirect()->route('infra.pti.mantenimientos.show', $abierto->INMA_ID);
        }
        if ($f > (string) $e['UltMantenimiento']) {
            Inv::guardar(['UltMantenimiento' => $f], $equipo, $perm, $nota ?: 'Mantenimiento preventivo');
        } else {
            throw ValidationException::withMessages(['Fecha' => 'El equipo ya tiene un mantenimiento igual o más reciente ('.date('d/m/Y', strtotime($e['UltMantenimiento'])).').']);
        }
        flash_alert('Mantenimiento registrado en la hoja de vida.', 'success');

        return redirect()->route('infra.pti.inventario.show', $equipo);
    }

    public function destroy(int $equipo)
    {
        Inv::autorizar('borrar');
        abort_unless(Inv::fila($equipo), 404, 'No encontré ese equipo.');
        Inv::eliminar($equipo);
        flash_alert('Equipo eliminado del inventario.', 'success');

        return redirect()->route('infra.pti.inventario.index');
    }

    /** Exportar FOR-TI-004 (api_invExportar gs:3108): CSV «;» con BOM o Excel. Con ?ids= exporta solo esos. */
    public function exportar(Request $request)
    {
        $perm = Inv::autorizar('ver');
        $filas = Inv::evaluadas()['filas'];
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids', ''))));
        if ($ids) {
            $filas = array_values(array_filter($filas, fn ($r) => in_array($r['id'], $ids, true)));
        }
        usort($filas, fn ($a, $b) => strcmp((string) $a['ID'], (string) $b['ID']));
        $t = Inv::tablaFor004($filas, $perm);
        $nombre = 'FOR-TI-004_Inventario_'.Inv::hoy();

        if ($request->query('formato') === 'xlsx') {
            $libro = new Spreadsheet;
            $h = $libro->getActiveSheet()->setTitle('FOR-TI-004');
            $h->fromArray($t['titulos'], null, 'A1');
            foreach ($t['filas'] as $i => $f) {
                foreach ($f as $j => $v) {
                    $h->setCellValueExplicit([$j + 1, $i + 2], $v, DataType::TYPE_STRING);
                }
            }
            $h->getStyle([1, 1, count($t['titulos']), 1])->getFont()->setBold(true);
            $h->freezePane('A2');
            foreach (range(1, count($t['titulos'])) as $c) {
                $h->getColumnDimensionByColumn($c)->setAutoSize(true);
            }

            return response()->streamDownload(fn () => (new Xlsx($libro))->save('php://output'), $nombre.'.xlsx',
                ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
        }

        $csv = fn ($v) => '"'.str_replace('"', '""', (string) $v).'"';
        $out = "\xEF\xBB\xBF".implode(';', array_map($csv, $t['titulos']))."\r\n";
        foreach ($t['filas'] as $f) {
            $out .= implode(';', array_map($csv, $f))."\r\n";
        }

        return response($out, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => 'attachment; filename="'.$nombre.'.csv"']);
    }

    /** Hoja de etiquetas QR para imprimir (4 por fila). ?ids=1,2,3 o todos los activos. */
    public function etiquetas(Request $request)
    {
        $perm = Inv::autorizar('ver');
        $filas = Inv::evaluadas()['filas'];
        $ids = array_filter(array_map('intval', explode(',', (string) $request->query('ids', ''))));
        $filas = array_values(array_filter($filas, fn ($r) => $ids ? in_array($r['id'], $ids, true) : ! in_array($r['Estado'], ['De baja', 'Donación'], true)));
        usort($filas, fn ($a, $b) => strcmp((string) $a['ID'], (string) $b['ID']));

        return view('infraestructura::plataforma.inventario.etiquetas', [
            'etiquetas' => array_map(fn ($r) => ['ID' => $r['ID'], 'Etiqueta' => $r['Etiqueta'], 'Tipo' => $r['Tipo'], 'Usuario' => $r['Usuario'], 'url' => self::urlQr($r['ID'])], $filas),
        ]);
    }

    /** Dirección que va en el QR: tecnologia/equipo/{ID}. Los QR ya impresos (?eq=EQ-0001) usan el mismo código. */
    public static function urlQr(string $id): string
    {
        return route('infra.pti.qr', ['codigo' => $id]);
    }

    /** Datos de apoyo para pantallas de otros frentes (p. ej. el acta). */
    public static function etiquetaEquipo(array $e): string
    {
        return implode(' · ', array_filter([$e['Etiqueta'] ?? '', $e['Tipo'] ?? '', trim(($e['Marca'] ?? '').' '.($e['Modelo'] ?? ''))]));
    }

    public static function iconoTipo(string $tipoNombre): string
    {
        return Reglas::ICONOS[Reglas::tipoClave($tipoNombre) ?? 'otro'] ?? 'fas fa-plug';
    }

    public static function num($n): string
    {
        return ActaFor002::num($n);
    }

    public static function llevaActa(string $tipo): bool
    {
        return ReglasMantenimiento::llevaActa($tipo);
    }
}

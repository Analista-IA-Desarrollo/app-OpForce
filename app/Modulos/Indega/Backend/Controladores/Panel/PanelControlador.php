<?php

namespace App\Modulos\Indega\Backend\Controladores\Panel;

use App\Modulos\Indega\Backend\Servicios\Apoyo\Contexto;
use App\Modulos\Indega\Backend\Servicios\Operacion\EstadoServicio;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Panel de INDEGA dentro de OpForce, ya nativo (Laravel + PostgreSQL). Un módulo por URL
 * (clientes/indega/m/{modulo}), con el menú del área INDEGA de config/areas.php.
 * Los módulos que todavía no se han pasado siguen abriendo la versión anterior (IndegaController).
 */
class PanelControlador extends Controller
{
    /** Módulos ya nativos => [título, vista]. */
    public const NATIVOS = [
        'envivo' => ['Operación en vivo', 'envivo'],
        'usuarios' => ['Usuarios', 'usuarios'],
        'carga' => ['Carga SAP', 'carga'],
        'membretes' => ['Marbetes', 'marbetes'],
        'zonas' => ['Familias', 'familias'],
        'qr' => ['QR de familias', 'qr'],
        'configuracion' => ['Configuración', 'configuracion'],
        'analiticas' => ['Analítica', 'analiticas'],
        'indicadores' => ['Indicadores', 'indicadores'],
        'decisiones' => ['Tablero de decisiones', 'decisiones'],
        'desempeno' => ['Desempeño', 'desempeno'],
        'historial' => ['Historial', 'historial'],
        'reportes' => ['Reportes', 'reportes'],
        // Día completo (tablero «Indega completo»)
        'planeacion' => ['Planeación de capacidad', 'planeacion'],
        'muelles' => ['Muelles y patio', 'muelles'],
        'despacho' => ['Despacho', 'despacho'],
        'bloqueos' => ['Bloqueos', 'bloqueos'],
        'retornos' => ['Devoluciones y envases', 'retornos'],
        'equipos' => ['Equipos', 'equipos'],
        'tarifas' => ['Tarifas de bodega', 'tarifas'],
        // WMS fase 1 (app original, Documentos/WMS-FASE1.md)
        'inventario' => ['Inventario', 'inventario'],
        // Flujos y mapas del tablero de diseño (solo lectura)
        'wms' => ['Indega hacia un WMS', 'wms'],
    ];

    /** Módulos que además piden un permiso propio. */
    public const PERMISO = ['tarifas' => 'indega-facturar'];

    public function __construct(protected EstadoServicio $estado) {}

    public static function esNativo(?string $modulo): bool
    {
        return isset(self::NATIVOS[$modulo]);
    }

    public function modulo(Request $request, string $modulo)
    {
        abort_unless(self::esNativo($modulo), 404);
        abort_if(isset(self::PERMISO[$modulo]) && ! $request->user()->can(self::PERMISO[$modulo]), 403);
        if ($request->filled('bodega')) {
            Contexto::elegir((int) $request->query('bodega'));
        }
        $b = Contexto::bodega();

        return view('indega::nativo.panel.'.self::NATIVOS[$modulo][1], [
            'modulo' => $modulo,
            'titulo' => self::NATIVOS[$modulo][0],
            'bodega' => $b,
            // Auditoría 2026-12 (M17): solo las bodegas que el usuario puede ver.
            'bodegas' => Contexto::bodegasDe($request->user())->orderBy('BODE_NOMBRE')->get(['BODE_ID', 'BODE_NOMBRE']),
            'puedeOperar' => $request->user()->can('indega-operar'),
            'puedeAsignar' => Contexto::veTodas($request->user()),
            'estadoInicial' => $this->estado->panel($b),
        ]);
    }

    /** Estado completo del turno (las pantallas lo piden al cargar y cada vez que algo cambia). */
    public function estado()
    {
        return response()->json($this->estado->panel(Contexto::bodega()));
    }
}

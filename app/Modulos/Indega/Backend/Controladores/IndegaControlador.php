<?php

namespace App\Modulos\Indega\Backend\Controladores;

use App\Modulos\Indega\Backend\Controladores\Panel\PanelControlador;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

/**
 * Indega dentro de OpForce: todas las pantallas del panel son nativas (Laravel + PostgreSQL)
 * y las atiende PanelControlador. La versión anterior (React + Firebase) se retiró;
 * su código quedó en respaldos-zafora/indega-firebase (ver el mapa del traslado en docs/ARQUITECTURA.md).
 */
class IndegaControlador extends Controller
{
    public const MODULOS = [
        'envivo' => ['Operación en vivo', 'fas fa-tower-broadcast', 'Ciudad 3D, plano del centro de distribución y pantalla en vivo de cada familia.'],
        'carga' => ['Carga SAP', 'fas fa-file-arrow-up', 'Sube el PDF o Excel de SAP del día y se crean los marbetes por familia.'],
        'usuarios' => ['Usuarios', 'fas fa-users', 'Armadores, supervisores y patinadores: cédula, familia asignada y estado.'],
        'zonas' => ['Familias', 'fas fa-boxes-stacked', 'Familias (zonas) de producto, su ubicación y su orden.'],
        'membretes' => ['Marbetes', 'fas fa-file-lines', 'Todos los marbetes del turno: estado, armador, tiempos e incidencias.'],
        'qr' => ['QR de familias', 'fas fa-qrcode', 'Imprime los códigos QR que el armador escanea en cada familia.'],
        'analiticas' => ['Analítica', 'fas fa-chart-line', 'Tendencias, cuellos de botella y hallazgos automáticos.'],
        'indicadores' => ['Indicadores', 'fas fa-gauge-high', 'Cumplimiento, unidades por hora, rendimiento y costo por periodo.'],
        'decisiones' => ['Tablero de decisiones', 'fas fa-scale-balanced', 'Indicadores contra metas de mercado (SCOR y WERC), qué decidir, bitácora de decisiones y Excel.'],
        'desempeno' => ['Desempeño', 'fas fa-trophy', 'Ranking, niveles y puntos de cada armador.'],
        'historial' => ['Historial', 'fas fa-clock-rotate-left', 'Jornadas anteriores y lo que pasó en cada una.'],
        'reportes' => ['Reportes', 'fas fa-file-export', 'Reportes en HTML, PDF y CSV para el cliente.'],
        'configuracion' => ['Configuración', 'fas fa-gear', 'Metas, pausas permitidas, prioridades, ritmo y datos de la empresa.'],
        'planeacion' => ['Planeación de capacidad', 'fas fa-people-arrows', 'Cuánta gente hace falta para la carga del día, por familia.'],
        'muelles' => ['Muelles y patio', 'fas fa-truck-ramp-box', 'Citas por puerta, fila del patio y lecturas de la cámara de portería.'],
        'despacho' => ['Despacho', 'fas fa-truck-fast', 'Auditoría de pallets, manifiesto de cada camión, cargue y cross-dock.'],
        'bloqueos' => ['Bloqueos', 'fas fa-ban', 'SKU, marbetes o camiones detenidos por calidad, retiro o problema comercial.'],
        'retornos' => ['Devoluciones y envases', 'fas fa-rotate-left', 'Lo que vuelve en el camión y el saldo de envases retornables.'],
        'equipos' => ['Equipos', 'fas fa-dolly', 'Montacargas, baterías, celulares y escáneres: quién usa qué y sus fallas.'],
        'tarifas' => ['Tarifas de bodega', 'fas fa-file-invoice-dollar', 'Valor de cada servicio por cliente; se cobra en la prefactura de Facturación.'],
        'inventario' => ['Inventario', 'fas fa-warehouse', 'Existencias por ubicación y lote, kardex, traslados, ajustes, bloqueos y etiquetas QR de ubicaciones.'],
        'wms' => ['Indega hacia un WMS', 'fas fa-diagram-project', 'Flujos, mapas y tablas del tablero de diseño, y qué pieza ya está en el sistema.'],
    ];

    public function modulo(Request $request, ?string $modulo = null)
    {
        // La «Facturación logística» se retiró: la prefactura se hace en Facturación y aquí quedan las tarifas.
        if ($modulo === 'facturacion') {
            return redirect()->route('indega.modulo', ['modulo' => 'tarifas'] + $request->query());
        }
        $modulo = $modulo && PanelControlador::esNativo($modulo) ? $modulo : 'usuarios';
        abort_unless($request->user()->can('indega-operar') || $request->user()->can('clientes-indega'), 403);

        return app(PanelControlador::class)->modulo($request, $modulo);
    }

    /** Enlaces viejos a la app de React (indega/app/admin?mod=x): llevan a la pantalla nativa. */
    public function app(Request $request)
    {
        return redirect()->route('indega.modulo', ['modulo' => PanelControlador::esNativo($request->query('mod')) ? $request->query('mod') : 'usuarios']);
    }
}

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menú (tabla NAVEGACION): las pantallas del día completo de INDEGA y «Indega hacia un WMS».
 * Las operativas van después de «QR de familias»; Facturación y el WMS, antes de «Indicadores».
 * Conserva el orden que el administrador ya tenga en las demás opciones.
 * (Los mismos ítems están en config/areas.php para instalaciones nuevas.)
 */
return new class extends Migration
{
    private const VER = ['clientes-indega', 'app-dashboard'];

    protected function opciones(): array
    {
        return [
            // [url, nombre, ícono, sección, descripción, permisos, va después de]
            ['clientes/indega/m/planeacion', 'Planeación de capacidad', 'fas fa-people-arrows', 'operacion', 'Gente necesaria para la carga del día.', self::VER, 'clientes/indega/m/qr'],
            ['clientes/indega/m/muelles', 'Muelles y patio', 'fas fa-truck-ramp-box', 'operacion', 'Citas por puerta, patio y portería.', self::VER, 'clientes/indega/m/planeacion'],
            ['clientes/indega/m/despacho', 'Despacho', 'fas fa-truck-fast', 'operacion', 'Auditoría, manifiestos, cargue y cross-dock.', self::VER, 'clientes/indega/m/muelles'],
            ['clientes/indega/m/bloqueos', 'Bloqueos', 'fas fa-ban', 'operacion', 'SKU, marbetes o camiones detenidos.', self::VER, 'clientes/indega/m/despacho'],
            ['clientes/indega/m/retornos', 'Devoluciones y envases', 'fas fa-rotate-left', 'operacion', 'Regreso de ruta y saldo de envases.', self::VER, 'clientes/indega/m/bloqueos'],
            ['clientes/indega/m/equipos', 'Equipos', 'fas fa-dolly', 'operacion', 'Montacargas, baterías y celulares del turno.', self::VER, 'clientes/indega/m/retornos'],
            ['clientes/indega/m/wms', 'Indega hacia un WMS', 'fas fa-diagram-project', 'panel', 'Flujos y mapas del tablero de diseño, y lo ya construido.', self::VER, 'antes:clientes/indega/m/indicadores'],
            ['clientes/indega/m/facturacion', 'Facturación logística', 'fas fa-file-invoice-dollar', 'panel', 'Tarifas y prefacturas por cliente.', ['indega-facturar'], 'antes:clientes/indega/m/indicadores'],
        ];
    }

    public function up(): void
    {
        if (! Schema::hasTable('NAVEGACION')) {
            return;
        }
        $padre = DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', 'indega')->value('NAVE_ID');
        if (! $padre) {
            return;
        }

        DB::transaction(function () use ($padre) {
            $lista = DB::table('NAVEGACION')->where('NAVE_PADRE', $padre)->orderBy('NAVE_ORDEN')->orderBy('NAVE_ID')->get(['NAVE_ID', 'NAVE_URL'])
                ->map(fn ($r) => ['id' => $r->NAVE_ID, 'url' => trim((string) $r->NAVE_URL, '/')])->all();

            foreach ($this->opciones() as [$url, $nombre, $icono, $seccion, $desc, $can, $lugar]) {
                if (collect($lista)->contains('url', $url)) {
                    continue;
                }
                $id = (int) DB::table('NAVEGACION')->insertGetId([
                    'NAVE_TIPO' => 'opcion', 'NAVE_PADRE' => $padre, 'NAVE_ORDEN' => 0, 'NAVE_URL' => $url, 'NAVE_NOMBRE' => $nombre,
                    'NAVE_ICONO' => $icono, 'NAVE_SECCION' => $seccion, 'NAVE_DESCRIPCION' => $desc,
                    'NAVE_DATOS' => json_encode(['extra' => true, 'can' => $can]),
                    'NAVE_ACTIVO' => true, 'NAVE_CREADOPOR' => 'SYSTEM', 'NAVE_FECHACREADO' => now(),
                ], 'NAVE_ID');

                $antes = str_starts_with($lugar, 'antes:');
                $ancla = array_search($antes ? substr($lugar, 6) : $lugar, array_column($lista, 'url'), true);
                $pos = $ancla === false ? count($lista) : ($antes ? $ancla : $ancla + 1);
                array_splice($lista, $pos, 0, [['id' => $id, 'url' => $url]]);
            }

            foreach (array_values($lista) as $i => $o) {
                DB::table('NAVEGACION')->where('NAVE_ID', $o['id'])->update(['NAVE_ORDEN' => $i]);
            }
        });
        Cache::forget('navegacion.estructura.v1');
    }

    public function down(): void
    {
        if (Schema::hasTable('NAVEGACION')) {
            DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->whereIn('NAVE_URL', array_column($this->opciones(), 0))->delete();
            Cache::forget('navegacion.estructura.v1');
        }
    }
};

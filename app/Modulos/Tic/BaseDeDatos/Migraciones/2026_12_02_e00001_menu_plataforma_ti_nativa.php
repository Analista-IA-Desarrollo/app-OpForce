<?php

use App\Nucleo\Backend\Servicios\Navegacion\MenuNavegacionServicio;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Plataforma TI · fase 2 (frente E): el menú (tabla NAVEGACION, área «plataforma-ti») deja de apuntar al iframe de
 * Google (tecnologia/plataforma-ti/{vista}) y abre las pantallas nativas, cada una con los permisos de §2.1 / §2.2.
 * Agrega «Costos por caso» y «Administración». Retira del área Infraestructura el enlace duplicado
 * «Mantenimiento de equipos TI» del módulo Mantenimiento (D9). Idempotente: se puede correr varias veces.
 * Si NAVEGACION está vacía, el menú sale de config/areas.php, que tiene los mismos cambios.
 */
return new class extends Migration
{
    private const AREA = 'plataforma-ti';

    private const MANT_TI = 'mantenimiento/equipos?grupo=EQUIPOS+DE+COMPUTO';

    /** vista => [url nativa, nombre, icono, sección, descripción, can] (en el orden del menú). */
    private function opciones(): array
    {
        $area = ['tic-admin', 'tic-gestionar', 'tic-gerencia'];
        $finanzas = ['tic-admin', 'tic-gerencia'];

        return [
            'resumen' => ['tic/pti/resumen', 'Resumen', 'fas fa-gauge', 'panel', 'Panorama del área: casos, tiempos y pendientes.', $area],
            'ejecutivo' => ['tic/pti/ejecutivo', 'Resumen ejecutivo', 'fas fa-briefcase', 'panel', 'Informe para gerencia, en pantalla o PDF.', $finanzas],
            'indicadores' => ['tic/pti/indicadores', 'Indicadores TI', 'fas fa-chart-line', 'panel', 'Los 14 indicadores del área con metas y semáforo.', $area],
            'costos' => ['tic/pti/costos', 'Costos por caso', 'fas fa-coins', 'panel', 'Costo de la atención de cada caso.', $finanzas],
            'soporte' => ['tic/pti/casos', 'Casos de soporte', 'fas fa-life-ring', 'operacion', 'Casos por línea de soporte, prioridad, responsable y tiempos.', $area],
            'solicitudes' => ['tic/pti/mis-solicitudes', 'Mis solicitudes', 'fas fa-inbox', 'operacion', 'Lo que he pedido a TI y su estado.', ['tic-solicitar']],
            'proyectos' => ['tic/pti/proyectos', 'Proyectos', 'fas fa-diagram-project', 'operacion', 'Portafolio de proyectos, tareas y su retorno.', $area],
            'desarrollo' => ['tic/pti/desarrollo', 'Desarrollo', 'fas fa-code', 'operacion', 'Capacidad, riesgo y cronograma del equipo de desarrollo.', $area],
            'inventario' => ['tecnologia/inventario', 'Inventario y mantenimiento', 'fas fa-laptop-medical', 'operacion', 'Equipos, mantenimientos, actas y fotos.', ['infra-ver', 'infra-gestionar']],
            'documentos' => ['tic/pti/documentos', 'Documentos', 'fas fa-folder-open', 'otros', 'Documentos de calidad del área, versionados en OpForce.', $area],
            'presupuesto' => ['tic/pti/presupuesto', 'Presupuesto', 'fas fa-sack-dollar', 'otros', 'Presupuesto del área y su ejecución.', $finanzas],
            'facturas' => ['tic/pti/facturas', 'Facturas', 'fas fa-file-invoice-dollar', 'otros', 'Facturas de proveedores de TI.', $finanzas],
            'encuesta' => ['tic/pti/encuesta', 'Encuesta de sistemas', 'fas fa-square-poll-vertical', 'otros', 'Encuesta trimestral de satisfacción.', $finanzas],
            'admin' => ['tic/pti/administracion', 'Administración', 'fas fa-user-gear', 'catalogos', 'Usuarios y roles, configuración, catálogos y automatizaciones.', ['tic-admin']],
        ];
    }

    public function up(): void
    {
        if (! Schema::hasTable('NAVEGACION')) {
            return;
        }
        $area = DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', self::AREA)->first();
        if ($area) {
            $datos = json_decode($area->NAVE_DATOS ?? '[]', true) ?: [];
            $datos['prefixes'] = ['tecnologia/plataforma-ti', 'tic/pti', 'tecnologia/inventario', 'tecnologia/equipo'];
            $datos['hub'] = false;
            DB::table('NAVEGACION')->where('NAVE_ID', $area->NAVE_ID)->update([
                'NAVE_DESCRIPCION' => 'La Plataforma TI en OpForce: casos, indicadores, proyectos, inventario, documentos, presupuesto, facturas y encuesta.',
                'NAVE_DATOS' => json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'NAVE_MODIFICADOPOR' => 'SYSTEM', 'NAVE_FECHAMODIFICADO' => now(),
            ]);
            $orden = 0;
            foreach ($this->opciones() as $vista => [$url, $nombre, $icono, $seccion, $desc, $can]) {
                $fila = DB::table('NAVEGACION')->where('NAVE_PADRE', $area->NAVE_ID)->where('NAVE_TIPO', 'opcion')
                    ->whereIn('NAVE_URL', [$url, 'tecnologia/plataforma-ti/'.$vista])->orderByRaw('"NAVE_URL" = ? desc', [$url])->first();
                $valores = ['NAVE_URL' => $url, 'NAVE_NOMBRE' => $nombre, 'NAVE_ICONO' => $icono, 'NAVE_SECCION' => $seccion, 'NAVE_DESCRIPCION' => $desc, 'NAVE_ORDEN' => $orden++,
                    'NAVE_ACTIVO' => true, 'PERM_ID' => null, 'NAVE_DATOS' => json_encode(['extra' => true, 'can' => $can])];
                if ($fila) {
                    DB::table('NAVEGACION')->where('NAVE_ID', $fila->NAVE_ID)->update($valores + ['NAVE_MODIFICADOPOR' => 'SYSTEM', 'NAVE_FECHAMODIFICADO' => now()]);
                } else {
                    DB::table('NAVEGACION')->insert($valores + ['NAVE_PADRE' => $area->NAVE_ID, 'NAVE_TIPO' => 'opcion', 'NAVE_CREADOPOR' => 'SYSTEM', 'NAVE_FECHACREADO' => now()]);
                }
            }
        }
        // D9: el mantenimiento de equipos de TI vive ahora en Inventario y mantenimiento.
        DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', self::MANT_TI)
            ->whereIn('NAVE_PADRE', DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', 'infraestructura')->select('NAVE_ID'))
            ->update(['NAVE_ACTIVO' => false, 'NAVE_MODIFICADOPOR' => 'SYSTEM', 'NAVE_FECHAMODIFICADO' => now()]);
        MenuNavegacionServicio::limpiarCache();
    }

    public function down(): void
    {
        if (! Schema::hasTable('NAVEGACION')) {
            return;
        }
        $area = DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', self::AREA)->first();
        if ($area) {
            foreach ($this->opciones() as $vista => [$url]) {
                $q = DB::table('NAVEGACION')->where('NAVE_PADRE', $area->NAVE_ID)->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', $url);
                if (in_array($vista, ['costos', 'admin'], true)) {
                    $q->delete();
                } else {
                    $q->update(['NAVE_URL' => 'tecnologia/plataforma-ti/'.$vista, 'NAVE_DATOS' => json_encode(['extra' => true, 'can' => ['tic-solicitar']])]);
                }
            }
        }
        DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', self::MANT_TI)->update(['NAVE_ACTIVO' => true]);
        MenuNavegacionServicio::limpiarCache();
    }
};

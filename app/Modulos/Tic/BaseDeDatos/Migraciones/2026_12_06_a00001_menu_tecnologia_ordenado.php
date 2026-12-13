<?php

use App\Nucleo\Backend\Servicios\Navegacion\MenuNavegacionServicio;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Menú del proceso «Tecnología e Infraestructura» ordenado (tabla NAVEGACION), sin pantallas repetidas:
 *   Panel TI · Mesa de servicios · Proyectos · Infraestructura · Gestión del área · Administración TI.
 * Las pantallas viejas de Tic (tic/solicitudes, tic/mesa, tic/categorias, tic/proyectos) y el área «Plataforma TI»
 * desaparecen: sus opciones pasan a las pantallas nativas /tic/pti/* y /tecnologia/inventario. «Manuales y guías» queda
 * dentro de Gestión del área. Las solicitudes de usuario de Gestión Humana llegan a TI como casos (Casos de soporte),
 * así que la opción «Usuarios: ingresos y retiros» sale de Tecnología (el área de Gestión Humana no cambia).
 * Las opciones existentes se mueven (conservan su NAVE_ID); las que el administrador agregó a mano en un área que
 * desaparece pasan al área nueva equivalente. Idempotente. Si NAVEGACION está vacía, el menú sale de config/areas.php,
 * que tiene la misma estructura.
 */
return new class extends Migration
{
    private const PROCESO = 'tecnologia';

    private const DESCRIPCION = 'Mesa de servicios, proyectos, inventario de equipos, documentos, presupuesto y manuales del área de TI.';

    private const DESCRIPCION_ANTES = 'Mesa de servicios TIC, proyectos, manuales y el inventario de equipos con sus actas.';

    /** Estructura nueva: clave => [nombre, icono, color, descripción, datos del área, opciones]. Opción: [url, nombre, icono, sección, descripción, can, primaria]. */
    private function despues(): array
    {
        $area = ['tic-admin', 'tic-gestionar', 'tic-gerencia'];
        $finanzas = ['tic-admin', 'tic-gerencia'];
        $equipo = ['tic-admin', 'tic-gestionar'];
        $infra = ['infra-ver', 'infra-gestionar'];

        return [
            'ti-panel' => ['Panel TI', 'fas fa-gauge', '#3F6E7D', 'Cómo va el área de TI: resumen, indicadores, informe ejecutivo y costos de la atención.',
                ['prefixes' => ['tic/pti/resumen', 'tic/pti/indicadores', 'tic/pti/ejecutivo', 'tic/pti/costos'], 'hub' => false], [
                    ['tic/pti/resumen', 'Resumen', 'fas fa-gauge', 'panel', 'Panorama del área: casos, tiempos y pendientes.', $area, false],
                    ['tic/pti/indicadores', 'Indicadores TI', 'fas fa-chart-line', 'panel', 'Los 14 indicadores del área con metas y semáforo.', $area, false],
                    ['tic/pti/ejecutivo', 'Resumen ejecutivo', 'fas fa-briefcase', 'panel', 'Informe para gerencia, en pantalla o PDF.', $finanzas, false],
                    ['tic/pti/costos', 'Costos por caso', 'fas fa-coins', 'panel', 'Costo de la atención de cada caso.', $finanzas, false],
                ]],
            'mesa' => ['Mesa de servicios', 'fas fa-headset', '#5B8A9A', 'Pide ayuda a TI y sigue tus casos; el equipo los atiende con sus tiempos de respuesta.',
                ['prefixes' => ['tic/pti/casos', 'tic/pti/mis-solicitudes', 'tic/pti/recurrentes', 'tic/pti/acceso', 'tic/solicitudes', 'tic/mesa']], [
                    ['tic/pti/casos/nuevo', 'Pedir ayuda', 'fas fa-circle-plus', 'operacion', 'Soporte, accesos, equipos o un desarrollo nuevo.', ['tic-solicitar', 'tic-admin', 'tic-gestionar'], true],
                    ['tic/pti/mis-solicitudes', 'Mis solicitudes', 'fas fa-inbox', 'operacion', 'Lo que he pedido a TI y su estado.', ['tic-solicitar'], false],
                    ['tic/pti/casos', 'Casos de soporte', 'fas fa-life-ring', 'operacion', 'Casos por línea de soporte, prioridad, responsable y tiempos (incluye ingresos y retiros de usuarios).', $area, false],
                    ['tic/pti/recurrentes', 'Problemas recurrentes', 'fas fa-repeat', 'operacion', 'Lo que se repite: usuarios, equipos y problemas de fondo.', $area, false],
                ]],
            'proyectos' => ['Proyectos', 'fas fa-diagram-project', '#4F7D8D', 'Portafolio de proyectos y desarrollos: tareas, capacidad del equipo, requerimientos y retorno.',
                ['prefixes' => ['tic/pti/proyectos', 'tic/pti/tareas', 'tic/pti/desarrollo', 'tic/pti/requerimientos', 'tic/proyectos', 'tic/tareas']], [
                    ['tic/pti/proyectos', 'Portafolio', 'fas fa-diagram-project', 'operacion', 'Proyectos por estado, avance y retorno (ROI).', $area, false],
                    ['tic/pti/tareas', 'Tablero de tareas', 'fas fa-table-columns', 'operacion', 'Tareas de todos los proyectos por estado.', $area, false],
                    ['tic/pti/desarrollo', 'Desarrollo', 'fas fa-code', 'operacion', 'Capacidad, riesgo y cronograma del equipo de desarrollo.', $area, false],
                    ['tic/pti/requerimientos/cargar', 'Cargar requerimientos', 'fas fa-file-import', 'operacion', 'Carga los requerimientos de un proyecto desde la plantilla .xlsx.', $equipo, false],
                ]],
            'infraestructura' => ['Infraestructura', 'fas fa-server', '#477584', 'Inventario de equipos de cómputo y comunicaciones, mantenimientos y actas de entrega.',
                ['prefixes' => ['tecnologia/inventario', 'tecnologia/equipo', 'infraestructura']], [
                    ['tecnologia/inventario', 'Inventario de equipos', 'fas fa-laptop', 'operacion', 'Computadores, celulares, impresoras y red con su ficha, responsable y QR.', $infra, false],
                    ['tecnologia/inventario/mantenimientos', 'Mantenimientos', 'fas fa-screwdriver-wrench', 'operacion', 'Plan de mantenimiento preventivo y sus actas.', $infra, false],
                    ['infraestructura/actas', 'Actas de entrega', 'fas fa-file-signature', 'operacion', 'Entregas, devoluciones y bajas con su acta en PDF.', $infra, false],
                    ['infraestructura/actas/nueva', 'Nueva acta', 'fas fa-circle-plus', 'operacion', 'Entrega o recibe equipos con firma.', ['infra-gestionar'], true],
                ]],
            'gestion-ti' => ['Gestión del área', 'fas fa-folder-tree', '#6A97A6', 'Documentos de calidad, manuales y guías, presupuesto, facturas y encuesta de satisfacción.',
                ['prefixes' => ['tic/pti/documentos', 'tic/pti/presupuesto', 'tic/pti/facturas', 'tic/pti/encuesta', 'tic/conocimiento']], [
                    ['tic/pti/documentos', 'Documentos', 'fas fa-folder-open', 'operacion', 'Documentos de calidad del área, versionados en OpForce.', $area, false],
                    ['tic/conocimiento', 'Manuales y guías', 'fas fa-book-open', 'operacion', 'Manuales, instructivos y preguntas frecuentes de cada proceso.', ['tic-solicitar', 'tic-gestionar', 'tic-admin'], false],
                    ['tic/pti/presupuesto', 'Presupuesto', 'fas fa-sack-dollar', 'documentos', 'Presupuesto del área y su ejecución.', $finanzas, false],
                    ['tic/pti/facturas', 'Facturas', 'fas fa-file-invoice-dollar', 'documentos', 'Facturas de proveedores de TI.', $finanzas, false],
                    ['tic/pti/encuesta', 'Encuesta de sistemas', 'fas fa-square-poll-vertical', 'otros', 'Encuesta trimestral de satisfacción.', $finanzas, false],
                ]],
            'ti-administracion' => ['Administración TI', 'fas fa-user-gear', '#3F6E7D', 'Usuarios y roles de TI, configuración, catálogos y automatizaciones.',
                ['prefixes' => ['tic/pti/administracion', 'tic/categorias'], 'hub' => false], [
                    ['tic/pti/administracion', 'Administración', 'fas fa-user-gear', 'catalogos', 'Usuarios y roles, configuración, catálogos y automatizaciones.', ['tic-admin'], false],
                ]],
        ];
    }

    /** Estructura anterior (la que había en zafora_nueva el 28-nov-2026), para down(). */
    private function antes(): array
    {
        $area = ['tic-admin', 'tic-gestionar', 'tic-gerencia'];
        $finanzas = ['tic-admin', 'tic-gerencia'];
        $todos = ['tic-solicitar', 'tic-gestionar'];
        $infra = ['infra-ver', 'infra-gestionar'];

        return [
            'mesa' => ['Mesa de servicios TIC', 'fas fa-headset', '#5B8A9A', 'Pide soporte, accesos, equipos o desarrollos y sigue la respuesta con sus tiempos de atención.',
                ['prefixes' => ['tic/solicitudes', 'tic/mesa', 'tic/categorias']], [
                    ['tic/solicitudes/nueva', 'Pedir ayuda a TIC', 'fas fa-circle-plus', 'operacion', 'Soporte, acceso, equipo, manual o un desarrollo nuevo.', $todos, true],
                    ['tic/solicitudes', 'Mis solicitudes', 'fas fa-inbox', 'operacion', 'Estado y respuestas de lo que has pedido.', $todos, false],
                    ['tic/mesa', 'Tablero de la mesa', 'fas fa-table-columns', 'operacion', 'Atiende las solicitudes por estado y prioridad.', ['tic-gestionar'], false],
                    ['tic/categorias', 'Categorías y tiempos', 'fas fa-stopwatch', 'catalogos', 'Tipos de solicitud y tiempos de respuesta (ANS).', ['tic-admin'], false],
                ]],
            'proyectos' => ['Proyectos TIC', 'fas fa-diagram-project', '#4F7D8D', 'Portafolio de proyectos y desarrollos: fases, responsables, avance y entregas.',
                ['prefixes' => ['tic/proyectos']], [
                    ['tic/proyectos', 'Portafolio de proyectos', 'fas fa-diagram-project', 'operacion', 'Todos los proyectos por fase y avance.', $todos, false],
                    ['tic/proyectos/nuevo', 'Nuevo proyecto', 'fas fa-circle-plus', 'operacion', 'Registra un proyecto o desarrollo.', ['tic-gestionar'], true],
                ]],
            'conocimiento' => ['Manuales y guías', 'fas fa-book-open', '#6A97A6', 'Manuales, instructivos y preguntas frecuentes de cada proceso.',
                ['prefixes' => ['tic/conocimiento']], [
                    ['tic/conocimiento', 'Biblioteca', 'fas fa-book-open', 'operacion', 'Busca un manual o una guía.', $todos, false],
                    ['tic/conocimiento/nuevo', 'Nuevo artículo', 'fas fa-pen-to-square', 'operacion', 'Escribe un manual o una guía.', ['tic-gestionar'], true],
                ]],
            'infraestructura' => ['Infraestructura', 'fas fa-server', '#477584', 'Inventario de equipos de cómputo y comunicaciones, asignaciones y actas de entrega.',
                ['prefixes' => ['infraestructura']], [
                    ['infraestructura/equipos', 'Equipos', 'fas fa-laptop', 'operacion', 'Computadores, celulares, impresoras y red con su ficha técnica.', $infra, false],
                    ['infraestructura/actas', 'Actas de entrega', 'fas fa-file-signature', 'operacion', 'Entregas, devoluciones y bajas con su acta en PDF.', $infra, false],
                    ['infraestructura/actas/nueva', 'Nueva acta', 'fas fa-circle-plus', 'operacion', 'Entrega o recibe equipos con firma.', ['infra-gestionar'], true],
                ]],
            'plataforma-ti' => ['Plataforma TI', 'fas fa-laptop-code', '#3F6E7D', 'La Plataforma TI en OpForce: casos, indicadores, proyectos, inventario, documentos, presupuesto, facturas y encuesta.',
                ['prefixes' => ['tecnologia/plataforma-ti', 'tic/pti', 'tecnologia/inventario', 'tecnologia/equipo'], 'hub' => false], [
                    ['tic/pti/resumen', 'Resumen', 'fas fa-gauge', 'panel', 'Panorama del área: casos, tiempos y pendientes.', $area, false],
                    ['tic/pti/ejecutivo', 'Resumen ejecutivo', 'fas fa-briefcase', 'panel', 'Informe para gerencia, en pantalla o PDF.', $finanzas, false],
                    ['tic/pti/indicadores', 'Indicadores TI', 'fas fa-chart-line', 'panel', 'Los 14 indicadores del área con metas y semáforo.', $area, false],
                    ['tic/pti/costos', 'Costos por caso', 'fas fa-coins', 'panel', 'Costo de la atención de cada caso.', $finanzas, false],
                    ['tic/pti/casos', 'Casos de soporte', 'fas fa-life-ring', 'operacion', 'Casos por línea de soporte, prioridad, responsable y tiempos.', $area, false],
                    ['gestion-humana/solicitudes-ti?bandeja=ti', 'Usuarios: ingresos y retiros', 'fas fa-user-gear', 'operacion', 'Solicitudes de Gestión Humana para crear, reemplazar o inactivar usuarios.', ['gh-solicitudes-ti-atender'], false],
                    ['tic/pti/mis-solicitudes', 'Mis solicitudes', 'fas fa-inbox', 'operacion', 'Lo que he pedido a TI y su estado.', ['tic-solicitar'], false],
                    ['tic/pti/proyectos', 'Proyectos', 'fas fa-diagram-project', 'operacion', 'Portafolio de proyectos, tareas y su retorno.', $area, false],
                    ['tic/pti/desarrollo', 'Desarrollo', 'fas fa-code', 'operacion', 'Capacidad, riesgo y cronograma del equipo de desarrollo.', $area, false],
                    ['tecnologia/inventario', 'Inventario y mantenimiento', 'fas fa-laptop-medical', 'operacion', 'Equipos, mantenimientos, actas y fotos.', $infra, false],
                    ['tic/pti/documentos', 'Documentos', 'fas fa-folder-open', 'otros', 'Documentos de calidad del área, versionados en OpForce.', $area, false],
                    ['tic/pti/presupuesto', 'Presupuesto', 'fas fa-sack-dollar', 'otros', 'Presupuesto del área y su ejecución.', $finanzas, false],
                    ['tic/pti/facturas', 'Facturas', 'fas fa-file-invoice-dollar', 'otros', 'Facturas de proveedores de TI.', $finanzas, false],
                    ['tic/pti/encuesta', 'Encuesta de sistemas', 'fas fa-square-poll-vertical', 'otros', 'Encuesta trimestral de satisfacción.', $finanzas, false],
                    ['tic/pti/administracion', 'Administración', 'fas fa-user-gear', 'catalogos', 'Usuarios y roles, configuración, catálogos y automatizaciones.', ['tic-admin'], false],
                ]],
        ];
    }

    public function up(): void
    {
        $this->aplicar($this->despues(), self::DESCRIPCION,
            // Opciones que ya no van: pantallas viejas, acciones que quedan dentro de su pantalla, el mantenimiento de TI
            // del módulo Mantenimiento (ya estaba inactivo) y la bandeja de Gestión Humana (ahora son casos).
            ['tic/solicitudes/nueva', 'tic/solicitudes', 'tic/mesa', 'tic/categorias', 'tic/proyectos', 'tic/proyectos/nuevo', 'tic/conocimiento/nuevo',
                'infraestructura/equipos', 'mantenimiento/equipos?grupo=EQUIPOS+DE+COMPUTO', 'gestion-humana/solicitudes-ti?bandeja=ti'],
            ['plataforma-ti' => 'ti-panel', 'conocimiento' => 'gestion-ti']);
        // Gestión Humana › «Solicitudes a TI»: el permiso gh-solicitudes-ti-atender desaparece (Tic 2026_12_06_b00001); TI ve esas solicitudes como casos.
        $this->canSolicitudesGh(['gh-solicitudes-ti-crear']);
    }

    public function down(): void
    {
        $this->aplicar($this->antes(), self::DESCRIPCION_ANTES,
            ['tic/pti/casos/nuevo', 'tic/pti/recurrentes', 'tic/pti/tareas', 'tic/pti/requerimientos/cargar', 'tecnologia/inventario/mantenimientos'],
            ['ti-panel' => 'plataforma-ti', 'gestion-ti' => 'conocimiento', 'ti-administracion' => 'plataforma-ti']);
        $this->canSolicitudesGh(['gh-solicitudes-ti-crear', 'gh-solicitudes-ti-atender']);
    }

    /** Permisos («can») de la opción gestion-humana/solicitudes-ti del área de Gestión Humana. */
    private function canSolicitudesGh(array $can): void
    {
        if (! Schema::hasTable('NAVEGACION')) {
            return;
        }
        DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', 'gestion-humana/solicitudes-ti')
            ->update(['NAVE_DATOS' => json_encode(['extra' => true, 'can' => $can], JSON_UNESCAPED_SLASHES), 'NAVE_MODIFICADOPOR' => 'SYSTEM', 'NAVE_FECHAMODIFICADO' => now()]);
        MenuNavegacionServicio::limpiarCache();
    }

    /**
     * Deja el proceso con la estructura dada: crea o actualiza cada área (en orden) y mueve a ella sus opciones (por URL,
     * dentro del proceso); borra las opciones de $quitar y las áreas de $reemplazar, cuyas opciones restantes pasan al
     * área que las reemplaza.
     */
    private function aplicar(array $estructura, string $descripcion, array $quitar, array $reemplazar): void
    {
        if (! Schema::hasTable('NAVEGACION')) {
            return;
        }
        $proceso = DB::table('NAVEGACION')->where('NAVE_TIPO', 'proceso')->where('NAVE_CLAVE', self::PROCESO)->first();
        if (! $proceso) {
            return;
        }
        $ahora = now();
        $cambio = ['NAVE_MODIFICADOPOR' => 'SYSTEM', 'NAVE_FECHAMODIFICADO' => $ahora];
        $alta = fn (array $v) => $v + ['NAVE_ACTIVO' => true, 'NAVE_CREADOPOR' => 'SYSTEM', 'NAVE_FECHACREADO' => $ahora];
        DB::table('NAVEGACION')->where('NAVE_ID', $proceso->NAVE_ID)->update(['NAVE_DESCRIPCION' => $descripcion] + $cambio);
        $areasDelProceso = fn () => DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_PADRE', $proceso->NAVE_ID)->pluck('NAVE_ID')->all();

        DB::transaction(function () use ($estructura, $quitar, $reemplazar, $proceso, $cambio, $alta, $areasDelProceso) {
            $ids = [];
            $orden = 0;
            foreach ($estructura as $clave => [$nombre, $icono, $color, $desc, $datos, $opciones]) {
                $valores = ['NAVE_PADRE' => $proceso->NAVE_ID, 'NAVE_ORDEN' => $orden++, 'NAVE_NOMBRE' => $nombre, 'NAVE_ICONO' => $icono, 'NAVE_COLOR' => $color,
                    'NAVE_DESCRIPCION' => $desc, 'NAVE_DATOS' => json_encode($datos, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'NAVE_ACTIVO' => true];
                $area = DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', $clave)->first();
                if ($area) {
                    DB::table('NAVEGACION')->where('NAVE_ID', $area->NAVE_ID)->update($valores + $cambio);
                    $ids[$clave] = (int) $area->NAVE_ID;
                } else {
                    $ids[$clave] = (int) DB::table('NAVEGACION')->insertGetId($alta($valores + ['NAVE_TIPO' => 'area', 'NAVE_CLAVE' => $clave]), 'NAVE_ID');
                }
            }
            foreach ($estructura as $clave => [, , , , , $opciones]) {
                foreach ($opciones as $i => [$url, $nombre, $icono, $seccion, $desc, $can, $primaria]) {
                    $datos = ['extra' => true, 'can' => $can] + ($primaria ? ['primary' => true] : []);
                    $valores = ['NAVE_PADRE' => $ids[$clave], 'NAVE_URL' => $url, 'NAVE_NOMBRE' => $nombre, 'NAVE_ICONO' => $icono, 'NAVE_SECCION' => $seccion,
                        'NAVE_DESCRIPCION' => $desc, 'NAVE_ORDEN' => $i, 'NAVE_ACTIVO' => true, 'PERM_ID' => null, 'NAVE_DATOS' => json_encode($datos, JSON_UNESCAPED_SLASHES)];
                    $filas = DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->where('NAVE_URL', $url)->whereIn('NAVE_PADRE', $areasDelProceso())
                        ->orderByRaw('"NAVE_PADRE" = ? desc', [$ids[$clave]])->orderBy('NAVE_ID')->pluck('NAVE_ID');
                    if ($filas->isEmpty()) {
                        DB::table('NAVEGACION')->insert($alta($valores + ['NAVE_TIPO' => 'opcion']));

                        continue;
                    }
                    DB::table('NAVEGACION')->where('NAVE_ID', $filas->first())->update($valores + $cambio);
                    DB::table('NAVEGACION')->whereIn('NAVE_ID', $filas->slice(1)->all())->delete(); // la misma pantalla repetida en otra área
                }
            }
            $enProceso = $areasDelProceso();
            DB::table('NAVEGACION')->where('NAVE_TIPO', 'opcion')->whereIn('NAVE_PADRE', $enProceso)
                ->where(fn ($q) => $q->whereIn('NAVE_URL', $quitar)->orWhere('NAVE_URL', 'like', 'tecnologia/plataforma-ti%'))->delete();
            foreach ($reemplazar as $vieja => $nueva) {
                $area = DB::table('NAVEGACION')->where('NAVE_TIPO', 'area')->where('NAVE_CLAVE', $vieja)->whereIn('NAVE_ID', $enProceso)->first();
                if (! $area || ! isset($ids[$nueva])) {
                    continue;
                }
                DB::table('NAVEGACION')->where('NAVE_PADRE', $area->NAVE_ID)->update(['NAVE_PADRE' => $ids[$nueva]] + $cambio); // lo agregado a mano
                DB::table('NAVEGACION')->where('NAVE_ID', $area->NAVE_ID)->delete();
            }
        });
        MenuNavegacionServicio::limpiarCache();
    }
};

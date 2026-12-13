<?php

/**
 * Genera los .xlsx de prueba de la Plataforma TI con la estructura exacta del Sheet (SCHEMA de codigo.gs) y las
 * hojas sueltas (presupuesto por compañía + FACTURAS, FOR-TI-004, CORREOS CORPORATIVOS), con datos inventados,
 * y una carpeta «descargada de Drive» para tic:importar-archivos.
 *
 *   php app/Modulos/Tic/Pruebas/fixtures/generar-ejemplo.php
 *
 * Personas y correos son ficticios (@ejemplo.test).
 */

use App\Modulos\Tic\Backend\Catalogos\PlataformaTiCatalogo as C;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Shared\Date as FechaExcel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

require __DIR__.'/../../../../../vendor/autoload.php';
date_default_timezone_set('America/Bogota');

$dir = __DIR__;

/** Fecha y hora como celda de fecha de Excel (como sale de Google Sheets). */
function f(string $s): DateTime
{
    return new DateTime($s);
}

function hoja(Spreadsheet $libro, string $nombre, array $filas, bool $primera = false): void
{
    $h = $primera ? $libro->getActiveSheet() : $libro->createSheet();
    $h->setTitle($nombre);
    foreach ($filas as $r => $fila) {
        foreach (array_values($fila) as $c => $v) {
            $celda = $h->getCell([$c + 1, $r + 1]);
            if ($v instanceof DateTime) {
                $celda->setValue(FechaExcel::PHPToExcel($v));
                $h->getStyle($celda->getCoordinate())->getNumberFormat()->setFormatCode($v->format('H:i:s') === '00:00:00' ? 'yyyy-mm-dd' : 'yyyy-mm-dd hh:mm:ss');
            } else {
                $celda->setValueExplicit($v, is_int($v) || is_float($v) ? DataType::TYPE_NUMERIC : DataType::TYPE_STRING);
            }
        }
    }
}

/** Filas a partir de arreglos campo => valor, en el orden de SCHEMA. */
function tabla(string $nombre, array $filas): array
{
    $cols = C::SCHEMA[$nombre];
    $out = [$cols];
    foreach ($filas as $r) {
        $out[] = array_map(fn ($c) => $r[$c] ?? '', $cols);
    }

    return $out;
}

$ana = 'ana.rojas@ejemplo.test';
$luis = 'luis.mora@ejemplo.test';
$carla = 'carla.diaz@ejemplo.test';
$ger = 'martha.gerente@ejemplo.test';

/* ------------------------------------------------------------- libro principal */
$L = new Spreadsheet;
hoja($L, 'Casos', tabla('Casos', [
    ['ID' => 'C-0001', 'Creado' => f('2026-10-05 08:10'), 'Origen' => 'Formulario', 'Empresa' => 'Proservis Temporales', 'Linea' => 'Soporte a usuario final e infraestructura', 'Solicitante' => 'Jorge Pérez', 'EmailSolicitante' => 'jorge.perez@cliente.test',
        'Asunto' => 'El portátil no enciende', 'Descripcion' => 'Desde esta mañana el equipo no prende.', 'Prioridad' => 'Alta', 'Estado' => 'Cerrado', 'Responsable' => $ana, 'Asignado' => f('2026-10-05 08:30'),
        'PrimeraRespuesta' => f('2026-10-05 08:30'), 'Resuelto' => f('2026-10-05 11:10'), 'Reincidente' => 'No', 'LimiteRespuesta' => f('2026-10-05 10:10'), 'LimiteResolucion' => f('2026-10-05 10:10'),
        'Actualizado' => f('2026-10-07 09:00'), 'Cliente' => 'Proservis', 'Negocio' => 'Payroll', 'Tipo' => 'Soporte', 'Inicio' => f('2026-10-05 08:30'), 'Horas' => 2.67, 'CostoHora' => 45000, 'Costo' => 120150,
        'Cerrado' => f('2026-10-07 09:00'), 'Adjuntos' => "pantallazo.png|https://drive.google.com/file/d/1AdjPantallazoXYZ123/view?usp=drivesdk\nlog.txt|https://drive.google.com/file/d/1AdjLogABCdef456/view", 'Calificacion' => 5, 'Reaperturas' => 0, 'EquipoID' => 'EQ-0001'],
    ['ID' => 'C-0002', 'Creado' => '2026-10-20T14:00:00', 'Origen' => 'Manual', 'Empresa' => 'Siamo Servicios', 'Linea' => 'Soporte aplicativo OpForce', 'Solicitante' => 'Luisa Gómez', 'EmailSolicitante' => 'luisa.gomez@ejemplo.test',
        'Asunto' => 'No carga el reporte de nómina', 'Descripcion' => 'Error 500 al generar el reporte.', 'Prioridad' => 'Media', 'Estado' => 'Resuelto', 'Responsable' => $luis, 'Asignado' => '2026-10-20T14:05:00',
        'PrimeraRespuesta' => '2026-10-20T14:05:00', 'Resuelto' => '2026-10-21T09:00:00', 'Reincidente' => 'No', 'LimiteRespuesta' => '2026-10-20T16:00:00', 'LimiteResolucion' => '2026-10-20T16:00:00',
        'Actualizado' => '2026-10-21T09:00:00', 'Tipo' => 'Soporte', 'Inicio' => '2026-10-20T14:05:00', 'Horas' => 4.92, 'CostoHora' => 30000, 'Costo' => 147600, 'Reaperturas' => 1],
    ['ID' => 'C-0003', 'Creado' => '28/10/2026 09:15', 'Origen' => 'Formulario', 'Empresa' => 'Siamo Servicios', 'Linea' => 'Soporte aplicativo OpForce', 'Solicitante' => 'Luisa Gómez', 'EmailSolicitante' => 'luisa.gomez@ejemplo.test',
        'Asunto' => 'Otra vez no carga el reporte de nómina', 'Prioridad' => 'Media', 'Estado' => 'Cerrado', 'Responsable' => $luis, 'Asignado' => f('2026-10-28 09:20'), 'PrimeraRespuesta' => f('2026-10-28 09:20'),
        'Resuelto' => f('2026-10-28 10:00'), 'Reincidente' => 'Sí', 'CasoRelacionado' => 'C-0002', 'LimiteRespuesta' => f('2026-10-28 11:15'), 'LimiteResolucion' => f('2026-10-28 11:15'),
        'Tipo' => 'Soporte', 'Inicio' => f('2026-10-28 09:20'), 'Horas' => 0.67, 'CostoHora' => 30000, 'Costo' => 20100, 'Cerrado' => f('2026-10-30 08:00'), 'Calificacion' => 3],
    ['ID' => 'C-0004', 'Creado' => f('2026-11-03 10:00'), 'Origen' => 'Manual', 'Empresa' => 'Affine', 'Linea' => 'Soporte aplicativo FFINE', 'Solicitante' => 'Camilo Ruiz', 'EmailSolicitante' => 'camilo.ruiz@ejemplo.test',
        'Asunto' => 'Caída de FFINE', 'Prioridad' => 'Crítica', 'Estado' => 'Resuelto', 'Responsable' => $luis, 'Asignado' => f('2026-11-03 10:02'), 'PrimeraRespuesta' => f('2026-11-03 10:02'),
        'Resuelto' => f('2026-11-03 10:40'), 'LimiteRespuesta' => f('2026-11-03 12:00'), 'LimiteResolucion' => f('2026-11-03 12:00'), 'Tipo' => 'Caída de servicio', 'Inicio' => f('2026-11-03 10:02'),
        'Horas' => 0.63, 'CostoHora' => 30000, 'Costo' => 18900, 'CaidaDesde' => f('2026-11-03 09:50'), 'CaidaHasta' => f('2026-11-03 10:40')],
    ['ID' => 'C-0005', 'Creado' => f('2026-11-20 15:00'), 'Origen' => 'Formulario', 'Empresa' => 'Proservis Temporales', 'Linea' => 'Soporte a usuario final e infraestructura', 'Solicitante' => 'Jorge Pérez', 'EmailSolicitante' => 'jorge.perez@cliente.test',
        'Asunto' => 'Impresora de bodega atascada', 'Prioridad' => 'Baja', 'Estado' => 'Nuevo', 'LimiteRespuesta' => f('2026-11-21 08:30'), 'LimiteResolucion' => f('2026-11-21 08:30'), 'AlertaResp' => f('2026-11-21 09:00')],
    ['ID' => 'C-0006', 'Creado' => f('2026-11-24 08:00'), 'Origen' => 'Manual', 'Empresa' => 'Affine', 'Linea' => 'Soporte a usuario final e infraestructura', 'Solicitante' => 'Sara León', 'EmailSolicitante' => 'sara.leon@ejemplo.test',
        'Asunto' => 'Cambio de clave de correo', 'Prioridad' => 'Media', 'Estado' => 'En proceso', 'Responsable' => $ana, 'Asignado' => f('2026-11-24 08:10'), 'PrimeraRespuesta' => f('2026-11-24 11:00'),
        'LimiteRespuesta' => f('2026-11-24 10:00'), 'LimiteResolucion' => f('2026-11-24 10:00'), 'Inicio' => f('2026-11-24 08:10'), 'EquipoID' => 'EQ-0005'],
    ['ID' => 'C-0007', 'Creado' => f('2026-09-15 13:40'), 'Origen' => 'Formulario', 'Empresa' => 'Proservis Temporales', 'Linea' => 'Soporte aplicativo FFINE', 'Solicitante' => 'Ex empleado', 'EmailSolicitante' => 'ex.empleado@ejemplo.test',
        'Asunto' => 'Acceso a FFINE', 'Prioridad' => 'Alta', 'Estado' => 'Cerrado', 'Responsable' => 'pedro.antiguo@ejemplo.test', 'Asignado' => f('2026-09-15 13:45'), 'PrimeraRespuesta' => f('2026-09-15 13:45'),
        'Resuelto' => f('2026-09-16 08:00'), 'LimiteRespuesta' => f('2026-09-15 15:40'), 'LimiteResolucion' => f('2026-09-15 15:40'), 'Inicio' => f('2026-09-15 13:45'), 'Horas' => 4.25, 'CostoHora' => 28000, 'Costo' => 119000,
        'Cerrado' => f('2026-09-26 08:00'), 'Calificacion' => 4],
]), true);
hoja($L, 'Proyectos', tabla('Proyectos', [
    ['ID' => 'P-0001', 'Nombre' => 'Portal de vacaciones', 'Empresa' => 'Proservis Temporales', 'Linea' => 'Desarrollo', 'Responsable' => $carla, 'Estado' => 'Completado', 'Prioridad' => 'Alta', 'Inicio' => f('2026-08-01'),
        'Compromiso' => f('2026-10-25'), 'Cierre' => f('2026-10-20'), 'AvanceManual' => 0, 'Descripcion' => 'Solicitud de vacaciones en línea.', 'Creado' => f('2026-07-25 10:00'), 'CompromisoOrig' => f('2026-10-15'),
        'Reprogramaciones' => 1, 'BeneficioMensual' => 1500000, 'MinutosTarea' => 30, 'VecesMes' => 120, 'Obligatorio' => 'No', 'CostoDirecto' => 2000000, 'CostoMensual' => 100000, 'HorizonteMeses' => 24],
    ['ID' => 'P-0002', 'Nombre' => 'Automatizar conciliación bancaria', 'Empresa' => 'Siamo Servicios', 'Linea' => 'Automatización', 'Responsable' => $carla, 'Estado' => 'En curso', 'Prioridad' => 'Media', 'Inicio' => f('2026-10-01'),
        'Compromiso' => f('2026-12-15'), 'Creado' => f('2026-09-20 09:00'), 'CompromisoOrig' => f('2026-12-15'), 'MinutosTarea' => 240, 'VecesMes' => 4, 'Obligatorio' => 'No', 'HorizonteMeses' => 12],
    ['ID' => 'P-0003', 'Nombre' => 'Reporte normativo UGPP', 'Empresa' => 'Affine', 'Linea' => 'Desarrollo', 'Responsable' => $ana, 'Estado' => 'Cancelado', 'Prioridad' => 'Baja', 'Creado' => f('2026-06-01 09:00'), 'Obligatorio' => 'Sí', 'HorizonteMeses' => 36],
]));
hoja($L, 'Tareas', tabla('Tareas', [
    ['ID' => 'T-0001', 'ProyectoID' => 'P-0001', 'Empresa' => 'Proservis Temporales', 'Linea' => 'Desarrollo', 'Titulo' => 'Diseño de pantallas', 'Responsable' => $carla, 'Estado' => 'Hecha', 'Prioridad' => 'Alta',
        'Compromiso' => f('2026-09-01'), 'Cierre' => f('2026-08-28'), 'Creada' => f('2026-07-26 08:00'), 'HorasEst' => 16, 'Fase' => 'Diseño', 'Inicio' => f('2026-08-03')],
    ['ID' => 'T-0002', 'ProyectoID' => 'P-0001', 'Empresa' => 'Proservis Temporales', 'Linea' => 'Desarrollo', 'Titulo' => 'Desarrollo del flujo de aprobación', 'Responsable' => $carla, 'Estado' => 'Hecha', 'Prioridad' => 'Alta',
        'Compromiso' => f('2026-10-10'), 'Cierre' => f('2026-10-15'), 'Creada' => f('2026-07-26 08:05'), 'HorasEst' => 60, 'Fase' => 'Desarrollo', 'Inicio' => f('2026-09-01')],
    ['ID' => 'T-0003', 'ProyectoID' => 'P-0002', 'Empresa' => 'Siamo Servicios', 'Linea' => 'Automatización', 'Titulo' => 'Leer extractos del banco', 'Responsable' => $carla, 'Estado' => 'En curso', 'Prioridad' => 'Media',
        'Compromiso' => f('2026-11-20'), 'Creada' => f('2026-09-20 09:30'), 'HorasEst' => 40, 'Fase' => 'Desarrollo', 'Inicio' => f('2026-10-01')],
    ['ID' => 'T-0004', 'ProyectoID' => 'P-0002', 'Empresa' => 'Siamo Servicios', 'Linea' => 'Automatización', 'Titulo' => '[RF-01] Cruzar movimientos con la contabilidad', 'Responsable' => $carla, 'Estado' => 'Por hacer', 'Prioridad' => 'Media',
        'Compromiso' => f('2026-12-10'), 'Creada' => f('2026-09-20 09:31'), 'HorasEst' => 24, 'Fase' => 'Desarrollo'],
    ['ID' => 'T-0005', 'ProyectoID' => '', 'Empresa' => 'Affine', 'Linea' => 'Desarrollo', 'Titulo' => 'Ajuste de plantilla de correo', 'Responsable' => $ana, 'Estado' => 'Hecha', 'Prioridad' => 'Baja', 'Sprint' => 'S-44',
        'Compromiso' => f('2026-11-05'), 'Cierre' => f('2026-11-04'), 'Creada' => f('2026-11-02 10:00'), 'HorasEst' => 3, 'Inicio' => f('2026-11-03')],
]));
hoja($L, 'Comentarios', tabla('Comentarios', [
    ['ID' => 'M-0001', 'Tipo' => 'Caso', 'Ref' => 'C-0001', 'Fecha' => f('2026-10-05 08:30'), 'Autor' => 'Ana Rojas', 'Texto' => 'Voy en camino a revisar el equipo.', 'Publico' => 'Sí'],
    ['ID' => 'M-0002', 'Tipo' => 'Caso', 'Ref' => 'C-0002', 'Fecha' => f('2026-10-20 16:00'), 'Autor' => 'Luisa Gómez', 'Texto' => 'Reabierto: el reporte sigue saliendo vacío.', 'Publico' => 'Sí'],
    ['ID' => 'M-0003', 'Tipo' => 'Caso', 'Ref' => 'C-0002', 'Fecha' => f('2026-10-21 09:00'), 'Autor' => 'Luis Mora', 'Texto' => 'Solución: se reconstruyó el índice de la tabla de nómina.', 'Publico' => 'Sí'],
    ['ID' => 'M-0004', 'Tipo' => 'Caso', 'Ref' => 'C-0006', 'Fecha' => f('2026-11-24 08:10'), 'Autor' => 'Sistema', 'Texto' => 'Asignación automática a Ana Rojas (menor carga).', 'Publico' => 'No'],
    ['ID' => 'M-0005', 'Tipo' => 'Proyecto', 'Ref' => 'P-0001', 'Fecha' => f('2026-10-01 10:00'), 'Autor' => 'Carla Díaz', 'Texto' => 'Reprogramado: 2026-10-15 → 2026-10-25. Motivo: cambio de alcance.', 'Publico' => 'Sí'],
    ['ID' => 'M-0006', 'Tipo' => 'Tarea', 'Ref' => 'T-0003', 'Fecha' => f('2026-11-10 15:00'), 'Autor' => 'Carla Díaz', 'Texto' => 'El banco cambió el formato del extracto.', 'Publico' => 'No'],
    ['ID' => 'M-0007', 'Tipo' => 'Indicador', 'Ref' => 'respuesta|2026-10|Proservis Temporales', 'Fecha' => f('2026-11-02 08:00'), 'Autor' => 'Ana Rojas', 'Texto' => 'Plan de acción: revisar la cola cada hora. Responsable: Ana · Fecha: 15/11', 'Publico' => 'Sí'],
]));
hoja($L, 'Usuarios', tabla('Usuarios', [
    ['Email' => $ana, 'Nombre' => 'Ana Rojas', 'Rol' => 'Admin', 'Linea' => 'Soporte a usuario final e infraestructura', 'Activo' => 'Sí', 'CostoHora' => 45000],
    ['Email' => $luis, 'Nombre' => 'Luis Mora', 'Rol' => 'Equipo', 'Linea' => 'Soporte aplicativo FFINE; OpForce', 'Activo' => 'Sí', 'CostoHora' => 30000],
    ['Email' => $carla, 'Nombre' => 'Carla Díaz', 'Rol' => 'Equipo', 'Linea' => 'Desarrollo / Automatización', 'Activo' => 'Sí', 'CostoHora' => '35.000'],
    ['Email' => $ger, 'Nombre' => 'Martha Gerente', 'Rol' => 'Gerencia', 'Linea' => '', 'Activo' => 'Sí', 'CostoHora' => 0],
    ['Email' => 'pedro.antiguo@ejemplo.test', 'Nombre' => 'Pedro Antiguo', 'Rol' => 'Equipo', 'Linea' => '', 'Activo' => 'No', 'CostoHora' => 28000],
]));
hoja($L, 'Catalogos', tabla('Catalogos', [['Lista' => 'Cliente', 'Valor' => 'Fareva'], ['Lista' => 'Cliente', 'Valor' => 'Cliente Nuevo S.A.S.'], ['Lista' => 'Tipo', 'Valor' => 'Soporte'], ['Lista' => 'Tipo', 'Valor' => 'Caída de servicio']]));
hoja($L, 'Config', tabla('Config', [
    ['Clave' => 'notificaciones', 'Valor' => 'NO'], ['Clave' => 'anio_presupuesto', 'Valor' => 2026], ['Clave' => 'horas_mes', 'Valor' => 182], ['Clave' => 'pct_actividades', 'Valor' => '10'],
    ['Clave' => 'acceso_clave', 'Valor' => 'SI'], ['Clave' => 'presupuesto_sheet_id', 'Valor' => '1PresupuestoSheetId'], ['Clave' => 'kpi_meta_1', 'Valor' => 90], ['Clave' => 'kpi_noaplica', 'Valor' => 'sistemas:Affine'],
]));
hoja($L, 'Notificaciones', tabla('Notificaciones', [
    ['Fecha' => f('2026-11-21 09:00'), 'Tipo' => 'Alerta SLA', 'Para' => $ana, 'Asunto' => 'VENCIDO el tiempo de respuesta · C-0005', 'Resultado' => 'Enviado'],
    ['Fecha' => f('2026-11-24 08:10'), 'Tipo' => 'Asignación automática', 'Para' => $ana, 'Asunto' => 'Caso C-0006 asignado', 'Resultado' => 'Asignado: menor carga'],
]));
$inv = [
    ['ID' => 'EQ-0001', 'Empresa' => 'Proservis Temporales', 'Ciudad' => 'Bogotá', 'Proceso' => 'Nómina', 'Cargo' => 'Analista', 'Usuario' => 'Jorge Pérez', 'Tipo' => 'Portátil', 'Etiqueta' => 'PT-001', 'Estado' => 'Activo',
        'SO' => 'Windows 10 Pro', 'Marca' => 'HP', 'Serial' => '5cg123 abc', 'Modelo' => 'ProBook 440 G5', 'NombreEquipo' => 'PT-NOM-01', 'Procesador' => 'Intel Core i5-8250U', 'RamGB' => 4, 'DiscoGB' => 256, 'TipoDisco' => 'Sólido',
        'Antivirus' => 'Sí', 'Office' => 'Office 2019', 'Cuenta' => 'licencias@ejemplo.test', 'AnyDesk' => '123 456 789', 'CargadorModelo' => 'HP 65W', 'Celular' => '3001234567', 'FormaCompra' => 'De contado',
        'ValorCompra' => 2800000, 'Proveedor' => 'Tecno SAS', 'Factura' => 'FV-1020', 'FechaFactura' => f('2019-03-10'), 'IngresoPor' => 'Ana Rojas', 'FechaIngreso' => f('2019-03-15'), 'UltMantenimiento' => f('2026-11-10'),
        'Actualizado' => f('2026-11-10 16:00'), 'Correo' => 'jorge.perez@cliente.test'],
    ['ID' => 'EQ-0002', 'Empresa' => 'Siamo Servicios', 'Ciudad' => 'Medellín', 'Usuario' => 'Luisa Gómez', 'Tipo' => 'Equipo de mesa', 'Etiqueta' => 'EM-014', 'Estado' => 'Activo', 'SO' => 'Windows 11 Pro', 'Marca' => 'Lenovo',
        'Serial' => 'MJ0ABC12', 'Modelo' => 'ThinkCentre M70q', 'RamGB' => 16, 'DiscoGB' => 512, 'TipoDisco' => 'Sólido', 'Antivirus' => 'Sí', 'FechaFactura' => f('2023-05-02'), 'FechaIngreso' => f('2023-05-10'), 'UltMantenimiento' => f('2025-11-18')],
    ['ID' => 'EQ-0003', 'Empresa' => 'Affine', 'Ciudad' => 'Bogotá', 'Tipo' => 'Servidor', 'Etiqueta' => 'SRV-01', 'Estado' => 'Activo', 'SO' => 'Windows Server 2019', 'Marca' => 'Dell', 'Serial' => 'SRV9988', 'Modelo' => 'PowerEdge T40',
        'NombreEquipo' => 'AFF-SRV01', 'RamGB' => 32, 'DiscoGB' => 2000, 'Observaciones' => 'Licencia por confirmar', 'FechaIngreso' => f('2022-01-20')],
    ['ID' => 'EQ-0004', 'Empresa' => 'Misuper', 'Ciudad' => 'Cali', 'Usuario' => 'Sin usuario', 'Tipo' => 'Portátil', 'Etiqueta' => 'PT-090', 'Estado' => 'De baja', 'Marca' => 'Acer', 'Serial' => 'ACR001', 'Modelo' => 'Aspire 5', 'FechaFactura' => f('2016-02-01')],
    ['ID' => 'EQ-0005', 'Empresa' => 'Affine', 'Ciudad' => 'Bogotá', 'Usuario' => 'Sara León', 'Tipo' => 'Portátil', 'Etiqueta' => 'PT-045', 'Estado' => 'Activo', 'SO' => 'Windows 10 Pro', 'Marca' => 'Dell', 'Serial' => 'DL4455',
        'Modelo' => 'Latitude 5490', 'RamGB' => 8, 'DiscoGB' => 1000, 'TipoDisco' => 'Mecánico', 'Antivirus' => 'No', 'FechaFactura' => f('2021-06-01'), 'Correo' => 'sara.leon@ejemplo.test'],
];
hoja($L, 'Inventario', tabla('Inventario', $inv));
hoja($L, 'InvHistorial', tabla('InvHistorial', [
    ['ID' => 'HI-0001', 'Equipo' => 'EQ-0001', 'Fecha' => f('2019-03-15 09:00'), 'Autor' => 'Ana Rojas', 'Tipo' => 'Alta', 'Detalle' => 'Equipo registrado a nombre de Jorge Pérez'],
    ['ID' => 'HI-0002', 'Equipo' => 'EQ-0001', 'Fecha' => f('2026-11-10 16:00'), 'Autor' => 'Ana Rojas', 'Tipo' => 'Mantenimiento', 'Detalle' => 'Mantenimiento registrado el 10/11/2026'],
    ['ID' => 'HI-0003', 'Equipo' => 'EQ-0004', 'Fecha' => f('2025-12-01 10:00'), 'Autor' => 'Luis Mora', 'Tipo' => 'Estado', 'Detalle' => 'Activo → De baja · pantalla rota'],
]));
hoja($L, 'Mantenimientos', tabla('Mantenimientos', [
    ['ID' => 'MT-0001', 'EquipoID' => 'EQ-0001', 'Empresa' => 'Proservis Temporales', 'Programada' => f('2026-11-10'), 'Hecha' => f('2026-11-10'), 'Responsable' => $ana, 'Notas' => ' | Hecho 2026-11-10: limpieza y revisión',
        'Creado' => f('2025-11-12 09:00'), 'Acta' => 'https://drive.google.com/file/d/1ActaMT0001pdfQRS/view', 'Hora' => 480, 'ActaEstado' => 'Firmada', 'ActaEnviada' => f('2026-11-10 17:00'),
        'ActaFirmada' => 'https://drive.google.com/file/d/1FirmadaMT0001TUV/view', 'ActaDatos' => '{"chk":{"serial":true,"historial":true,"bateria":true},"obs":"Sin novedad","cg":true,"datos":{"Correo":"jorge.perez@cliente.test"}}',
        'Minutos' => 45, 'CostoHora' => 45000, 'Costo' => 33750, 'Fotos' => '[{"n":"FOTOS PT-001 2026-11-10 Jorge Pérez.pdf","u":"https://drive.google.com/file/d/1FotosMT0001WXY/view"}]'],
    ['ID' => 'MT-0002', 'EquipoID' => 'EQ-0002', 'Empresa' => 'Siamo Servicios', 'Programada' => f('2026-11-18'), 'Responsable' => $luis, 'Creado' => f('2025-11-18 09:00'), 'Hora' => 540],
    ['ID' => 'MT-0003', 'EquipoID' => 'EQ-0005', 'Empresa' => 'Affine', 'Programada' => f('2026-12-07'), 'Responsable' => $ana, 'Creado' => f('2026-11-01 09:00')],
]));
hoja($L, 'Cobertura', tabla('Cobertura', [['ID' => 'CB-0001', 'Sistema' => 'Soporte aplicativo FFINE', 'Email' => $luis], ['ID' => 'CB-0002', 'Sistema' => 'Desarrollo', 'Email' => $carla]]));
hoja($L, 'IndHistorial', tabla('IndHistorial', [
    ['ID' => 'IH-0001', 'Indicador' => 'vida_util', 'Empresa' => 'consolidado', 'Periodo' => '2026-06', 'Resultado' => 25, 'Numerador' => 1, 'Denominador' => 4],
    ['ID' => 'IH-0002', 'Indicador' => 'vida_util', 'Empresa' => 'Proservis Temporales', 'Periodo' => '2026-06', 'Resultado' => 100, 'Numerador' => 1, 'Denominador' => 1],
]));
hoja($L, 'Proveedores', tabla('Proveedores', [['NIT' => '900123456-7', 'Nombre' => 'Nube y Licencias SAS', 'Categoria' => 'Licencias', 'Actualizado' => f('2026-10-01 08:00')], ['NIT' => '800555111', 'Nombre' => 'Papelería Central', 'Categoria' => 'No es de TI']]));
hoja($L, 'EncRondas', tabla('EncRondas', [
    ['ID' => 'ER-0001', 'Periodo' => 'T4 2026', 'Ym' => '2026-10', 'Nombre' => 'Encuesta de sistemas T4 2026', 'Tipo' => 'Normal', 'Estado' => 'Abierta', 'Creada' => f('2026-11-03 08:00'), 'Cierra' => f('2026-11-24'),
        'Sistemas' => 'Sorttime;Tri;SAP;FFINE;OpForce', 'Creador' => 'Automático', 'Auto' => 'Sí', 'Envio' => f('2026-11-03'), 'Repetir' => 'Sí'],
    ['ID' => 'ER-0002', 'Periodo' => 'T4 2026', 'Ym' => '2026-10', 'Nombre' => 'Encuesta de sistemas T4 2026 (prueba)', 'Tipo' => 'Prueba', 'Estado' => 'Cerrada', 'Creada' => f('2026-11-01 08:00'), 'Sistemas' => 'SAP'],
]));
hoja($L, 'EncRespuestas', tabla('EncRespuestas', [
    ['ID' => 'ES-0001', 'Ronda' => 'ER-0001', 'Correo' => 'jorge.perez@cliente.test', 'Nombre' => 'Jorge Pérez', 'Empresa' => 'Proservis Temporales', 'Enviada' => f('2026-11-03 08:00'), 'Respondio' => f('2026-11-04 10:00'),
        'Calificaciones' => '{"Sorttime":5,"Tri":4,"SAP":"NA","FFINE":4,"OpForce":5}', 'Comentarios' => '{"Tri":"A veces lento"}'],
    ['ID' => 'ES-0002', 'Ronda' => 'ER-0001', 'Correo' => 'luisa.gomez@ejemplo.test', 'Nombre' => 'Luisa Gómez', 'Empresa' => 'Siamo Servicios', 'Enviada' => f('2026-11-03 08:00'), 'Respondio' => f('2026-11-05 15:00'),
        'Calificaciones' => '{"Sorttime":3,"Tri":"NA","SAP":4,"FFINE":"NA","OpForce":2}', 'Comentarios' => '{"OpForce":"El reporte de nómina falla"}'],
    ['ID' => 'ES-0003', 'Ronda' => 'ER-0001', 'Correo' => 'camilo.ruiz@ejemplo.test', 'Nombre' => 'Camilo Ruiz', 'Empresa' => 'Affine', 'Enviada' => f('2026-11-03 08:00')],
]));
hoja($L, 'Requerimientos', tabla('Requerimientos', [
    ['ID' => 'RQ-0001', 'ProyectoID' => 'P-0002', 'Codigo' => 'RF-01', 'Tipo' => 'Funcional', 'Titulo' => 'Cruzar movimientos con la contabilidad', 'Descripcion' => 'Cada movimiento del extracto debe quedar conciliado.',
        'Criterio' => '95 % de movimientos conciliados solos', 'Prioridad' => 'Alta', 'Categoria' => '', 'TareaID' => 'T-0004', 'Creado' => f('2026-09-20 09:31')],
]));
hoja($L, 'Documentos', tabla('Documentos', [
    ['ID' => 'DOC-0001', 'Codigo' => 'POL-TI-001', 'Nombre' => 'Política de seguridad de la información', 'Tipo' => 'Política', 'Empresa' => 'Todas', 'Proceso' => 'Gestión TI', 'Version' => '2', 'Estado' => 'Vigente',
        'Responsable' => $ana, 'Fecha' => f('2026-02-01'), 'Revision' => f('2027-02-01'), 'Enlace' => 'https://drive.google.com/file/d/1DocPOLTI001abc/view', 'Creado' => f('2026-02-01 09:00'),
        'DriveID' => '1DocPOLTI001abc', 'Ruta' => 'Gestión TI / Políticas', 'Origen' => 'Drive', 'Modificado' => f('2026-02-01 08:00'), 'Encabezado' => 'SI', 'Leido' => f('2026-02-01 08:00')],
    ['ID' => 'DOC-0002', 'Codigo' => 'FOR-TI-002', 'Nombre' => 'Acta de mantenimiento preventivo', 'Tipo' => 'Formato', 'Empresa' => 'Proservis Temporales', 'Proceso' => 'Gestión TI', 'Version' => '1', 'Estado' => 'Vigente',
        'Responsable' => $luis, 'Fecha' => f('2025-06-01'), 'Revision' => f('2026-06-01'), 'Creado' => f('2025-06-01 09:00')],
]));
(new Xlsx($L))->save("$dir/plataforma-ti-ejemplo.xlsx");

/* ----------------------------------------------------------------- presupuesto */
$P = new Spreadsheet;
$encNom = ['Nombre', 'Cargo', 'Salario básico', 'Aux transporte', 'Otro auxilio', 'Bonif no prestacional', 'Bonif prestacional', 'Salud', 'Pensión', 'ARL', 'Caja comp', 'ICBF', 'SENA',
    'Cesantías', 'Int cesantías', 'Prima', 'Vacaciones', 'Total costo mensual', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic', 'Mes inicio', 'Mes fin'];
$colab = function (string $nombre, string $cargo, float $sal, int $ini = 1, int $fin = 12) {
    $seg = [round($sal * 0.085), round($sal * 0.12), round($sal * 0.00522), round($sal * 0.04), round($sal * 0.03), round($sal * 0.02)];
    $pre = [round($sal * 0.0833), round($sal * 0.01), round($sal * 0.0833), round($sal * 0.0417)];
    $aux = $sal < 2847000 ? 200000 : 0;
    $total = $sal + $aux + array_sum($seg) + array_sum($pre);
    $meses = array_map(fn ($m) => $m >= $ini && $m <= $fin ? $total : 0, range(1, 12));

    return array_merge([$nombre, $cargo, $sal, $aux, 0, 0, 0], $seg, $pre, [$total], $meses, [$ini, $fin]);
};
$gasto = fn (string $cat, string $con, array $meses) => array_merge([$cat, $con], $meses);
$tabs = [
    'Proservis Temporales' => [[$colab('Ana Rojas', 'Líder de TI', 6000000)], [$gasto('Licencias', 'Microsoft 365', array_fill(0, 12, 900000)), $gasto('Equipos', 'Renovación de portátiles', [0, 0, 0, 0, 0, 0, 0, 0, 7000000, 0, 0, 0])]],
    'Siamo Servicios' => [[$colab('Luis Mora', 'Analista de soporte', 3500000), $colab('Carla Díaz', 'Desarrolladora', 4500000, 3, 12)], [$gasto('Nube', 'Servidores', array_fill(0, 12, 1200000))]],
    'Affine' => [[$colab('Practicante', 'Practicante TI', 1300000, 1, 6)], [$gasto('Licencias', 'Antivirus', [2400000, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0]), $gasto('', 'Fila vacía', array_fill(0, 12, 0))]],
];
$primera = true;
foreach ($tabs as $emp => [$nom, $gas]) {
    $filas = [['PRESUPUESTO TI '.mb_strtoupper($emp).' 2026'], [], $encNom];
    foreach ($nom as $r) {
        $filas[] = $r;
    }
    $filas[] = ['TOTAL NÓMINA'];
    $filas[] = [];
    $filas[] = ['Categoría', 'Concepto', 'Ene', 'Feb', 'Mar', 'Abr', 'May', 'Jun', 'Jul', 'Ago', 'Sep', 'Oct', 'Nov', 'Dic'];
    foreach ($gas as $g) {
        $filas[] = $g;
    }
    $filas[] = ['TOTAL GASTOS'];
    hoja($P, $emp, $filas, $primera);
    $primera = false;
}
hoja($P, 'FACTURAS', [
    ['Fecha', 'Mes', 'Compañía', 'Proveedor', 'NIT', 'Factura', 'Categoría', 'Concepto', 'Subtotal', 'IVA', 'Total', 'Estado', 'Origen', 'Mensaje'],
    [f('2026-10-03'), "'2026-10", 'Proservis Temporales', 'Nube y Licencias SAS', '900123456-7', 'FE-1001', 'Licencias', 'Microsoft 365 octubre', 800000, 152000, 952000, 'Procesada', 'https://mail.google.com/mail/u/0/#all/18a1 · XML', '18a1'],
    ['2026-11-04', "'2026-11", 'Siamo Servicios', 'Cloud Co', '901000111', 'CC-77', 'Nube', 'Servidores noviembre', 1000000, 190000, 1190000, '', 'https://mail.google.com/mail/u/0/#all/18b2 · XML', '18b2'],
    ['05/11/2026', "'2026-11", '', 'Proveedor desconocido', '', '', '', '', 0, 0, 350000, 'Por revisar', 'https://mail.google.com/mail/u/0/#all/18c3 · PDF (OCR)', '18c3'],
    [f('2026-11-08'), "'2026-11", 'Affine', 'Nube y Licencias SAS', '900123456-7', 'NC-12', 'Licencias', 'Nota crédito antivirus', -200000, -38000, -238000, 'Procesada', '', '18d4'],
]);
(new Xlsx($P))->save("$dir/presupuesto-ejemplo.xlsx");

/* ------------------------------------------------------ directorio y FOR-TI-004 */
$D = new Spreadsheet;
hoja($D, 'CORREOS CORPORATIVOS', [
    ['NOMBRES', 'CORREO', 'ESTADO', 'EMPRESA'],
    ['Jorge Pérez', 'jorge.perez@cliente.test', 'active', 'PROSERVIS TEMPORALES'],
    ['Luisa Gómez', 'luisa.gomez@ejemplo.test', 'active', 'SIAMO'],
    ['Camilo Ruiz', 'camilo.ruiz@ejemplo.test', 'suspended', 'AFFINE'],
    ['LIBRE', 'libre@ejemplo.test', 'active', 'AFFINE'],
], true);
(new Xlsx($D))->save("$dir/directorio-ejemplo.xlsx");

$I = new Spreadsheet;
hoja($I, 'FOR-TI-004', [
    ['INVENTARIO DE EQUIPOS DE CÓMPUTO', '', '', 'FOR-TI-004 v3'],
    [],
    ['RESPONSABLE DE INGRESO', 'FECHA INGRESO', 'EMPRESA', 'CIUDAD', 'DIMENSION 5 (0PROCESO)', 'CARGO', 'USUARIO ACTUAL', 'USUARIO ANTERIOR', 'TIPO DE EQUIPO', 'ETIQUETA DE EQUIPO', 'ESTADO',
        'SISTEMA OPERATIVO', 'MARCA', 'SERIAL', 'MODELO', 'NOMBRE DEL EQUIPO', 'PROCESADOR', 'RAM', 'DISCO DURO', 'ANTIVIRUS', 'OFFICE', 'CUENTA REGISTRADA', 'ANYDESK', 'OBSERVACIONES',
        'MODELO', 'SERIAL', 'NUMERO', 'FORMA DE COMPRA', 'VALOR COMPRA DE FACTURA', 'PROVEDOR A QUIEN SE COMPRA', 'NUMERO DE FACTURA', 'FECHA DE FACTURA', 'ULTIMO MANTENIMIENTO', 'CORREO DEL USUARIO', 'ID PLATAFORMA'],
    ['ANA ROJAS', '15/03/2019', 'PROSERVIS TEMPORALES', 'BOGOTA', 'NOMINA', 'Analista', 'JORGE PEREZ', 'N/A', 'PORTATIL', 'PT-001', 'ACTIVO', 'MICROSOFT WINDOWS 10 PRO (64 bits)', 'hp', '5CG123ABC', 'ProBook 440 G5',
        'PT-NOM-01', 'Intel Core i5', '4 GB', '256 GB - SOLIDO', 'SI', 'OFFICE HOME 2019', 'licencias@ejemplo.test', '123456789', '', 'HP 65W', 'CH-99', 3001234567, 'DE CONTADO', '$ 2.380.000 + IVA 420.000', 'TECNO SAS', 'FV-1020', 43534, '10/11/2026', 'jorge.perez@cliente.test', 'EQ-0001'],
    ['LUIS MORA', 2022, 'LA CAMELIA', 'CALI', 'BODEGA', 'Auxiliar', 'PEDRO PEREZ', '', 'EQUIPO DE MESA', 'EM-200', 'EN REPARACION', 'WINDOWS 7', 'Compumax', 'CMX-1', 'Torre', 'CAM-01', 'Intel Celeron', '2 GB',
        '500 GB - MECANICO', 'NO', 'SI MILENIO', '', '', 'Fuente dañada', '', '', '', 'CREDITO', '1.100.000', 'COMPUMAX', '', 2015, '', '', ''],
]);
(new Xlsx($I))->save("$dir/inventario-for-ti-004-ejemplo.xlsx");

/* -------------------------------------------------- carpeta «descargada de Drive» */
$base = "$dir/drive-ejemplo";
$pdf = "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj 2 0 obj<</Type/Pages/Kids[3 0 R]/Count 1>>endobj 3 0 obj<</Type/Page/Parent 2 0 R/MediaBox[0 0 200 200]>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
$png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mP8z8BQDwAEhQGAhKmMIQAAAABJRU5ErkJggg==');
$archivos = [
    'Plataforma TI - Adjuntos/C-0001_pantallazo.png' => $png,
    'Plataforma TI - Adjuntos/C-0001_log.txt' => "2026-10-05 08:00 equipo sin energía\n",
    'Plataforma TI - Actas de mantenimiento/FOR-TI-002 PT-001 2026-11-10 Jorge Pérez.pdf' => $pdf,
    'Plataforma TI - Actas de mantenimiento/FOTOS PT-001 2026-11-10 Jorge Pérez.pdf' => $pdf,
    'Plataforma TI - Actas de mantenimiento/Firmadas/FIRMADA FOR-TI-002 PT-001 2026-11-10 Jorge Pérez.pdf' => $pdf,
    'Publicados Proservis/Gestión TI/Políticas/POL-TI-001 Política de seguridad de la información v2.pdf' => $pdf,
    'Publicados Proservis/Gestión TI/Formatos/FOR-TI-002 Acta de mantenimiento preventivo.pdf' => $pdf,
    'Otros/archivo-que-no-es-de-nadie.txt' => "sobrante\n",
];
foreach ($archivos as $ruta => $contenido) {
    @mkdir(dirname("$base/$ruta"), 0777, true);
    file_put_contents("$base/$ruta", $contenido);
}
echo "Listo: plataforma-ti-ejemplo.xlsx, presupuesto-ejemplo.xlsx, directorio-ejemplo.xlsx, inventario-for-ti-004-ejemplo.xlsx y drive-ejemplo/\n";

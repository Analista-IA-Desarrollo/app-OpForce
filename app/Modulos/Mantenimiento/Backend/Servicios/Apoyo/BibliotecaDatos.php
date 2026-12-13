<?php

namespace App\Modulos\Mantenimiento\Backend\Servicios\Apoyo;

/**
 * Biblioteca inicial de tipos de equipo y planes de mantenimiento.
 *
 * Solo maquinaria, flota e instalaciones: los equipos de TI (computadores, portátiles,
 * impresoras, servidores) y su mantenimiento viven en Tecnología › Infraestructura.
 *
 * VALORES TÍPICOS DE FABRICANTE (referencia general de manuales de Yamaha, Mercury,
 * Suzuki, Cummins, Toyota, John Deere, Stihl, Husqvarna, Honda, Carrier…): son un
 * punto de partida razonable; cada empresa los ajusta al manual de su equipo y a su
 * condición de uso (agua dulce con sedimento, polvo, carga). Todo es editable.
 *
 * Cada plan: clave estable (no cambiarla: la siembra la usa para no duplicar ni pisar
 * ediciones), nombre, tipo (PREVENTIVO | INSPECCION | LEGAL), horas | km | dias (lo que
 * ocurra primero), aviso_* (antelación para «Próximo»; si falta se usa ~10 %),
 * prioridad, duracion (h), activo, tareas y repuestos [descripción, cantidad, unidad].
 */
class BibliotecaDatos
{
    public static function campos(string $juego): array
    {
        $comb = ['GASOLINA', 'DIESEL', 'MEZCLA 2T', 'GAS', 'ELECTRICO'];
        $motor = [
            ['clave' => 'motor_marca', 'etiqueta' => 'Marca del motor', 'tipo' => 'texto'],
            ['clave' => 'motor_modelo', 'etiqueta' => 'Modelo del motor', 'tipo' => 'texto'],
            ['clave' => 'motor_serial', 'etiqueta' => 'Serial del motor', 'tipo' => 'texto'],
            ['clave' => 'potencia', 'etiqueta' => 'Potencia', 'tipo' => 'texto', 'unidad' => 'HP'],
            ['clave' => 'combustible', 'etiqueta' => 'Combustible', 'tipo' => 'select', 'opciones' => $comb],
            ['clave' => 'anio', 'etiqueta' => 'Año', 'tipo' => 'numero'],
        ];

        return match ($juego) {
            'motor' => $motor,
            'embarcacion' => [
                ['clave' => 'matricula', 'etiqueta' => 'Matrícula', 'tipo' => 'texto'],
                ['clave' => 'eslora', 'etiqueta' => 'Eslora', 'tipo' => 'numero', 'unidad' => 'm'],
                ['clave' => 'capacidad', 'etiqueta' => 'Capacidad de pasajeros', 'tipo' => 'numero'],
                ['clave' => 'casco', 'etiqueta' => 'Material del casco', 'tipo' => 'select', 'opciones' => ['ALUMINIO', 'FIBRA DE VIDRIO', 'MADERA', 'ACERO']],
                ['clave' => 'anio', 'etiqueta' => 'Año', 'tipo' => 'numero'],
            ],
            'vehiculo' => [
                ['clave' => 'placa', 'etiqueta' => 'Placa', 'tipo' => 'texto'],
                ['clave' => 'chasis', 'etiqueta' => 'Número de chasis (VIN)', 'tipo' => 'texto'],
                ['clave' => 'motor_serial', 'etiqueta' => 'Número de motor', 'tipo' => 'texto'],
                ['clave' => 'combustible', 'etiqueta' => 'Combustible', 'tipo' => 'select', 'opciones' => $comb],
                ['clave' => 'capacidad', 'etiqueta' => 'Capacidad (pasajeros o kg)', 'tipo' => 'numero'],
                ['clave' => 'anio', 'etiqueta' => 'Año (modelo)', 'tipo' => 'numero'],
            ],
            'montacargas' => [
                ['clave' => 'placa', 'etiqueta' => 'Placa o número interno', 'tipo' => 'texto'],
                ['clave' => 'capacidad', 'etiqueta' => 'Capacidad de carga', 'tipo' => 'numero', 'unidad' => 'kg'],
                ['clave' => 'altura', 'etiqueta' => 'Altura del mástil', 'tipo' => 'numero', 'unidad' => 'm'],
                ['clave' => 'combustible', 'etiqueta' => 'Combustible', 'tipo' => 'select', 'opciones' => $comb],
                ['clave' => 'motor_marca', 'etiqueta' => 'Marca del motor', 'tipo' => 'texto'],
                ['clave' => 'anio', 'etiqueta' => 'Año', 'tipo' => 'numero'],
            ],
            'pequeno' => [
                ['clave' => 'motor_marca', 'etiqueta' => 'Marca', 'tipo' => 'texto'],
                ['clave' => 'motor_modelo', 'etiqueta' => 'Modelo', 'tipo' => 'texto'],
                ['clave' => 'cilindrada', 'etiqueta' => 'Cilindrada', 'tipo' => 'numero', 'unidad' => 'cc'],
                ['clave' => 'combustible', 'etiqueta' => 'Combustible', 'tipo' => 'select', 'opciones' => $comb],
            ],
            'planta' => [
                ['clave' => 'potencia', 'etiqueta' => 'Potencia', 'tipo' => 'texto', 'unidad' => 'kVA'],
                ['clave' => 'motor_marca', 'etiqueta' => 'Marca del motor', 'tipo' => 'texto'],
                ['clave' => 'motor_serial', 'etiqueta' => 'Serial del motor', 'tipo' => 'texto'],
                ['clave' => 'combustible', 'etiqueta' => 'Combustible', 'tipo' => 'select', 'opciones' => $comb],
                ['clave' => 'transferencia', 'etiqueta' => 'Transferencia automática', 'tipo' => 'select', 'opciones' => ['SI', 'NO']],
            ],
            'aire' => [
                ['clave' => 'capacidad', 'etiqueta' => 'Capacidad', 'tipo' => 'numero', 'unidad' => 'BTU'],
                ['clave' => 'refrigerante', 'etiqueta' => 'Refrigerante', 'tipo' => 'select', 'opciones' => ['R410A', 'R32', 'R22', 'R134A']],
                ['clave' => 'tipo_equipo', 'etiqueta' => 'Tipo', 'tipo' => 'select', 'opciones' => ['MINISPLIT', 'CENTRAL', 'VENTANA', 'PISO-TECHO']],
            ],
            'instalacion' => [
                ['clave' => 'area', 'etiqueta' => 'Área', 'tipo' => 'numero', 'unidad' => 'm²'],
                ['clave' => 'material', 'etiqueta' => 'Material principal', 'tipo' => 'select', 'opciones' => ['CONCRETO', 'MADERA', 'ACERO', 'MIXTO']],
                ['clave' => 'ubicacion', 'etiqueta' => 'Ubicación / municipio', 'tipo' => 'texto'],
            ],
            default => [],
        };
    }

    /** @return array<string, array> clave del tipo => definición */
    public static function tipos(): array
    {
        return [
            /* ------------------------------------------------------------ FLUVIAL */
            'embarcacion' => [
                'nombre' => 'Embarcación (casco y dotación)', 'descripcion' => 'Lancha, bote o planchón. Sus motores se registran aparte como equipos hijos.',
                'grupo' => 'EMBARCACIONES', 'medidor' => 'HORAS', 'icono' => 'fas fa-ship', 'prefijo' => 'EMB', 'vida' => 20, 'campos' => 'embarcacion',
                'planes' => [
                    ['clave' => 'emb.casco', 'nombre' => 'Inspección de casco y estructura', 'tipo' => 'INSPECCION', 'dias' => 180, 'duracion' => 3,
                        'tareas' => ['Revisar casco en seco: golpes, fisuras, corrosión y remaches', 'Revisar soldaduras y refuerzos del espejo de popa', 'Limpiar y revisar sentina; probar bomba de achique', 'Revisar barandas, bancas, toldo y defensas', 'Revisar luces de navegación y sistema eléctrico'],
                        'repuestos' => [['Sellante marino', 1, 'UND']]],
                    ['clave' => 'emb.seguridad', 'nombre' => 'Chalecos salvavidas, extintor y botiquín', 'tipo' => 'INSPECCION', 'dias' => 365, 'aviso_dias' => 30, 'prioridad' => 'ALTA', 'duracion' => 1,
                        'tareas' => ['Contar y revisar chalecos salvavidas (uno por persona más tripulación)', 'Recargar o cambiar extintor y anotar fecha de vencimiento', 'Reponer botiquín', 'Revisar aro salvavidas, cabos y ancla'],
                        'repuestos' => [['Recarga de extintor', 1, 'UND'], ['Chaleco salvavidas (reposición)', 1, 'UND']]],
                    ['clave' => 'emb.legal', 'nombre' => 'Matrícula, patente y certificados de navegación', 'tipo' => 'LEGAL', 'dias' => 365, 'aviso_dias' => 45, 'prioridad' => 'ALTA', 'duracion' => 2,
                        'tareas' => ['Verificar vigencia de matrícula y patente de navegación', 'Renovar certificado de seguridad / inspección de la autoridad fluvial', 'Actualizar pólizas', 'Subir los documentos a la hoja de vida'],
                        'repuestos' => []],
                ],
            ],
            'motor-fb-4t' => [
                'nombre' => 'Motor fuera de borda 4 tiempos', 'descripcion' => 'Yamaha, Suzuki, Mercury, Honda 4T. Horómetro del motor o de la embarcación.',
                'grupo' => 'MOTORES', 'medidor' => 'HORAS', 'icono' => 'fas fa-gears', 'prefijo' => 'MOT', 'vida' => 10, 'vida_medidor' => 6000, 'campos' => 'motor',
                'planes' => [
                    ['clave' => 'fb4t.inspeccion', 'nombre' => 'Inspección general', 'tipo' => 'INSPECCION', 'horas' => 50, 'aviso_horas' => 5, 'duracion' => 0.5,
                        'tareas' => ['Revisar fugas de aceite y combustible', 'Revisar chorro testigo de refrigeración', 'Revisar hélice (golpes) y pasador', 'Revisar ánodos, cables y mandos', 'Lavar con agua dulce el circuito de refrigeración'],
                        'repuestos' => []],
                    ['clave' => 'fb4t.aceite', 'nombre' => 'Cambio de aceite de motor y filtro', 'horas' => 100, 'dias' => 365, 'aviso_horas' => 10, 'aviso_dias' => 30, 'prioridad' => 'ALTA', 'duracion' => 1,
                        'tareas' => ['Calentar el motor y drenar el aceite', 'Cambiar filtro de aceite y empaque del tapón', 'Llenar con aceite 4T marino (10W-30 / 10W-40 FC-W) al nivel', 'Revisar fugas y anotar horómetro'],
                        'repuestos' => [['Aceite 4T marino 10W-30 FC-W', 4, 'CUARTO'], ['Filtro de aceite', 1, 'UND'], ['Empaque tapón de drenaje', 1, 'UND']]],
                    ['clave' => 'fb4t.pata', 'nombre' => 'Cambio de aceite de pata (cola)', 'horas' => 100, 'dias' => 365, 'aviso_horas' => 10, 'duracion' => 0.5,
                        'tareas' => ['Drenar aceite de la caja de engranajes', 'Revisar si sale lechoso (entrada de agua) o con limallas', 'Llenar desde abajo con aceite de transmisión marina hasta que rebose arriba', 'Cambiar empaques de tapones'],
                        'repuestos' => [['Aceite de pata (gear oil) SAE 90', 1, 'CUARTO'], ['Empaques de tapones de pata', 2, 'UND']]],
                    ['clave' => 'fb4t.combustible', 'nombre' => 'Cambio de filtros de combustible', 'horas' => 200, 'dias' => 365, 'aviso_horas' => 20, 'duracion' => 0.5,
                        'tareas' => ['Cambiar filtro separador de agua', 'Cambiar filtro de combustible del motor', 'Revisar mangueras, pera de cebado y abrazaderas'],
                        'repuestos' => [['Filtro separador de agua', 1, 'UND'], ['Filtro de combustible', 1, 'UND']]],
                    ['clave' => 'fb4t.impeller', 'nombre' => 'Cambio de impeller de bomba de agua', 'horas' => 300, 'dias' => 365, 'aviso_horas' => 30, 'prioridad' => 'ALTA', 'duracion' => 2,
                        'tareas' => ['Bajar la pata y abrir la bomba de agua', 'Cambiar impeller, empaques y placa si está rayada', 'Probar chorro testigo con el motor en marcha'],
                        'repuestos' => [['Kit impeller bomba de agua', 1, 'KIT']]],
                    ['clave' => 'fb4t.bujias', 'nombre' => 'Cambio de bujías', 'horas' => 300, 'aviso_horas' => 30, 'duracion' => 0.5,
                        'tareas' => ['Cambiar bujías con la calibración del manual', 'Revisar cables y capuchones'],
                        'repuestos' => [['Bujía según manual', 4, 'UND']]],
                    ['clave' => 'fb4t.anodos', 'nombre' => 'Cambio de ánodos de sacrificio', 'dias' => 365, 'aviso_dias' => 30, 'duracion' => 0.5,
                        'tareas' => ['Revisar ánodos; cambiar si tienen menos de la mitad', 'No pintar los ánodos'],
                        'repuestos' => [['Ánodo de sacrificio', 2, 'UND']]],
                ],
            ],
            'motor-fb-2t' => [
                'nombre' => 'Motor fuera de borda 2 tiempos', 'descripcion' => 'Yamaha Enduro, Mercury, Suzuki 2T (mezcla aceite-gasolina).',
                'grupo' => 'MOTORES', 'medidor' => 'HORAS', 'icono' => 'fas fa-gear', 'prefijo' => 'MOT', 'vida' => 8, 'vida_medidor' => 4000, 'campos' => 'motor',
                'planes' => [
                    ['clave' => 'fb2t.inspeccion', 'nombre' => 'Inspección general', 'tipo' => 'INSPECCION', 'horas' => 50, 'aviso_horas' => 5, 'duracion' => 0.5,
                        'tareas' => ['Revisar chorro testigo y fugas', 'Revisar hélice y pasador', 'Revisar mezcla (proporción) y estado del tanque', 'Lavar con agua dulce'],
                        'repuestos' => []],
                    ['clave' => 'fb2t.pata', 'nombre' => 'Cambio de aceite de pata (cola)', 'horas' => 100, 'dias' => 365, 'aviso_horas' => 10, 'duracion' => 0.5,
                        'tareas' => ['Drenar y revisar el aceite de la pata', 'Llenar con aceite de transmisión marina', 'Cambiar empaques de tapones'],
                        'repuestos' => [['Aceite de pata (gear oil) SAE 90', 1, 'CUARTO'], ['Empaques de tapones de pata', 2, 'UND']]],
                    ['clave' => 'fb2t.bujias', 'nombre' => 'Cambio de bujías', 'horas' => 100, 'aviso_horas' => 10, 'duracion' => 0.5,
                        'tareas' => ['Cambiar bujías', 'Revisar carbonilla (mezcla muy rica o aceite inadecuado)'],
                        'repuestos' => [['Bujía según manual', 2, 'UND']]],
                    ['clave' => 'fb2t.combustible', 'nombre' => 'Filtro de combustible y carburación', 'horas' => 200, 'dias' => 365, 'aviso_horas' => 20, 'duracion' => 1.5,
                        'tareas' => ['Cambiar filtro de combustible', 'Limpiar carburadores y calibrar ralentí', 'Revisar mangueras y pera de cebado'],
                        'repuestos' => [['Filtro de combustible', 1, 'UND']]],
                    ['clave' => 'fb2t.impeller', 'nombre' => 'Cambio de impeller de bomba de agua', 'horas' => 300, 'dias' => 365, 'aviso_horas' => 30, 'prioridad' => 'ALTA', 'duracion' => 2,
                        'tareas' => ['Cambiar impeller y empaques', 'Probar chorro testigo'],
                        'repuestos' => [['Kit impeller bomba de agua', 1, 'KIT']]],
                    ['clave' => 'fb2t.anodos', 'nombre' => 'Cambio de ánodos de sacrificio', 'dias' => 365, 'aviso_dias' => 30, 'duracion' => 0.5,
                        'tareas' => ['Revisar y cambiar ánodos gastados'],
                        'repuestos' => [['Ánodo de sacrificio', 2, 'UND']]],
                ],
            ],
            'motor-interno-diesel' => [
                'nombre' => 'Motor interno / centro diésel', 'descripcion' => 'Motor estacionario o intraborda diésel (Cummins, Perkins, Yanmar, Volvo Penta).',
                'grupo' => 'MOTORES', 'medidor' => 'HORAS', 'icono' => 'fas fa-oil-can', 'prefijo' => 'MOT', 'vida' => 15, 'vida_medidor' => 20000, 'campos' => 'motor',
                'planes' => [
                    ['clave' => 'mid.inspeccion', 'nombre' => 'Inspección general', 'tipo' => 'INSPECCION', 'horas' => 50, 'aviso_horas' => 5, 'duracion' => 0.5,
                        'tareas' => ['Revisar niveles de aceite y refrigerante', 'Revisar fugas, mangueras y abrazaderas', 'Drenar agua del separador', 'Revisar baterías y bornes'],
                        'repuestos' => []],
                    ['clave' => 'mid.aceite', 'nombre' => 'Cambio de aceite y filtro de aceite', 'horas' => 250, 'dias' => 365, 'aviso_horas' => 25, 'aviso_dias' => 30, 'prioridad' => 'ALTA', 'duracion' => 1.5,
                        'tareas' => ['Drenar aceite en caliente', 'Cambiar filtro de aceite', 'Llenar con aceite 15W-40 CI-4/CK-4 al nivel', 'Anotar horómetro'],
                        'repuestos' => [['Aceite 15W-40 diésel', 2, 'GALON'], ['Filtro de aceite', 1, 'UND']]],
                    ['clave' => 'mid.combustible', 'nombre' => 'Cambio de filtros de combustible', 'horas' => 500, 'aviso_horas' => 50, 'duracion' => 1,
                        'tareas' => ['Cambiar filtro primario (separador) y secundario', 'Purgar el sistema de combustible'],
                        'repuestos' => [['Filtro de combustible primario / separador', 1, 'UND'], ['Filtro de combustible secundario', 1, 'UND']]],
                    ['clave' => 'mid.aire', 'nombre' => 'Cambio de filtro de aire', 'horas' => 500, 'aviso_horas' => 50, 'duracion' => 0.5,
                        'tareas' => ['Cambiar filtro de aire', 'Revisar ductos de admisión'],
                        'repuestos' => [['Filtro de aire', 1, 'UND']]],
                    ['clave' => 'mid.correas', 'nombre' => 'Cambio de correas y revisión de tensores', 'horas' => 1000, 'aviso_horas' => 100, 'duracion' => 1,
                        'tareas' => ['Cambiar correas del alternador y bomba', 'Revisar tensores y poleas'],
                        'repuestos' => [['Juego de correas', 1, 'JUEGO']]],
                    ['clave' => 'mid.refrigerante', 'nombre' => 'Cambio de refrigerante', 'dias' => 730, 'horas' => 2000, 'aviso_dias' => 30, 'duracion' => 1.5,
                        'tareas' => ['Drenar y lavar el sistema', 'Llenar con refrigerante de larga duración', 'Revisar termostato, mangueras e intercambiador'],
                        'repuestos' => [['Refrigerante larga duración', 2, 'GALON']]],
                ],
            ],

            /* ---------------------------------------------------------- TRANSPORTE */
            'bus-diesel' => [
                'nombre' => 'Bus / buseta diésel', 'descripcion' => 'Vehículo de transporte de personal. Kilómetros desde tanqueos y reportes de ruta.',
                'grupo' => 'VEHICULOS', 'medidor' => 'KM', 'icono' => 'fas fa-bus', 'prefijo' => 'BUS', 'vida' => 15, 'vida_medidor' => 1000000, 'campos' => 'vehiculo',
                'planes' => [
                    ['clave' => 'bus.aceite', 'nombre' => 'Cambio de aceite de motor y filtro', 'km' => 10000, 'dias' => 180, 'aviso_km' => 1000, 'aviso_dias' => 15, 'prioridad' => 'ALTA', 'duracion' => 1.5,
                        'tareas' => ['Cambiar aceite 15W-40 y filtro de aceite', 'Revisar niveles (refrigerante, frenos, dirección)', 'Revisar fugas y anotar kilometraje'],
                        'repuestos' => [['Aceite 15W-40 diésel', 4, 'GALON'], ['Filtro de aceite', 1, 'UND']]],
                    ['clave' => 'bus.llantas', 'nombre' => 'Rotación y revisión de llantas', 'km' => 10000, 'aviso_km' => 1000, 'duracion' => 1,
                        'tareas' => ['Rotar llantas', 'Medir profundidad de labrado (mínimo legal 1,6 mm)', 'Calibrar presión', 'Revisar repuesto'],
                        'repuestos' => []],
                    ['clave' => 'bus.alineacion', 'nombre' => 'Alineación y balanceo', 'km' => 10000, 'aviso_km' => 1000, 'duracion' => 1.5,
                        'tareas' => ['Alinear dirección', 'Balancear llantas', 'Revisar terminales y suspensión'],
                        'repuestos' => []],
                    ['clave' => 'bus.filtros', 'nombre' => 'Cambio de filtros de aire y combustible', 'km' => 20000, 'dias' => 365, 'aviso_km' => 2000, 'duracion' => 1,
                        'tareas' => ['Cambiar filtro de aire', 'Cambiar filtro de combustible y separador', 'Purgar sistema'],
                        'repuestos' => [['Filtro de aire', 1, 'UND'], ['Filtro de combustible', 1, 'UND'], ['Filtro separador de agua', 1, 'UND']]],
                    ['clave' => 'bus.frenos', 'nombre' => 'Revisión de frenos', 'km' => 20000, 'dias' => 180, 'aviso_km' => 2000, 'prioridad' => 'ALTA', 'duracion' => 2,
                        'tareas' => ['Medir pastillas/bandas y discos/campanas', 'Revisar líquido o sistema de aire', 'Revisar freno de parqueo', 'Prueba de frenado'],
                        'repuestos' => [['Pastillas o bandas de freno (si aplica)', 1, 'JUEGO']]],
                    ['clave' => 'bus.soat', 'nombre' => 'Renovación del SOAT', 'tipo' => 'LEGAL', 'dias' => 365, 'aviso_dias' => 30, 'prioridad' => 'ALTA', 'duracion' => 0.5,
                        'tareas' => ['Comprar SOAT antes del vencimiento', 'Subir el documento a la hoja de vida'],
                        'repuestos' => []],
                    ['clave' => 'bus.tecnomecanica', 'nombre' => 'Revisión técnico-mecánica y de gases', 'tipo' => 'LEGAL', 'dias' => 365, 'aviso_dias' => 30, 'prioridad' => 'ALTA', 'duracion' => 3,
                        'tareas' => ['Revisar luces, frenos, llantas y emisiones antes de ir al CDA', 'Presentar en el CDA', 'Subir el certificado a la hoja de vida'],
                        'repuestos' => []],
                    ['clave' => 'bus.extintor', 'nombre' => 'Recarga de extintor y botiquín', 'tipo' => 'INSPECCION', 'dias' => 365, 'aviso_dias' => 30, 'duracion' => 0.5,
                        'tareas' => ['Recargar extintor', 'Revisar kit de carretera y botiquín'],
                        'repuestos' => [['Recarga de extintor', 1, 'UND']]],
                ],
            ],
            'vehiculo-liviano' => [
                'nombre' => 'Camioneta / automóvil', 'descripcion' => 'Vehículo liviano a gasolina o diésel.',
                'grupo' => 'VEHICULOS', 'medidor' => 'KM', 'icono' => 'fas fa-truck-pickup', 'prefijo' => 'VEH', 'vida' => 10, 'vida_medidor' => 300000, 'campos' => 'vehiculo',
                'planes' => [
                    ['clave' => 'veh.aceite', 'nombre' => 'Cambio de aceite y filtro', 'km' => 5000, 'dias' => 180, 'aviso_km' => 500, 'aviso_dias' => 15, 'prioridad' => 'ALTA', 'duracion' => 1,
                        'tareas' => ['Cambiar aceite y filtro de aceite', 'Revisar niveles y fugas'],
                        'repuestos' => [['Aceite de motor según manual', 5, 'CUARTO'], ['Filtro de aceite', 1, 'UND']]],
                    ['clave' => 'veh.llantas', 'nombre' => 'Rotación, alineación y balanceo', 'km' => 10000, 'aviso_km' => 1000, 'duracion' => 1.5,
                        'tareas' => ['Rotar, alinear y balancear', 'Revisar labrado y presión'],
                        'repuestos' => []],
                    ['clave' => 'veh.filtros', 'nombre' => 'Filtros de aire, combustible y cabina', 'km' => 20000, 'dias' => 365, 'aviso_km' => 2000, 'duracion' => 1,
                        'tareas' => ['Cambiar filtro de aire', 'Cambiar filtro de combustible', 'Cambiar filtro de cabina'],
                        'repuestos' => [['Filtro de aire', 1, 'UND'], ['Filtro de combustible', 1, 'UND'], ['Filtro de cabina', 1, 'UND']]],
                    ['clave' => 'veh.frenos', 'nombre' => 'Revisión de frenos', 'km' => 20000, 'aviso_km' => 2000, 'prioridad' => 'ALTA', 'duracion' => 1.5,
                        'tareas' => ['Medir pastillas y discos', 'Revisar líquido de frenos (cambiar cada 2 años)'],
                        'repuestos' => []],
                    ['clave' => 'veh.soat', 'nombre' => 'Renovación del SOAT', 'tipo' => 'LEGAL', 'dias' => 365, 'aviso_dias' => 30, 'prioridad' => 'ALTA', 'duracion' => 0.5,
                        'tareas' => ['Comprar SOAT', 'Subir el documento a la hoja de vida'], 'repuestos' => []],
                    ['clave' => 'veh.tecnomecanica', 'nombre' => 'Revisión técnico-mecánica', 'tipo' => 'LEGAL', 'dias' => 365, 'aviso_dias' => 30, 'prioridad' => 'ALTA', 'duracion' => 2,
                        'tareas' => ['Presentar en el CDA', 'Subir el certificado a la hoja de vida'], 'repuestos' => []],
                ],
            ],
            'moto' => [
                'nombre' => 'Motocicleta', 'descripcion' => 'Moto de mensajería o supervisión.',
                'grupo' => 'VEHICULOS', 'medidor' => 'KM', 'icono' => 'fas fa-motorcycle', 'prefijo' => 'MTO', 'vida' => 6, 'vida_medidor' => 100000, 'campos' => 'vehiculo',
                'planes' => [
                    ['clave' => 'moto.aceite', 'nombre' => 'Cambio de aceite', 'km' => 2500, 'dias' => 120, 'aviso_km' => 250, 'prioridad' => 'ALTA', 'duracion' => 0.5,
                        'tareas' => ['Cambiar aceite 4T (y filtro si tiene)', 'Revisar fugas'],
                        'repuestos' => [['Aceite 4T moto 20W-50', 1, 'CUARTO']]],
                    ['clave' => 'moto.kit', 'nombre' => 'Kit de arrastre, frenos y llantas', 'km' => 5000, 'aviso_km' => 500, 'duracion' => 1,
                        'tareas' => ['Lubricar y tensionar cadena', 'Revisar piñones y cadena', 'Revisar frenos y llantas', 'Revisar luces y pito'],
                        'repuestos' => [['Lubricante de cadena', 1, 'UND']]],
                    ['clave' => 'moto.sincronizacion', 'nombre' => 'Sincronización (bujía y filtro de aire)', 'km' => 10000, 'aviso_km' => 1000, 'duracion' => 1,
                        'tareas' => ['Cambiar bujía', 'Cambiar o limpiar filtro de aire', 'Calibrar válvulas y carburación'],
                        'repuestos' => [['Bujía', 1, 'UND'], ['Filtro de aire', 1, 'UND']]],
                    ['clave' => 'moto.soat', 'nombre' => 'SOAT y técnico-mecánica', 'tipo' => 'LEGAL', 'dias' => 365, 'aviso_dias' => 30, 'prioridad' => 'ALTA', 'duracion' => 1,
                        'tareas' => ['Renovar SOAT', 'Revisión técnico-mecánica si aplica', 'Subir documentos'], 'repuestos' => []],
                ],
            ],

            /* -------------------------------------------------- CARGUES Y AGRÍCOLA */
            'montacargas-combustion' => [
                'nombre' => 'Montacargas de combustión', 'descripcion' => 'A gas, gasolina o diésel. Horas desde el checklist preoperacional.',
                'grupo' => 'MONTACARGAS', 'medidor' => 'HORAS', 'icono' => 'fas fa-dolly', 'prefijo' => 'MON', 'vida' => 10, 'vida_medidor' => 15000, 'campos' => 'montacargas',
                'planes' => [
                    ['clave' => 'monc.diaria', 'nombre' => 'Inspección preoperacional diaria', 'tipo' => 'INSPECCION', 'dias' => 1, 'aviso_dias' => 0, 'activo' => false, 'duracion' => 0.25,
                        'descripcion' => 'Se hace con el checklist preoperacional del trámite. Actívela solo si quiere una OT diaria.',
                        'tareas' => ['Niveles de aceite, refrigerante e hidráulico', 'Frenos, pito, luces y alarma de reversa', 'Horquillas, cadenas y mástil', 'Llantas y fugas'], 'repuestos' => []],
                    ['clave' => 'monc.250', 'nombre' => 'Servicio de 250 horas', 'horas' => 250, 'dias' => 90, 'aviso_horas' => 25, 'prioridad' => 'ALTA', 'duracion' => 2,
                        'tareas' => ['Cambiar aceite de motor y filtro', 'Limpiar filtro de aire', 'Engrasar mástil, cadenas y pivotes', 'Revisar frenos, dirección y llantas'],
                        'repuestos' => [['Aceite de motor 15W-40', 1, 'GALON'], ['Filtro de aceite', 1, 'UND']]],
                    ['clave' => 'monc.500', 'nombre' => 'Servicio de 500 horas', 'horas' => 500, 'aviso_horas' => 50, 'duracion' => 3,
                        'tareas' => ['Todo lo del servicio de 250 h', 'Cambiar filtro de aire y de combustible', 'Revisar bujías / inyección y encendido', 'Ajustar cadenas del mástil'],
                        'repuestos' => [['Filtro de aire', 1, 'UND'], ['Filtro de combustible', 1, 'UND']]],
                    ['clave' => 'monc.1000', 'nombre' => 'Servicio de 1000 horas', 'horas' => 1000, 'aviso_horas' => 100, 'duracion' => 4,
                        'tareas' => ['Todo lo del servicio de 500 h', 'Cambiar aceite de transmisión y diferencial', 'Revisar frenos a fondo', 'Cambiar refrigerante si corresponde'],
                        'repuestos' => [['Aceite de transmisión', 2, 'GALON']]],
                    ['clave' => 'monc.hidraulico', 'nombre' => 'Cambio de aceite hidráulico y filtro', 'horas' => 2000, 'dias' => 730, 'aviso_horas' => 200, 'duracion' => 3,
                        'tareas' => ['Drenar aceite hidráulico', 'Cambiar filtro hidráulico y de retorno', 'Revisar mangueras y cilindros'],
                        'repuestos' => [['Aceite hidráulico ISO 32/46', 5, 'GALON'], ['Filtro hidráulico', 1, 'UND']]],
                ],
            ],
            'montacargas-electrico' => [
                'nombre' => 'Montacargas eléctrico', 'descripcion' => 'Con batería de tracción.',
                'grupo' => 'MONTACARGAS', 'medidor' => 'HORAS', 'icono' => 'fas fa-car-battery', 'prefijo' => 'MON', 'vida' => 10, 'vida_medidor' => 15000, 'campos' => 'montacargas',
                'planes' => [
                    ['clave' => 'mone.bateria', 'nombre' => 'Revisión semanal de batería', 'tipo' => 'INSPECCION', 'dias' => 7, 'aviso_dias' => 1, 'duracion' => 0.5,
                        'tareas' => ['Revisar nivel de electrolito y completar con agua desmineralizada', 'Limpiar bornes y tapas', 'Revisar cables y conector', 'Anotar densidad o voltaje'],
                        'repuestos' => [['Agua desmineralizada', 1, 'GALON']]],
                    ['clave' => 'mone.500', 'nombre' => 'Servicio de 500 horas', 'horas' => 500, 'dias' => 180, 'aviso_horas' => 50, 'prioridad' => 'ALTA', 'duracion' => 2.5,
                        'tareas' => ['Revisar motores de tracción e hidráulico (carbones)', 'Engrasar mástil, cadenas y pivotes', 'Revisar frenos, dirección y llantas', 'Revisar controlador y contactores'],
                        'repuestos' => [['Grasa multipropósito', 1, 'UND']]],
                    ['clave' => 'mone.hidraulico', 'nombre' => 'Cambio de aceite hidráulico', 'horas' => 2000, 'dias' => 730, 'aviso_horas' => 200, 'duracion' => 2,
                        'tareas' => ['Cambiar aceite y filtro hidráulico', 'Revisar mangueras y cilindros'],
                        'repuestos' => [['Aceite hidráulico ISO 32', 4, 'GALON'], ['Filtro hidráulico', 1, 'UND']]],
                ],
            ],
            'patinador-electrico' => [
                'nombre' => 'Patinador / estibador eléctrico', 'descripcion' => 'Transpaleta o apilador eléctrico de bodega (con batería de tracción). Horas desde el horómetro.',
                'grupo' => 'MONTACARGAS', 'medidor' => 'HORAS', 'icono' => 'fas fa-pallet', 'prefijo' => 'PAT', 'vida' => 8, 'vida_medidor' => 10000, 'campos' => 'montacargas',
                'planes' => [
                    ['clave' => 'pat.bateria', 'nombre' => 'Revisión semanal de batería', 'tipo' => 'INSPECCION', 'dias' => 7, 'aviso_dias' => 1, 'duracion' => 0.25,
                        'tareas' => ['Revisar nivel de electrolito y completar con agua desmineralizada', 'Limpiar bornes y revisar el conector', 'Revisar el cargador'],
                        'repuestos' => [['Agua desmineralizada', 1, 'GALON']]],
                    ['clave' => 'pat.250', 'nombre' => 'Servicio de 250 horas', 'horas' => 250, 'dias' => 90, 'aviso_horas' => 25, 'prioridad' => 'ALTA', 'duracion' => 1.5,
                        'tareas' => ['Revisar motor de tracción y carbones', 'Revisar ruedas de carga y de tracción', 'Engrasar pivotes y revisar el sistema hidráulico de elevación', 'Revisar freno, timón y botón de emergencia'],
                        'repuestos' => [['Grasa multipropósito', 1, 'UND']]],
                ],
            ],
            'bateria-traccion' => [
                'nombre' => 'Batería de tracción', 'descripcion' => 'Batería de montacargas o patinador eléctrico. Se lleva aparte cuando se intercambia entre equipos.',
                'grupo' => 'MONTACARGAS', 'medidor' => 'NINGUNO', 'icono' => 'fas fa-car-battery', 'prefijo' => 'BAT', 'vida' => 5, 'campos' => 'montacargas',
                'planes' => [
                    ['clave' => 'bat.semanal', 'nombre' => 'Revisión semanal', 'tipo' => 'INSPECCION', 'dias' => 7, 'aviso_dias' => 1, 'duracion' => 0.25,
                        'tareas' => ['Nivel de electrolito', 'Bornes, cables y conector', 'Anotar voltaje o densidad'],
                        'repuestos' => [['Agua desmineralizada', 1, 'GALON']]],
                    ['clave' => 'bat.igualacion', 'nombre' => 'Carga de igualación', 'dias' => 30, 'aviso_dias' => 3, 'duracion' => 1,
                        'tareas' => ['Hacer carga de igualación', 'Medir la densidad de cada celda y anotar las débiles'], 'repuestos' => []],
                ],
            ],
            'tractor' => [
                'nombre' => 'Tractor agrícola', 'descripcion' => 'John Deere, Massey Ferguson, New Holland… Horas desde los apuntamientos.',
                'grupo' => 'MAQUINARIA AGRICOLA', 'medidor' => 'HORAS', 'icono' => 'fas fa-tractor', 'prefijo' => 'TRA', 'vida' => 15, 'vida_medidor' => 12000, 'campos' => 'motor',
                'planes' => [
                    ['clave' => 'tra.engrase', 'nombre' => 'Engrase general', 'horas' => 50, 'aviso_horas' => 5, 'duracion' => 0.5,
                        'tareas' => ['Engrasar todos los puntos (ejes, pivotes, crucetas, tercer punto)', 'Revisar niveles y presión de llantas', 'Limpiar radiador y prefiltro'],
                        'repuestos' => [['Grasa de litio EP2', 1, 'UND']]],
                    ['clave' => 'tra.aceite', 'nombre' => 'Cambio de aceite de motor y filtro', 'horas' => 250, 'dias' => 365, 'aviso_horas' => 25, 'prioridad' => 'ALTA', 'duracion' => 1.5,
                        'tareas' => ['Cambiar aceite 15W-40 y filtro', 'Revisar correas y mangueras'],
                        'repuestos' => [['Aceite 15W-40 diésel', 3, 'GALON'], ['Filtro de aceite', 1, 'UND']]],
                    ['clave' => 'tra.filtros', 'nombre' => 'Cambio de filtros de combustible y aire', 'horas' => 500, 'aviso_horas' => 50, 'duracion' => 1,
                        'tareas' => ['Cambiar filtros de combustible y purgar', 'Cambiar filtro de aire (primario; secundario cada 2 cambios)'],
                        'repuestos' => [['Filtro de combustible', 2, 'UND'], ['Filtro de aire primario', 1, 'UND']]],
                    ['clave' => 'tra.hidraulico', 'nombre' => 'Aceite de transmisión/hidráulico y filtro', 'horas' => 1000, 'dias' => 730, 'aviso_horas' => 100, 'duracion' => 3,
                        'tareas' => ['Cambiar aceite de transmisión-hidráulico (tipo Hy-Gard / UTTO)', 'Cambiar filtro hidráulico', 'Revisar aceite de mandos finales y eje delantero'],
                        'repuestos' => [['Aceite hidráulico-transmisión UTTO', 10, 'GALON'], ['Filtro hidráulico', 1, 'UND']]],
                ],
            ],
            'guadana-2t' => [
                'nombre' => 'Guadaña 2 tiempos', 'descripcion' => 'Stihl FS, Husqvarna, Echo. Cada guadaña con su código (GUA-01…). Horas desde el apuntamiento.',
                'grupo' => 'HERRAMIENTA MENOR', 'medidor' => 'HORAS', 'icono' => 'fas fa-seedling', 'prefijo' => 'GUA', 'vida' => 3, 'vida_medidor' => 1500, 'campos' => 'pequeno',
                'planes' => [
                    ['clave' => 'gua.filtro', 'nombre' => 'Limpieza de filtro de aire', 'horas' => 10, 'aviso_horas' => 2, 'duracion' => 0.25,
                        'tareas' => ['Limpiar filtro de aire (soplar o lavar)', 'Limpiar aletas del cilindro y rejilla del arranque'],
                        'repuestos' => []],
                    ['clave' => 'gua.cuchilla', 'nombre' => 'Cuchilla / cabezal de nylon', 'horas' => 25, 'aviso_horas' => 3, 'duracion' => 0.25,
                        'descripcion' => 'O antes si se ve desgaste.',
                        'tareas' => ['Afilar o cambiar cuchilla', 'Cambiar nylon o cabezal si está gastado', 'Revisar protector'],
                        'repuestos' => [['Nylon para guadaña', 1, 'UND']]],
                    ['clave' => 'gua.engrase', 'nombre' => 'Engrase del cabezal (caja de engranajes)', 'horas' => 25, 'aviso_horas' => 3, 'duracion' => 0.25,
                        'tareas' => ['Engrasar la caja de engranajes del cabezal', 'Revisar juego del eje'],
                        'repuestos' => [['Grasa para engranajes de guadaña', 1, 'UND']]],
                    ['clave' => 'gua.bujia', 'nombre' => 'Cambio de bujía', 'horas' => 50, 'aviso_horas' => 5, 'duracion' => 0.25,
                        'tareas' => ['Cambiar bujía y calibrar', 'Revisar carbonilla del escape'],
                        'repuestos' => [['Bujía para guadaña', 1, 'UND']]],
                    ['clave' => 'gua.general', 'nombre' => 'Revisión general', 'horas' => 100, 'dias' => 180, 'aviso_horas' => 10, 'duracion' => 1,
                        'tareas' => ['Cambiar filtro de combustible (chupador)', 'Limpiar carburador y calibrar', 'Revisar arranque, cuerda y resortes', 'Revisar arnés, manillar y tornillería'],
                        'repuestos' => [['Filtro de combustible (chupador)', 1, 'UND'], ['Filtro de aire', 1, 'UND']]],
                ],
            ],
            'motobomba' => [
                'nombre' => 'Motobomba', 'descripcion' => 'Bomba de agua con motor a gasolina o diésel (riego, achique).',
                'grupo' => 'MAQUINARIA AGRICOLA', 'medidor' => 'HORAS', 'icono' => 'fas fa-faucet-drip', 'prefijo' => 'MBO', 'vida' => 8, 'vida_medidor' => 5000, 'campos' => 'pequeno',
                'planes' => [
                    ['clave' => 'mbo.aceite', 'nombre' => 'Cambio de aceite del motor', 'horas' => 100, 'dias' => 180, 'aviso_horas' => 10, 'prioridad' => 'ALTA', 'duracion' => 0.5,
                        'tareas' => ['Cambiar aceite (SAE 30 / 10W-30)', 'Limpiar filtro de aire'],
                        'repuestos' => [['Aceite 4T SAE 30', 1, 'CUARTO']]],
                    ['clave' => 'mbo.general', 'nombre' => 'Bujía, filtros y sello mecánico', 'horas' => 300, 'dias' => 365, 'aviso_horas' => 30, 'duracion' => 1.5,
                        'tareas' => ['Cambiar bujía y filtro de aire', 'Revisar impulsor y sello mecánico (goteo)', 'Revisar mangueras, válvula de pie y empaques'],
                        'repuestos' => [['Bujía', 1, 'UND'], ['Filtro de aire', 1, 'UND']]],
                ],
            ],
            'planta-electrica' => [
                'nombre' => 'Planta eléctrica', 'descripcion' => 'Generador diésel o gasolina de respaldo.',
                'grupo' => 'INSTALACIONES', 'medidor' => 'HORAS', 'icono' => 'fas fa-bolt', 'prefijo' => 'PEL', 'vida' => 15, 'vida_medidor' => 20000, 'campos' => 'planta',
                'planes' => [
                    ['clave' => 'pel.prueba', 'nombre' => 'Prueba en vacío', 'tipo' => 'INSPECCION', 'dias' => 30, 'aviso_dias' => 5, 'duracion' => 0.5,
                        'tareas' => ['Encender 15-30 minutos sin carga', 'Revisar voltaje y frecuencia', 'Revisar niveles, fugas y batería', 'Anotar horómetro'],
                        'repuestos' => []],
                    ['clave' => 'pel.aceite', 'nombre' => 'Cambio de aceite y filtros', 'horas' => 250, 'dias' => 365, 'aviso_horas' => 25, 'aviso_dias' => 30, 'prioridad' => 'ALTA', 'duracion' => 2,
                        'tareas' => ['Cambiar aceite y filtro de aceite', 'Cambiar filtro de combustible', 'Revisar filtro de aire', 'Revisar refrigerante y correas'],
                        'repuestos' => [['Aceite 15W-40', 2, 'GALON'], ['Filtro de aceite', 1, 'UND'], ['Filtro de combustible', 1, 'UND']]],
                    ['clave' => 'pel.carga', 'nombre' => 'Prueba con carga y transferencia', 'tipo' => 'INSPECCION', 'dias' => 180, 'aviso_dias' => 15, 'duracion' => 1.5,
                        'tareas' => ['Probar transferencia automática', 'Operar con carga 1 hora', 'Revisar conexiones y tablero'],
                        'repuestos' => []],
                ],
            ],

            /* --------------------------------------------------- INSTALACIONES */
            'aire-acondicionado' => [
                'nombre' => 'Aire acondicionado', 'descripcion' => 'Minisplit, central o de ventana.',
                'grupo' => 'INSTALACIONES', 'medidor' => 'NINGUNO', 'icono' => 'fas fa-snowflake', 'prefijo' => 'AA', 'vida' => 10, 'campos' => 'aire',
                'planes' => [
                    ['clave' => 'aa.filtros', 'nombre' => 'Limpieza de filtros', 'dias' => 90, 'aviso_dias' => 7, 'duracion' => 0.5,
                        'tareas' => ['Lavar filtros de la unidad interior', 'Revisar drenaje de condensado'], 'repuestos' => []],
                    ['clave' => 'aa.servicio', 'nombre' => 'Mantenimiento completo', 'dias' => 180, 'aviso_dias' => 15, 'duracion' => 2,
                        'tareas' => ['Lavar serpentines de evaporador y condensador', 'Revisar presión de refrigerante y amperaje', 'Revisar conexiones eléctricas y capacitor', 'Limpiar bandeja y drenaje'],
                        'repuestos' => [['Limpiador de serpentines', 1, 'UND']]],
                ],
            ],
            'instalacion' => [
                'nombre' => 'Instalación / muelle', 'descripcion' => 'Muelle, bodega, oficina, planta o estructura.',
                'grupo' => 'INSTALACIONES', 'medidor' => 'NINGUNO', 'icono' => 'fas fa-warehouse', 'prefijo' => 'INS', 'vida' => 30, 'campos' => 'instalacion',
                'planes' => [
                    ['clave' => 'ins.estructural', 'nombre' => 'Inspección estructural', 'tipo' => 'INSPECCION', 'dias' => 180, 'aviso_dias' => 15, 'duracion' => 3,
                        'tareas' => ['Revisar pilotes, vigas, plataformas y barandas', 'Revisar corrosión, fisuras y socavación', 'Revisar defensas y bitas (muelles)', 'Registrar fotos del estado'],
                        'repuestos' => []],
                    ['clave' => 'ins.electrica', 'nombre' => 'Revisión eléctrica e iluminación', 'tipo' => 'INSPECCION', 'dias' => 365, 'aviso_dias' => 30, 'duracion' => 2,
                        'tareas' => ['Revisar tableros, breakers y polo a tierra', 'Cambiar luminarias dañadas', 'Revisar extintores y señalización'],
                        'repuestos' => []],
                ],
            ],
        ];
    }
}

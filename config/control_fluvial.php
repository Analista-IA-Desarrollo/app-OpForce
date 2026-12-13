<?php

/*
| Control Fluvial · registro de campo del embalse de Salvajina (Operaciones).
|
| Valores por defecto. Los parámetros operativos se copian a FLU_PARAMETROS en la migración
| y desde ahí los edita el administrador (pantalla control-fluvial/parametros); este archivo
| solo se usa si la fila no existe. El encuadre inicial es un punto de partida para el mapa,
| NO es el contorno del embalse: el contorno lo traza la oficina sobre el satélite (capa «embalse»).
*/

return [

    // Catálogos de las zonas (vereda / punto de embarque)
    'margenes' => ['ORIENTAL' => 'Oriental', 'OCCIDENTAL' => 'Occidental', 'ISLA' => 'Isla', 'CABECERA' => 'Cabecera'],
    'tipos' => ['EMBARQUE' => 'Embarque', 'CABECERA' => 'Cabecera', 'MUELLE' => 'Muelle', 'REFERENCIA' => 'Referencia'],
    'estados' => ['BORRADOR' => 'Borrador', 'PENDIENTE' => 'Por aprobar', 'ACTIVA' => 'Activa', 'INACTIVA' => 'Inactiva'],
    'origenes' => ['OFICINA' => 'Oficina', 'EXCEL' => 'Excel', 'CAMPO' => 'Campo', 'PASIVA' => 'Pasiva'],

    // Colores por estado (mapa y lista). Se ven bien sobre el satélite y en claro/oscuro.
    'colores_estado' => ['BORRADOR' => '#8a94a6', 'PENDIENTE' => '#f0a020', 'ACTIVA' => '#1a9e6f', 'INACTIVA' => '#9aa3ad'],

    // Fase 2 · conteo por parada (D3: solo conteo). clave => [nombre, corto, ícono de la app de campo]
    'categorias' => [
        'PERSONAS' => ['Personas', 'Personas', 'persona'],
        'SEMOVIENTES' => ['Semovientes', 'Animales', 'vaca'],
        'MOTOS' => ['Motos', 'Motos', 'moto'],
        'BULTOS_REMESA' => ['Bultos de remesa', 'Remesa', 'caja'],
        'BULTOS_AGRICOLA' => ['Bultos agrícolas', 'Agrícola', 'hoja'],
        'BULTOS_CONSTRUCCION' => ['Bultos de construcción', 'Construcción', 'ladrillo'],
    ],
    // Columna de TIEMPOS_FLUVIALES de cada categoría (consolidación, Fase 3)
    'categoria_tifl' => [
        'PERSONAS' => 'TIFL_PERSONAS', 'SEMOVIENTES' => 'TIFL_SEMOVIENTES', 'MOTOS' => 'TIFL_MOTOS',
        'BULTOS_REMESA' => 'TIFL_REMESAS', 'BULTOS_AGRICOLA' => 'TIFL_AGRICOLAS', 'BULTOS_CONSTRUCCION' => 'TIFL_CONSTRUCCION',
    ],
    'novedades' => ['CLIMA' => 'Clima', 'AVERIA' => 'Avería', 'RETRASO' => 'Retraso', 'SEGURIDAD' => 'Seguridad', 'OTRO' => 'Otro'],
    'gravedades' => ['BAJA' => 'Baja', 'MEDIA' => 'Media', 'ALTA' => 'Alta'],
    'estados_parada' => ['PROPUESTA' => 'Propuesta', 'CONFIRMADA' => 'Confirmada', 'SIN_CONFIRMAR' => 'Sin confirmar', 'DESCARTADA' => 'Descartada'],
    // Roles de la tripulación (los que aparecen al abrir la jornada)
    'roles_tripulacion' => ['patron-fluvial' => 'Patrón', 'auxiliar-fluvial' => 'Auxiliar'],

    // Capas propias del mapa que la oficina puede trazar
    'capas' => [
        'embalse' => ['nombre' => 'Contorno del embalse', 'estilo' => ['color' => '#2f7fc1', 'weight' => 1.5, 'fillColor' => '#5fa8e8', 'fillOpacity' => 0.35]],
        'orilla-max' => ['nombre' => 'Orilla a nivel máximo', 'estilo' => ['color' => '#2563eb', 'weight' => 1.5, 'dashArray' => '6 4', 'fill' => false]],
        'orilla-min' => ['nombre' => 'Orilla a nivel mínimo', 'estilo' => ['color' => '#0ea5e9', 'weight' => 1.5, 'dashArray' => '2 4', 'fill' => false]],
        'referencias' => ['nombre' => 'Referencias', 'estilo' => ['color' => '#7c3aed', 'weight' => 2, 'fill' => false]],
    ],

    // Teselas (solo se ven en el navegador del usuario; el código tolera que fallen)
    'teselas' => [
        'satelite' => 'https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}',
        'etiquetas' => 'https://server.arcgisonline.com/ArcGIS/rest/services/Reference/World_Boundaries_and_Places/MapServer/tile/{z}/{y}/{x}',
        'atribucion' => 'Tiles © Esri — Source: Esri, Maxar, Earthstar Geographics, and the GIS User Community',
        'zoom_max' => 18,
    ],

    // Más de este número de zonas visibles → agrupación propia por zoom
    'agrupar_desde' => 150,

    /*
    | Parámetros editables (FLU_PARAMETROS). clave => [valor, nombre, unidad, tipo, min, max, grupo, ayuda]
    | Fuente: documento del cliente §6.2 y §7.
    */
    'parametros' => [
        'gps_movimiento_s' => [60, 'Frecuencia GPS en movimiento', 's', 'entero', 5, 600, 'GPS y geocercas', 'Cada cuánto se toma una posición mientras la lancha navega (Fase 2).'],
        'gps_detenido_s' => [300, 'Frecuencia GPS detenido', 's', 'entero', 30, 1800, 'GPS y geocercas', 'Cada cuánto se toma una posición con la lancha quieta (Fase 2).'],
        'radio_defecto_m' => [300, 'Radio por defecto de una zona', 'm', 'entero', 50, 1000, 'GPS y geocercas', 'Radio con el que nace una zona nueva (200–400 m según la orilla).'],
        'permanencia_s' => [30, 'Permanencia mínima para proponer parada', 's', 'entero', 5, 600, 'GPS y geocercas', 'Tiempo dentro de la zona antes de proponer la parada (Fase 2).'],
        'velocidad_parada_nudos' => [3, 'Velocidad máxima para parada', 'nudos', 'decimal', 0.5, 20, 'GPS y geocercas', 'Por encima de esta velocidad no se propone parada (Fase 2).'],
        'histeresis' => [1.5, 'Histéresis de salida', '× radio', 'decimal', 1, 5, 'GPS y geocercas', 'La parada se cierra al alejarse más de este múltiplo del radio (Fase 2).'],
        'ventana_duplicado_min' => [15, 'Ventana anti-duplicado', 'min', 'entero', 1, 120, 'GPS y geocercas', 'Una parada por zona y viaje dentro de esta ventana (Fase 2).'],
        'confirmacion_min' => [2, 'Tiempo para confirmar una parada', 'min', 'entero', 1, 30, 'GPS y geocercas', 'Sin confirmación en este tiempo la parada queda SIN_CONFIRMAR (Fase 2).'],
        'precision_max_m' => [100, 'Precisión GPS máxima aceptada', 'm', 'entero', 10, 500, 'GPS y geocercas', 'Lecturas con peor precisión se descartan para disparar y para capturar zonas.'],
        'captura_segundos' => [30, 'Duración de la captura de una zona', 's', 'entero', 10, 180, 'Captura de zonas', 'Segundos de lecturas GPS promediadas en «Registrar esta zona».'],
        'conflicto_m' => [120, 'Distancia de conflicto entre zonas', 'm', 'entero', 20, 1000, 'Captura de zonas', 'Zonas nuevas a menos de esta distancia se agrupan para que el supervisor decida.'],
        'cercania_aviso_m' => [300, 'Aviso de zonas cercanas', 'm', 'entero', 50, 2000, 'Captura de zonas', 'Zonas a menos de esta distancia: sugerir radio de 120–150 m.'],
        'sesion_offline_horas' => [48, 'Sesión sin red del celular', 'h', 'entero', 1, 720, 'Celular', 'Cuánto dura el token del dispositivo sin volver a entrar con red.'],
        'teselas_limite' => [3000, 'Límite de teselas a descargar', 'teselas', 'entero', 100, 20000, 'Celular', 'Máximo de teselas satelitales que el celular descarga para trabajar sin red.'],
        'teselas_zoom_min' => [10, 'Zoom mínimo a descargar', '', 'entero', 6, 16, 'Celular', 'Nivel de detalle mínimo de la descarga del mapa.'],
        'teselas_zoom_max' => [16, 'Zoom máximo a descargar', '', 'entero', 10, 18, 'Celular', 'Nivel de detalle máximo de la descarga del mapa.'],
        'pantalla_jornada' => [1, 'Pantalla encendida durante la jornada', '1 = sí', 'entero', 0, 1, 'Celular', 'El navegador solo lee el GPS con la app abierta y la pantalla encendida: con 1 la pantalla no se apaga mientras la jornada esté abierta (recomendado; llevar cargador).'],
        'rastro_distancia_m' => [150, 'Distancia mínima entre puntos del rastro', 'm', 'entero', 10, 2000, 'GPS y geocercas', 'Además del tiempo, se guarda un punto del rastro cada vez que la lancha avanza esta distancia.'],
        'encuadre_lat' => [2.94, 'Encuadre inicial · latitud', '°', 'decimal', -5, 13, 'Mapa', 'Centro con el que abre el mapa si aún no hay contorno ni zonas.'],
        'encuadre_lng' => [-76.70, 'Encuadre inicial · longitud', '°', 'decimal', -82, -66, 'Mapa', 'Centro con el que abre el mapa si aún no hay contorno ni zonas.'],
        'encuadre_zoom' => [12, 'Encuadre inicial · zoom', '', 'entero', 6, 18, 'Mapa', 'Nivel de acercamiento inicial.'],
        'encuadre_radio_km' => [40, 'Radio de validación de coordenadas', 'km', 'decimal', 5, 200, 'Mapa', 'Al importar, las coordenadas deben quedar a menos de esta distancia del encuadre o dentro del contorno (con tolerancia).'],
    ],
];

<?php

/*
|--------------------------------------------------------------------------
| EcoGestion · Números y unidades de medida
|--------------------------------------------------------------------------
| Un solo lugar dice QUÉ mide cada campo y EN QUÉ UNIDAD se guarda.
| Con esto, en toda la plataforma:
|   - Los formularios muestran puntos de mil mientras se escribe (1.250.000,5) y,
|     si el campo tiene opciones, un selector de unidad (kg / t, cm / m, gal / l…).
|     Lo que se escribe en otra unidad se CONVIERTE a la unidad base antes de guardar,
|     así la base de datos, los reportes y los indicadores siempre comparan lo mismo.
|   - Las tablas, las fichas, el Excel y el PDF muestran el número con su unidad.
|
| Cómo agregar un campo:  'PREF_COLUMNA' => ['masa', 'kg']                (solo muestra «kg»)
|                         'PREF_COLUMNA' => ['masa', 'kg', ['kg', 't']]   (con selector)
|                         'PREF_COLUMNA' => ['masa', 'kg', ['kg', 't'], 'decimales' => 0]
| Campos de conteo sin conversión:  ['conteo', 'bultos']
| En una vista también se puede marcar el campo:  data-medida="masa:kg:g,kg,t"
*/

return [

    // Formato colombiano: punto para miles y coma para decimales.
    'miles' => '.',
    'decimal' => ',',

    /*
    | Magnitudes y sus unidades. «factor» convierte a la primera unidad de la lista
    | (la de referencia): valor_en_referencia = (valor - desfase) × factor.
    */
    'magnitudes' => [
        'longitud' => [
            'nombre' => 'Longitud',
            'unidades' => [
                'm' => ['nombre' => 'metros', 'factor' => 1],
                'mm' => ['nombre' => 'milímetros', 'factor' => 0.001],
                'cm' => ['nombre' => 'centímetros', 'factor' => 0.01],
                'km' => ['nombre' => 'kilómetros', 'factor' => 1000],
                'in' => ['nombre' => 'pulgadas', 'factor' => 0.0254],
                'mi' => ['nombre' => 'millas', 'factor' => 1609.344],
            ],
        ],
        'masa' => [
            'nombre' => 'Peso',
            'unidades' => [
                'kg' => ['nombre' => 'kilogramos', 'factor' => 1],
                'g' => ['nombre' => 'gramos', 'factor' => 0.001],
                't' => ['nombre' => 'toneladas', 'factor' => 1000],
                'lb' => ['nombre' => 'libras', 'factor' => 0.45359237],
                '@' => ['nombre' => 'arrobas', 'factor' => 12.5],
            ],
        ],
        'volumen' => [
            'nombre' => 'Volumen',
            'unidades' => [
                'l' => ['nombre' => 'litros', 'factor' => 1],
                'ml' => ['nombre' => 'mililitros', 'factor' => 0.001],
                'gal' => ['nombre' => 'galones', 'factor' => 3.785411784],
                'm³' => ['nombre' => 'metros cúbicos', 'factor' => 1000],
            ],
        ],
        'area' => [
            'nombre' => 'Área',
            'unidades' => [
                'm²' => ['nombre' => 'metros cuadrados', 'factor' => 1],
                'ha' => ['nombre' => 'hectáreas', 'factor' => 10000],
                'fan' => ['nombre' => 'fanegadas', 'factor' => 6400],
            ],
        ],
        'temperatura' => [
            'nombre' => 'Temperatura',
            'unidades' => [
                '°C' => ['nombre' => 'grados Celsius', 'factor' => 1],
                '°F' => ['nombre' => 'grados Fahrenheit', 'factor' => 5 / 9, 'desfase' => 32],
            ],
        ],
        'tiempo' => [
            'nombre' => 'Tiempo',
            'unidades' => [
                'h' => ['nombre' => 'horas', 'factor' => 1],
                'min' => ['nombre' => 'minutos', 'factor' => 1 / 60],
                'd' => ['nombre' => 'días', 'factor' => 24],
            ],
        ],
        'memoria' => [
            'nombre' => 'Capacidad',
            'unidades' => [
                'GB' => ['nombre' => 'gigabytes', 'factor' => 1],
                'MB' => ['nombre' => 'megabytes', 'factor' => 1 / 1024],
                'TB' => ['nombre' => 'terabytes', 'factor' => 1024],
            ],
        ],
        // Pesos colombianos: el signo va antes del número.
        'dinero' => [
            'nombre' => 'Valor',
            'unidades' => [
                '$' => ['nombre' => 'pesos', 'factor' => 1, 'antes' => true],
            ],
        ],
        'porcentaje' => [
            'nombre' => 'Porcentaje',
            'unidades' => ['%' => ['nombre' => 'por ciento', 'factor' => 1]],
        ],
    ],

    /*
    | Campo => [magnitud, unidad en que se guarda, opciones para escribir, 'decimales' => n].
    | La magnitud «conteo» no convierte: solo muestra la palabra (bultos, personas…).
    */
    'campos' => [
        // Peso
        'ACFI_PESO' => ['masa', 'kg', ['kg', 't', 'lb'], 'decimales' => 0],
        'CARG_PESO_REAL_KG' => ['masa', 'kg', ['g', 'kg', 't']],
        'LOTE_PESO_REAL_KG' => ['masa', 'kg', ['g', 'kg', 't']],

        // Medidas de los activos (se guardan en centímetros)
        'ACFI_ALTO' => ['longitud', 'cm', ['mm', 'cm', 'm'], 'decimales' => 1],
        'ACFI_ANCHO' => ['longitud', 'cm', ['mm', 'cm', 'm'], 'decimales' => 1],
        'ACFI_LARGO' => ['longitud', 'cm', ['mm', 'cm', 'm'], 'decimales' => 1],

        // Kilometraje
        'TANQ_KMACTUAL' => ['longitud', 'km', ['km', 'mi']],
        'TANQ_KMANTERIOR' => ['longitud', 'km', ['km', 'mi']],
        'PREO_KMINICIAL' => ['longitud', 'km', ['km', 'mi']],
        'PREO_KMFINAL' => ['longitud', 'km', ['km', 'mi']],
        'PREO_KMRECORRIDO' => ['longitud', 'km', ['km', 'mi']],

        // Combustible
        'TANQ_GALONES' => ['volumen', 'gal', ['gal', 'l']],
        'TANQ_GALONESPROMEDIO' => ['volumen', 'gal', ['gal', 'l']],

        // Temperatura (cadena de frío)
        'MTEM_TEMPERATURA' => ['temperatura', '°C', ['°C', '°F']],
        'PETE_TEMP_OBJETIVO' => ['temperatura', '°C', ['°C', '°F']],
        'PROD_TEMPERATURA_OBJETIVO' => ['temperatura', '°C', ['°C', '°F']],

        // Tiempo
        'CASI_HORASTRABAJADAS' => ['tiempo', 'h', ['h', 'min']],
        'CASI_HORASEXTRAS' => ['tiempo', 'h', ['h', 'min']],
        'TATE_UNIDADES' => ['tiempo', 'h'],
        'CPAU_MINUTOS' => ['tiempo', 'min', ['min', 'h']],
        'TIFL_METRICA_ACTUAL' => ['tiempo', 'h'],
        'TICA_HORASRESPUESTA' => ['tiempo', 'h', ['h', 'd']],
        'TICA_HORASSOLUCION' => ['tiempo', 'h', ['h', 'd']],
        'ACFI_VIDAUTIL' => ['conteo', 'meses'],
        'TRFA_ANSDIAS' => ['conteo', 'días'],

        // Tecnología
        'INES_RAMGB' => ['memoria', 'GB', ['GB', 'TB']],

        // Conteos (sin conversión)
        'TIFL_PERSONAS' => ['conteo', 'personas'],
        'TIFL_SEMOVIENTES' => ['conteo', 'animales'],
        'TIFL_MOTOS' => ['conteo', 'motos'],
        'TIFL_REMESAS' => ['conteo', 'bultos'],
        'TIFL_AGRICOLAS' => ['conteo', 'bultos'],
        'TIFL_CONSTRUCCION' => ['conteo', 'bultos'],
        'PREO_CANTIDADOCUPANTES' => ['conteo', 'personas'],

        // Porcentajes
        'PREO_PORCENTAJEOCUPACION' => ['porcentaje', '%'],
        'TISE_PROGRESO' => ['porcentaje', '%'],
    ],

    /*
    | Reglas por nombre para los campos que no están en la lista de arriba (se revisan en orden).
    | null en la unidad = solo puntos de mil, sin unidad (cantidades de productos distintos).
    */
    'patrones' => [
        '/(_VALOR|VALOR_|_PRECIO|PRECIO_|VALORTOTAL|VALORIVA|_SUMVALOR|_COSTO$)/' => ['dinero', '$'],
        '/_PESO(_REAL)?(_KG)?$/' => ['masa', 'kg', ['g', 'kg', 't']],
        '/_KM[A-Z]*$/' => ['longitud', 'km', ['km', 'mi']],
        '/GALONES/' => ['volumen', 'gal', ['gal', 'l']],
        '/(_TEMP_|TEMPERATURA)/' => ['temperatura', '°C', ['°C', '°F']],
        '/BULTOS/' => ['conteo', 'bultos'],
        '/HORAS/' => ['tiempo', 'h', ['h', 'min']],
        '/_MINUTOS$/' => ['tiempo', 'min', ['min', 'h']],
        '/(PORCENTAJE|_PCT$)/' => ['porcentaje', '%'],
        '/(CANTIDAD|_SUM$|_TOTAL$|_COUNT|PROMEDIO|RENDIMIENTO|METRICA|STOCK)/' => [null, null],
    ],

    /*
    | Números que NO llevan puntos de mil: códigos, documentos, años, consecutivos.
    */
    'sin_miles' => '/(_ID$|_CODIGO$|CODIGO_|_NIT$|CEDULA|IDENTIFICACION|_ANO$|_ANIO$|_YEAR$|_ORDER$|_ORDEN$|_NUMERO$|_PARENT$|RESPONSABLE$|ASIGNADO$|_TEMPLATE|_LENGTH$|_TELEFONO|_CELULAR|_PLACA|_DOCUMENTO$)/',
];

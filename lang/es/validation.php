<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | The following language lines contain the default error messages used by
    | the validator class. Some of these rules have multiple versions such
    | such as the size rules. Feel free to tweak each of these messages.
    |
    */

    'accepted' => 'Debe ser aceptado.',
    'accepted_if' => 'El campo :attribute solo es aceptado si :other es igual a :value.',
    'active_url' => 'No es una URL válida.',
    'after' => 'Debe ser una fecha posterior a :date.',
    'after_or_equal' => 'Debe ser una fecha posterior o igual a :date.',
    'alpha' => 'Solo debe contener letras.',
    'alpha_dash' => 'Solo debe contener letras, números y guiones.',
    'alpha_num' => 'Solo debe contener letras y números.',
    'array' => 'Debe ser un conjunto.',
    'ascii' => 'Solo debe contener símbolos y caracteres alfanuméricos de un solo byte.',
    'before' => 'Debe ser una fecha anterior a :date.',
    'before_or_equal' => 'debe ser una fecha anterior o igual a :date.',
    'between' => [
        'array' => 'Debe tener entre :min - :max ítems.',
        'file' => 'Debe pesar entre :min - :max kilobytes.',
        'numeric' => 'Debe estar entre :min - :max.',
        'string' => 'Debe tener entre :min - :max caracteres.',
    ],
    'boolean' => 'Debe tener un valor verdadero o falso.',
    'can' => 'Contiene un valor no autorizado.',
    'confirmed' => 'La confirmación no coincide.',
    'current_password' => 'La contraseña es incorrecta.',
    'date' => 'No es una fecha válida.',
    'date_equals' => 'Debe ser una fecha igual a :date.',
    'date_format' => 'No corresponde al formato :format.',
    'decimal' => 'Debe tener :decimales decimales.',
    'declined' => 'Debe ser rechazado.',
    'declined_if' => 'Debe rechazarse cuando :other es :value.',
    'different' => ':attribute y :other deben ser diferentes.',
    'digits' => 'Debe tener :digits dígitos.',
    'digits_between' => 'Debe tener entre :min y :max dígitos.',
    'dimensions' => 'Las dimensiones de la imagen :attribute no son validas.',
    'distinct' => 'contiene un valor duplicado.',
    'doesnt_end_with' => 'No debe terminar con uno de los siguientes: :values.',
    'doesnt_start_with' => 'No debe comenzar con uno de los siguientes: :values.',
    'email' => 'No es un correo válido',
    'ends_with' => 'Debe finalizar con uno de los siguientes: :values.',
    'enum' => 'El valor seleccionado es inválido.',
    'exists' => ':attribute es inválido.',
    'extensions' => 'Debe tener una de las siguientes extensiones: :values.',
    'file' => 'Debe ser un archivo.',
    'filled' => 'Es obligatorio.',
    'gt' => [
        'array' => 'Debe tener más de :value elementos.',
        'file' => 'Debe ser mayor a :value kilobytes.',
        'numeric' => 'Debe ser mayor a :value.',
        'string' => 'Debe tener más de :value caracteres.',
    ],
    'gte' => [
        'array' => 'Debe tener :value elementos o más.',
        'file' => 'Debe ser mayor o igual a :value kilobytes.',
        'numeric' => 'Debe ser mayor o igual a :value.',
        'string' => 'Debe tener :value caracteres o más.',
    ],
    'hex_color' => 'Debe ser un color hexadecimal válido.',
    'image' => 'Debe ser una imagen.',
    'in' => 'Es inválido.',
    'in_array' => 'No existe en :other.',
    'integer' => 'Debe ser un número entero.',
    'ip' => 'Debe ser una dirección IP válida.',
    'ipv4' => 'Debe ser una dirección IPv4 válida.',
    'ipv6' => 'Debe ser una dirección IPv6 válida.',
    'json' => 'Debe tener una cadena JSON válida.',
    'lowercase' => 'Debe estar en minúsculas.',
    'lt' => [
        'array' => 'Debe tener menos de :value elementos.',
        'file' => 'Debe ser menor a :value kilobytes.',
        'numeric' => 'Debe ser menor a :value.',
        'string' => 'Debe tener menos de :value caracteres.',
    ],
    'lte' => [
        'array' => 'No debe tener más de :value elementos.',
        'file' => 'Debe ser menor o igual a :value kilobytes.',
        'numeric' => 'Debe ser menor o igual a :value.',
        'string' => 'Debe ser menor o igual a :value caracteres.',
    ],
    'mac_address' => 'Debe ser una dirección MAC válida.',
    'max' => [
        'array' => 'No debe tener más de :max elementos.',
        'file' => 'No debe ser mayor que :max kilobytes.',
        'numeric' => 'No debe ser mayor a :max.',
        'string' => 'No debe ser mayor que :max caracteres.',
    ],
    'max_digits' => 'No debe tener más de :max dígitos.',
    'mimes' => 'Debe ser un archivo con formato: :values.',
    'mimetypes' => 'Debe ser un archivo del tipo: :values.',
    'min' => [
        'numeric' => 'No debe ser menor que :min.',
        'file' => 'Tamaño debe ser de al menos :min kilobytes.',
        'string' => 'Debe contener al menos :min caracteres.',
        'array' => 'Debe tener al menos :min elementos.',
    ],
    'min_digits' => 'Debe tener al menos :min dígitos.',
    'missing' => 'Debe faltar.',
    'missing_if' => 'Debe faltar cuando :other es :value.',
    'missing_unless' => 'Debe faltar a menos que :other sea :value.',
    'missing_with' => 'Debe faltar cuando :values está presente.',
    'missing_with_all' => 'Debe faltar cuando :values están presentes.',
    'multiple_of' => 'Debe ser un múltiplo de :value.',
    'not_in' => 'Es inválido.',
    'not_regex' => 'El formato es inválido.',
    'numeric' => 'Debe ser numérico.',
    'password' => [
        'letters' => 'Debe contener al menos una letra.',
        'mixed' => 'Debe contener al menos una letra mayúscula y una minúscula.',
        'numbers' => 'Debe contener al menos un número.',
        'symbols' => 'Debe contener al menos un símbolo.',
        'uncompromised' => 'La contraseña ha aparecido en una filtración de datos. Por favor, elige un contraseña diferente.',
    ],
    'present' => 'Debe estar presente.',
    'present_if' => 'Debe estar presente cuando :other es :value.',
    'present_unless' => 'Debe estar presente a menos que :other sea :value.',
    'present_with' => 'Debe estar presente cuando :values está presente.',
    'present_with_all' => 'Debe estar presente cuando :values están presentes.',
    'prohibited' => 'Está prohibido.',
    'prohibited_if' => 'Está prohibido cuando :other es :value.',
    'prohibited_unless' => 'Está prohibido a menos que :other esté en :values.',
    'prohibits' => 'El campo :attribute prohíbe que :other esté presente.',
    'regex' => 'El formato es inválido.',
    'required' => 'Es obligatorio.',
    'required_array_keys' => 'Debe contener entradas para: :values.',
    'required_if' => 'Es obligatorio cuando :other es :value.',
    'required_if_accepted' => 'Es requerido cuando :other es aceptado.',
    'required_unless' => 'Es obligatorio a menos que :other esté en :values.',
    'required_with' => 'Es obligatorio cuando :values está presente.',
    'required_with_all' => 'Es obligatorio cuando :values está presente.',
    'required_without' => 'Es obligatorio cuando :values no está presente.',
    'required_without_all' => 'Es obligatorio cuando ninguno de :values estén presentes.',
    'same' => ':attribute y :other deben coincidir.',
    'size' => [
        'array' => 'Debe contener :size elementos.',
        'file' => 'El tamaño debe ser :size kilobytes.',
        'numeric' => 'El tamaño debe ser :size.',
        'string' => 'Debe contener :size caracteres.',
    ],
    'starts_with' => 'Debe comenzar con uno de los siguientes valores: :values.',
    'string' => 'Debe ser una cadena de caracteres.',
    'timezone' => 'Debe ser una zona válida.',
    'unique' => 'Ya ha sido registrado.',
    'uploaded' => 'Error al cargar el archivo.',
    'uppercase' => 'Debe estar en mayúsculas.',
    'url' => 'El formato es inválido.',
    'ulid' => 'Debe ser un ULID válido.',
    'uuid' => 'Debe ser un UUID válido.',

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Language Lines
    |--------------------------------------------------------------------------
    |
    | Here you may specify custom validation messages for attributes using the
    | convention "attribute.rule" to name the lines. This makes it quick to
    | specify a specific custom language line for a given attribute rule.
    |
    */
    'overlapping' => 'Se traslapa con otros registros ó el número de días no es coherente con las fechas ó la distribución de días para empresa y entidad no corresponden',
    'greater_than_field' => 'El valor del campo debe ser superior al otro valor númerico',

    'custom' => [
        'attribute-name' => [
            'rule-name' => 'custom-message',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Custom Validation Attributes
    |--------------------------------------------------------------------------
    |
    | The following language lines are used to swap attribute place-holders
    | with something more reader friendly such as E-Mail Address instead
    | of "email". This simply helps us make messages a little cleaner.
    |
    */

    'attributes' => [
        'name' => 'nombre',
        'username' => 'usuario',
        'email' => 'correo electrónico',
        'first_name' => 'nombre',
        'last_name' => 'apellidos',
        'password' => 'contraseña',
        'password_confirmation' => 'confirmación de la contraseña',
        'city' => 'ciudad',
        'country' => 'país',
        'address' => 'dirección',
        'phone' => 'teléfono',
        'mobile' => 'móvil',
        'age' => 'edad',
        'sex' => 'sexo',
        'gender' => 'género',
        'year' => 'año',
        'month' => 'mes',
        'day' => 'día',
        'hour' => 'hora',
        'minute' => 'minuto',
        'second' => 'segundo',
        'title' => 'título',
        'body' => 'contenido',
        'description' => 'descripción',
        'excerpt' => 'extracto',
        'date' => 'fecha',
        'time' => 'hora',
        'subject' => 'asunto',
        'message' => 'mensaje',

        'rol' => 'rol',
        'ROLE_id' => 'ID rol',
        'ROLE_rol' => 'Identificador interno',
        'ROLE_descripcion' => 'Descripción',

        'PAIS_ID' => 'ID país',
        'PAIS_CODIGO' => 'Código país',
        'PAIS_NOMBRE' => 'Nombre país',
        'DEPA_ID' => 'ID departamento',
        'DEPA_CODIGO' => 'Código departamento',
        'DEPA_NOMBRE' => 'Nombre departamento',

        'CIUD_CODIGO' => 'Código ciudad',
        'CIUD_NOMBRE' => 'Nombre ciudad',

        'GERE_DESCRIPCION' => 'Descripción',
        'GERE_OBSERVACIONES' => 'Observaciones',

        'CARG_DESCRIPCION' => 'Descripción',
        'CARG_OBSERVACIONES' => 'Observaciones',

        'PROC_DESCRIPCION' => 'Descripción',
        'PROC_OBSERVACIONES' => 'Observaciones',

        'PROS_CEDULA' => 'Cédula',

        'EMPL_ID' => 'Empleador',
        'CARG_ID' => 'Cargo',
        'GERE_ID' => 'Gerencia',
        'CECO_ID' => 'Centro de costo',
        'GRUP_ID' => 'Grupo de Empleado',
        'JEFE_ID' => 'Jefe Inmediato',
        'TURN_ID' => 'Turno',

        '0' => ' ',

        'DOCU_ID' => 'Documento',
        'ORTR_ID' => 'Órden de Trabajo',
        'TISU_FECHADESDE' => 'Fecha inicial del T.S',
        'ACTR_FECHADESDE' => 'Fecha inicial de traslado',

        'CLIE_ID' => 'Cliente',
        'UNME_ID' => 'Unidad de Medida',
        'UNNE_ID' => 'Unidad de Negocio',
        'ACFI_ID' => 'Activo Fijo',
        'ORSE_ID' => 'Orden de Servicio',
        'RECU_ID' => 'Recurso',
        'SERV_ID' => 'Servicio',
        'TERC_ID' => 'Tercero',
        'PROV_ID' => 'Proveedor',
        'ZONA_ID' => 'Zona',
        'ORSE_FECHASOLICITUD' => 'Fecha solicitud',
        'APUN_FECHA' => 'Fecha',
        'APUN_FECHADESDE' => 'Hora Inicial',
        'APUN_FECHAHASTA' => 'Hora Final',
        'APUN_CANTIDAD' => 'Cantidad',
        'TARI_ID' => 'Tarifa',
        'ORRE_ID' => 'Recurso',
        'APUN_METRICAANTERIOR' => 'Métrica anterior',
        'APUN_METRICAACTUAL' => 'Métrica actual',
        'APUN_ESPROVEEDOR' => '"Es Proveedor"',
        'PFLO_FECHADESDE' => 'Fecha inicio',
        'PFLO_FECHAHASTA' => 'Fecha final',

        'TRSE_FECHA_CARGUE' => 'Fecha cargue',
        'TRSE_RUTA' => 'Ruta',
        'TRSE_ANDEN' => 'Andén',
        'TRSE_FECHA_INICIO' => 'Fecha ingreso',
        'TRSE_FECHA_FIN' => 'Fecha salida',

        'TATE_TIPOJORNADA' => 'Jornada',
        'TATG_ID' => 'Grupo',
        'TATE_UNIDADES' => 'Unidades',

        'TRFA_ID' => 'Trámite Fase',
        'TRCA_LABEL' => 'Label',

        'CLCO_ID' => 'Contrato',
        'ORRE_FECHAELIMINADO' => 'Fecha eliminado',

        'SALI_CANTIDAD' => 'Cantidad',
        'PROD_ID' => 'Producto',
        'TADO_ID' => 'Talla',
        'BODE_ID' => 'Bodega',
        'VEHI_PLACA' => 'Placa de vehículo',
    ],

];

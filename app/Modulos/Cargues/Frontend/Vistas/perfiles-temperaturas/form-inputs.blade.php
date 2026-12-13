<div class='col-xs-12 col-xs-offset-0'>

    @php
        // $perfiltemperatura solo existe en modo EDITAR (create.blade.php no
        // lo pasa a esta vista). optional() evita el error fatal de PHP
        // "Attempt to read property on null" en modo CREAR.
        $perfiltemperatura = $perfiltemperatura ?? null;

        $plantaSeleccionadaPerfil = old('PLNT_ID', optional($perfiltemperatura)->PLNT_ID);

        // Las líneas (Fecha/Producto/Lote/Muestras) se muestran igual en
        // CREAR y en EDITAR: una tabla con botón "Agregar fila" / "Eliminar
        // fila". Si se está reintentando después de un error de validación
        // se listan las filas EXACTAMENTE como se enviaron (old('FILAS'));
        // si no, en EDITAR se listan las líneas que el perfil ya tiene
        // guardadas, y en CREAR se empieza con 1 fila vacía.
        $datosFilasEnviados = old('FILAS');

        if (! is_null($datosFilasEnviados)) {
            $filasAntiguasPerfil = collect($datosFilasEnviados)
                ->mapWithKeys(fn ($valores, $indice) => [$indice => null])
                ->toArray();
        } elseif ($perfiltemperatura) {
            $filasAntiguasPerfil = $perfiltemperatura->detalles
                ->values()
                ->mapWithKeys(fn ($detalle, $indice) => [$indice + 1 => $detalle])
                ->all();

            if (empty($filasAntiguasPerfil)) {
                $filasAntiguasPerfil = [1 => null];
            }
        } else {
            $filasAntiguasPerfil = [1 => null];
        }

        $proximoIndiceFilaPerfil = ! empty($filasAntiguasPerfil)
            ? (max(array_keys($filasAntiguasPerfil)) + 1)
            : 2;
    @endphp

    {{--
        ===============================================================
        FORMATO SANIMAX CORP-CAL-FOR-022
        REGISTRO DE CONTROL DE TEMPERATURA PRODUCTO TERMINADO
        ==============================================================

        Planta, Bodega y Descripción se escriben UNA SOLA VEZ (arriba) y
        aplican a todas las líneas de este mismo Perfil de Temperatura,
        igual que en la hoja de papel. Cada línea (Fecha/Producto/Lote)
        queda dentro del mismo registro: no se crean registros
        separados por cada producto/lote que se agregue.

        - Se empieza con 1 fila y se pueden ir agregando más con el
          botón "Agregar fila" (hasta $maxFilasCrear), tanto al crear
          como al editar. Las filas que se dejen vacías simplemente se
          ignoran. Si se elimina una línea que ya existía (con el botón
          "x") y se guarda, esa línea se borra del perfil.
        - También se pueden agregar varias filas de una sola vez con el
          botón "Importar Excel": se descarga una plantilla, se llena
          con los datos (sin el Promedio, que se calcula solo) y se
          sube aquí mismo. El archivo se lee en el navegador y solo
          agrega filas a esta misma tabla (no crea nada en la base de
          datos todavía); hay que darle clic a "Guardar" al final igual
          que si las filas se hubieran escrito a mano.
    --}}

    @if ($errors->any())
        <div class="alert alert-danger">
            <strong>Revise lo siguiente antes de guardar:</strong>
            <ul style="margin-bottom:0;">
                @foreach ($errors->all() as $errorMsg)
                    <li>{{ $errorMsg }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <x-forms.input
            type="select" column="12 col-md-6"
            name="PLNT_ID" label="Planta"
            :data="$arrPlantas" required
        />

        <x-forms.input
            type="text" column="12 col-md-6"
            name="PETE_BODEGA" label="Bodega"
            maxlength="150"
        />
    </div>

    <div class="col-xs-12" style="margin-top: 10px;">
        <h5><strong>Registro de Temperatura</strong>
            <small class="text-muted">
                (igual a la tabla del formato CORP-CAL-FOR-022)
                — agregue las filas que necesite
            </small>
        </h5>

        <div class="table-responsive">
            <table class="table table-bordered" style="background:#fff; font-size:15px;">
                <thead>
                    <tr class="text-center">
                        <th style="min-width:150px;">Fecha</th>
                        <th style="min-width:120px;">Hora<br>(Militar)</th>
                        <th style="min-width:220px;">Producto</th>
                        <th style="min-width:190px;">Lote</th>
                        <th style="min-width:95px;">No.<br>Muestras</th>
                        <th style="min-width:95px;">T°<br>Ambiente</th>
                        <th style="min-width:90px;">T1</th>
                        <th style="min-width:90px;">T2</th>
                        <th style="min-width:90px;">T3</th>
                        <th style="min-width:90px;">T4</th>
                        <th style="min-width:90px;">T5</th>
                        <th style="min-width:90px;">T6</th>
                        <th style="min-width:90px;">T7</th>
                        <th style="min-width:90px;">T8</th>
                        <th style="min-width:90px;">T9</th>
                        <th style="min-width:90px;">T10</th>
                        <th style="min-width:95px;">Promedio</th>
                        <th style="min-width:250px;">Responsable toma<br>temperaturas</th>
                        <th style="min-width:60px;"></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($filasAntiguasPerfil as $filaActual => $detalleFila)
                        @include('cargues::perfiles-temperaturas._fila-crear', ['fila' => $filaActual, 'detalle' => $detalleFila])
                    @endforeach
                </tbody>
            </table>
        </div>

        {{-- Plantilla oculta: el botón "Agregar fila" clona esto y
             reemplaza __INDEX__ por el siguiente número de fila. --}}
        <template id="plantilla-fila-perfil-crear">
            @include('cargues::perfiles-temperaturas._fila-crear', ['fila' => '__INDEX__', 'detalle' => null])
        </template>

        <div style="margin-top:10px;">
            <button type="button" class="btn btn-default btn-sm" id="btn-agregar-fila-perfil">
                <i class="fas fa-plus"></i> Agregar fila
            </button>

            <button type="button" class="btn btn-success btn-sm" data-toggle="modal"
                data-target="#modalImportarExcelPerfil"
                data-tooltip="tooltip" title="Importar varias filas desde un Excel">
                <i class="fas fa-file-excel"></i> Importar Excel
            </button>
        </div>

        <datalist id="dl-lotes-perfil">
            @foreach ($arrLotes as $idLoteDatalist => $etiquetaLoteDatalist)
                <option value="{{ $etiquetaLoteDatalist }}"></option>
            @endforeach
        </datalist>

        <datalist id="dl-perfiltemp-responsables">
            {{-- Se repuebla también por JS (perfilPoblarResponsables) cada
                 vez que cambia la Planta. Esto solo precarga la planta ya
                 seleccionada al editar/al reintentar guardar. --}}
            @if ($plantaSeleccionadaPerfil && isset($auxiliaresPorPlanta[$plantaSeleccionadaPerfil]))
                @foreach ($auxiliaresPorPlanta[$plantaSeleccionadaPerfil] as $idAux => $nombreAux)
                    <option value="{{ $nombreAux }}"></option>
                @endforeach
            @endif
        </datalist>
    </div>

    <x-forms.input
        type="textarea" column="12 col-md-12"
        name="PETE_DESCRIPCION" label="Descripción / Observaciones"
        maxlength="300"
    />

    <!-- Botones -->
    @include('nucleo.ui.forms.buttons', [
        'url' => str_replace('.', '/', $route)
    ])

</div>

{{--
    =====================================================================
    MODAL: Importar filas de Registro de Temperatura desde un Excel
    =====================================================================
    Es independiente del widget genérico "widgets.modals.modal-import"
    porque ese widget envía cada fila al servidor una por una (una fila
    = un registro de un solo modelo). Aquí una fila del Excel solo debe
    llenar una fila de ESTA tabla (en el navegador); el registro
    completo (cabecera + todas las filas) se sigue guardando con el
    botón "Guardar" de siempre, sin tocar el controlador.
--}}
@push('modals')
    <div class="modal fade" id="modalImportarExcelPerfil" role="dialog" tabindex="-1" data-backdrop="static">
        <div class="modal-dialog">
            <div class="modal-content panel-success">

                <div class="modal-header panel-heading" style="border-top-left-radius: inherit; border-top-right-radius: inherit;">

                    <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>

                    <span class="pull-right" style="padding-right: 10px;">
                        <a class="btn btn-info btn-xs" role="button"
                            href="{{ route('gestion-operativa.control-cargues.perfiles-temperaturas.plantilla-excel') }}">
                            <i class="fas fa-download" aria-hidden="true"></i> Descargar plantilla
                        </a>
                    </span>

                    <h4 class="modal-title">Importar Registro de Temperatura desde Excel</h4>
                </div>

                <div class="modal-body">

                    <p class="text-muted" style="margin-bottom:10px;">
                        Descargue la plantilla, llénela con Fecha, Hora, Producto, Lote,
                        No. Muestras, T Ambiente, T1 a T10 y Responsable (el Promedio
                        no se llena, se calcula solo) y súbala aquí. Las filas se
                        agregan a la tabla de arriba; recuerde dar clic en
                        <strong>Guardar</strong> al final para que queden guardadas.
                    </p>

                    <div class="row forms">
                        <x-forms.input type="file"
                            name="archivoImportarPerfil" label="Archivo"
                            accept=".xls*"
                        />
                    </div>

                    <ul id="resultadosCargaPerfil" class="list-group"
                        style="max-height: 150px; overflow-y: auto; margin-top: 10px; text-align: left;">
                    </ul>

                </div>

                <div class="modal-footer">

                    <button type="button" class="btn btn-default" data-dismiss="modal" id="cancelLoadPerfil">
                        <i class="fa fa-times" aria-hidden="true"></i> Cancelar
                    </button>

                    <button type="button" class="btn btn-success" id="btn-cargar-excel-perfil">
                        <i class="fa fa-save" aria-hidden="true"></i> Cargar
                    </button>

                </div>
            </div>
        </div>
    </div>
@endpush

@push('scripts')
{{-- Librería para manejo de Excel (misma que usa el importador genérico) --}}
<script src="{{ asset('assets/scripts/js-xlsx/shim.min.js?v=20250112') }}"></script>
<script src="{{ asset('assets/scripts/js-xlsx/xlsx.core.min.js?v=20250112') }}"></script>
<script>
$(function () {

    /*
     * ==========================================================
     * DATOS EMBEBIDOS PARA QUE TODO ESTO FUNCIONE SIN INTERNET
     * ==========================================================
     */

    const perfilAuxiliaresPorPlanta = @json($auxiliaresPorPlanta ?? []);
    const perfilArrProductos = @json($arrProductos ?? []);


    /*
     * ==========================================================
     * AGREGAR / ELIMINAR FILAS (modo Crear y modo Editar)
     * ==========================================================
     * En vez de mostrar de una vez todas las filas, se empieza con 1
     * (o con las que ya tenga el perfil, al editar) y el usuario agrega
     * las que necesite con el botón "Agregar fila" (hasta el máximo).
     * La plantilla oculta trae __INDEX__ en los nombres de los campos,
     * que se reemplaza por el siguiente número de fila antes de
     * agregarla a la tabla.
     */

    let perfilProximoIndiceFila = {{ $proximoIndiceFilaPerfil ?? 2 }};
    const perfilMaxFilasCrear = {{ $maxFilasCrear ?? 30 }};

    function perfilTablaFilas() {
        return $('#btn-agregar-fila-perfil').closest('.col-xs-12').find('table');
    }

    $('#btn-agregar-fila-perfil').on('click', function () {
        const $tabla = perfilTablaFilas();
        const totalFilasActuales = $tabla.find('tbody tr').length;

        if (totalFilasActuales >= perfilMaxFilasCrear) {
            alert('Ya se alcanzó el máximo de ' + perfilMaxFilasCrear + ' filas.');
            return;
        }

        const plantilla = document.getElementById('plantilla-fila-perfil-crear');
        if (!plantilla) {
            return;
        }

        const filaHtml = plantilla.innerHTML.split('__INDEX__').join(perfilProximoIndiceFila);
        $tabla.find('tbody').append(filaHtml);

        perfilProximoIndiceFila++;
    });

    $(document).on('click', '.btn-eliminar-fila-perfil', function () {
        const $tbody = $(this).closest('tbody');

        if ($tbody.find('tr').length <= 1) {
            // Siempre debe quedar al menos 1 fila.
            return;
        }

        $(this).closest('tr').remove();
    });


    /*
     * ==========================================================
     * T1...T10 -> PROMEDIO (automático, por fila)
     * ==========================================================
     * Solo se calcula cuando las 10 muestras de esa fila tienen un
     * valor numérico (igual que en el formato en papel: se suman las
     * 10 y se dividen entre 10). El servidor vuelve a calcular este
     * mismo valor al guardar, este cálculo en pantalla es solo para
     * que el supervisor lo vea antes de guardar.
     */

    function perfilActualizarPromedioFila($fila) {
        let suma = 0;
        let completas = true;
        const $muestras = $fila.find('.fila-muestra');

        $muestras.each(function () {
            const valor = parseFloat($(this).val());
            if (isNaN(valor)) {
                completas = false;
                return false; // corta el .each
            }
            suma += valor;
        });

        $fila.find('.fila-promedio').val(
            (completas && $muestras.length) ? (suma / $muestras.length).toFixed(2) : ''
        );
    }

    $(document).on('input', '.fila-muestra', function () {
        perfilActualizarPromedioFila($(this).closest('tr'));
    });

    // Calcula el promedio inicial de cada fila que ya traiga datos
    // (modo Editar, o modo Crear reintentando después de un error).
    $('table tbody tr').each(function () {
        perfilActualizarPromedioFila($(this));
    });


    /*
     * ==========================================================
     * IMPORTAR EXCEL (cargue parametrizable de varias filas)
     * ==========================================================
     * Lee en el navegador el archivo .xlsx que suba el usuario
     * (misma plantilla descargable) y agrega una fila a la tabla de
     * arriba por cada fila del Excel, reutilizando la misma plantilla
     * oculta que usa "Agregar fila". No se manda nada al servidor
     * aquí: las filas quedan guardadas de verdad solo cuando el
     * usuario le da clic a "Guardar" en el formulario.
     */

    function perfilNormalizarTexto(valor) {
        return (valor === null || valor === undefined) ? '' : String(valor).trim();
    }

    function perfilTextoParaComparar(valor) {
        return perfilNormalizarTexto(valor).toUpperCase();
    }

    function perfilBuscarIdProducto(nombreProducto) {
        const nombreBuscado = perfilTextoParaComparar(nombreProducto);
        if (nombreBuscado === '') {
            return '';
        }

        for (const idProd in perfilArrProductos) {
            if (perfilTextoParaComparar(perfilArrProductos[idProd]) === nombreBuscado) {
                return idProd;
            }
        }
        return '';
    }

    // Admite "10:30", "10:30:00" o una fecha/hora completa (lo que
    // entrega SheetJS cuando Excel guardó la hora como celda de hora).
    function perfilNormalizarHora(valor) {
        const texto = perfilNormalizarTexto(valor);
        if (texto === '') {
            return '';
        }

        const coincide = texto.match(/(\d{1,2}):(\d{2})/);
        if (!coincide) {
            return '';
        }

        return coincide[1].padStart(2, '0') + ':' + coincide[2];
    }

    // Admite "AAAA-MM-DD" (lo que entrega SheetJS) o "DD/MM/AAAA".
    function perfilNormalizarFecha(valor) {
        const texto = perfilNormalizarTexto(valor);
        if (texto === '') {
            return '';
        }

        const coincideIso = texto.match(/^(\d{4})-(\d{2})-(\d{2})/);
        if (coincideIso) {
            return coincideIso[1] + '-' + coincideIso[2] + '-' + coincideIso[3];
        }

        const coincideDmy = texto.match(/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/);
        if (coincideDmy) {
            return coincideDmy[3] + '-' + coincideDmy[2].padStart(2, '0') + '-' + coincideDmy[1].padStart(2, '0');
        }

        return texto;
    }

    $('#btn-cargar-excel-perfil').on('click', function () {
        const inputArchivo = document.querySelector('input[name="archivoImportarPerfil"]');
        const archivo = (inputArchivo && inputArchivo.files) ? inputArchivo.files[0] : null;
        const $resultados = $('#resultadosCargaPerfil');
        $resultados.empty();

        if (!archivo) {
            $resultados.append('<li class="list-group-item list-group-item-danger">Seleccione un archivo primero.</li>');
            return;
        }

        const lector = new FileReader();

        lector.onload = function (evento) {
            let libro;

            try {
                const datos = new Uint8Array(evento.target.result);
                libro = XLSX.read(datos, {type: 'array'});
            } catch (error) {
                $resultados.append('<li class="list-group-item list-group-item-danger">El archivo no se pudo leer. Verifique que sea un Excel (.xlsx) válido.</li>');
                return;
            }

            const hoja = libro.Sheets[libro.SheetNames[0]];
            const filasExcel = XLSX.utils.sheet_to_json(hoja, {
                raw: false,
                dateNF: 'YYYY-MM-DD HH:mm:ss',
                defval: '',
            });

            if (!filasExcel.length) {
                $resultados.append('<li class="list-group-item list-group-item-warning">El archivo no tiene filas para importar.</li>');
                return;
            }

            const $tabla = perfilTablaFilas();
            const $tbody = $tabla.find('tbody');
            const plantilla = document.getElementById('plantilla-fila-perfil-crear');

            let agregadas = 0;
            let omitidasPorLimite = 0;
            const avisos = [];

            filasExcel.forEach(function (filaExcel, indiceExcel) {

                const numeroFilaExcel = indiceExcel + 2; // +1 por el header, +1 porque Excel empieza en 1

                const fecha = perfilNormalizarFecha(filaExcel['Fecha']);
                const hora = perfilNormalizarHora(filaExcel['Hora']);
                const nombreProducto = perfilNormalizarTexto(filaExcel['Producto']);
                const lote = perfilNormalizarTexto(filaExcel['Lote']);

                // Fila totalmente vacía (ej: la fila de ejemplo de la
                // plantilla, si no se borró) se ignora sin avisar.
                if (!fecha && !hora && !nombreProducto && !lote) {
                    return;
                }

                if (!plantilla || $tbody.find('tr').length >= perfilMaxFilasCrear) {
                    omitidasPorLimite++;
                    avisos.push(
                        'Fila ' + numeroFilaExcel + ' del Excel: no se agregó, ya se ' +
                        'alcanzó el máximo de ' + perfilMaxFilasCrear + ' filas.'
                    );
                    return;
                }

                const idProducto = perfilBuscarIdProducto(nombreProducto);
                if (nombreProducto && !idProducto) {
                    avisos.push(
                        'Fila ' + numeroFilaExcel + ' del Excel: el producto "' + nombreProducto +
                        '" no coincide con ninguno de la lista, quedó sin seleccionar.'
                    );
                }

                const filaHtml = plantilla.innerHTML.split('__INDEX__').join(perfilProximoIndiceFila);
                $tbody.append(filaHtml);

                const $nuevaFila = $tbody.find('tr:last');

                $nuevaFila.find('.fila-fecha').val(fecha);
                $nuevaFila.find('input[name$="[PTDE_HORA]"]').val(hora);
                $nuevaFila.find('.fila-producto').val(idProducto);
                $nuevaFila.find('.fila-lote').val(lote);
                $nuevaFila.find('input[name$="[PTDE_CANTIDAD_MUESTRAS]"]').val(perfilNormalizarTexto(filaExcel['No. Muestras']));
                $nuevaFila.find('input[name$="[PTDE_TEMP_AMBIENTE]"]').val(perfilNormalizarTexto(filaExcel['T Ambiente']));

                for (let i = 1; i <= 10; i++) {
                    $nuevaFila.find('input[name$="[MUESTRAS][' + i + ']"]').val(perfilNormalizarTexto(filaExcel['T' + i]));
                }

                $nuevaFila.find('.fila-responsable').val(perfilNormalizarTexto(filaExcel['Responsable']));

                perfilActualizarPromedioFila($nuevaFila);

                perfilProximoIndiceFila++;
                agregadas++;
            });

            const colorResumen = agregadas ? 'list-group-item-success' : 'list-group-item-warning';
            $resultados.append(
                '<li class="list-group-item ' + colorResumen + '">Se agregaron ' + agregadas +
                ' fila(s) a la tabla.' +
                (omitidasPorLimite ? (' ' + omitidasPorLimite + ' fila(s) no se agregaron por el límite de ' + perfilMaxFilasCrear + ' filas.') : '') +
                '</li>'
            );

            avisos.forEach(function (aviso) {
                $resultados.append('<li class="list-group-item list-group-item-warning">' + aviso + '</li>');
            });

            if (agregadas) {
                $resultados.append(
                    '<li class="list-group-item list-group-item-info">Revise las filas agregadas en la ' +
                    'tabla y recuerde dar clic en "Guardar" para que queden guardadas.</li>'
                );
            }

            inputArchivo.value = '';
        };

        lector.readAsArrayBuffer(archivo);
    });


    /*
     * ==========================================================
     * RESPONSABLE TOMA DE TEMPERATURA (sugerencias por planta)
     * ==========================================================
     * La Planta se escribe una sola vez arriba del formulario, así
     * que la lista de sugerencias es la misma para todas las filas.
     */

    function perfilPoblarResponsables(plantaId) {
        const datalist = document.getElementById('dl-perfiltemp-responsables');
        if (!datalist) return;

        datalist.innerHTML = '';

        const auxiliares = perfilAuxiliaresPorPlanta[plantaId] || {};
        Object.values(auxiliares).forEach(function (nombre) {
            const opcion = document.createElement('option');
            opcion.value = nombre;
            datalist.appendChild(opcion);
        });
    }

    $(document).on('change', 'select[name="PLNT_ID"]', function () {
        perfilPoblarResponsables($(this).val());
    });


    /*
     * ==========================================================
     * SINCRONIZACIÓN OFFLINE - PERFILES DE TEMPERATURA
     * ==========================================================
     */

    $('form').on('submit', function (e) {

        // ----------------------------------------------------------
        // CON INTERNET
        // ----------------------------------------------------------
        // Laravel procesa normalmente.
        if (navigator.onLine) {
            return true;
        }


        // ----------------------------------------------------------
        // SIN INTERNET
        // ----------------------------------------------------------

        e.preventDefault();

        const formulario = $(this);
        const botonGuardar = formulario.find('.btn-save');

        // ----------------------------------------------------------
        // EVITAR DOBLE CLIC = DOBLE REGISTRO
        // ----------------------------------------------------------
        // Sin conexión no hay redirección ni cambio visible en la
        // pantalla (solo esta alerta), así que es fácil que el
        // usuario, pensando que el primer clic no funcionó, le dé
        // otra vez a "Guardar". Cada clic guardaba una operación
        // NUEVA en la cola (y cada una terminaba creando un registro
        // aparte al sincronizar), así que aquí se bloquea el botón un
        // momento justo después del primer clic para que eso no
        // vuelva a pasar. Se reactiva solo, por si el usuario de
        // verdad necesita corregir algo más y volver a guardar
        // mientras sigue sin conexión.
        if (botonGuardar.prop('disabled')) {
            return;
        }
        botonGuardar.prop('disabled', true);
        setTimeout(function () {
            botonGuardar.prop('disabled', false);
        }, 2000);

        const datos = {};

        formulario.serializeArray().forEach(function (campo) {
            datos[campo.name] = campo.value;
        });


        // ----------------------------------------------------------
        // DETECTAR CREAR / EDITAR
        // ----------------------------------------------------------

        let metodo = 'POST';
        let tipoOperacion = 'CREAR_PERFIL_TEMPERATURA';

        const metodoLaravel =
            formulario.find('input[name="_method"]').val();

        if (metodoLaravel) {

            metodo = metodoLaravel.toUpperCase();

            if (metodo === 'PUT') {
                tipoOperacion = 'EDITAR_PERFIL_TEMPERATURA';
            }
        }


        // ----------------------------------------------------------
        // GUARDAR OPERACIÓN LOCALMENTE
        // ----------------------------------------------------------

        SanimaxOffline.guardarOperacion(
            metodo,
            formulario.attr('action'),
            datos,
            tipoOperacion
        );


        // ----------------------------------------------------------
        // INFORMAR AL USUARIO
        // ----------------------------------------------------------

        alert(
            'Sin conexión a Internet.\n\n' +
            'La información fue guardada localmente y será ' +
            'enviada automáticamente cuando vuelva la conexión.'
        );


        // ----------------------------------------------------------
        // LIMPIAR SOLO CUANDO ES CREACIÓN
        // ----------------------------------------------------------

        if (metodo === 'POST') {
            formulario[0].reset();
        }

    });

});
</script>
@endpush

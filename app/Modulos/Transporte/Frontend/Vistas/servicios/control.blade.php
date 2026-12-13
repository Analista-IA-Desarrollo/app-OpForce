@extends('nucleo.layouts.menu')
@section('title', '/ Transportes Secundarios / Control')

@section('page_heading')
    <div class="row">
        <span id="titulo">Gestión de Transportes Secundarios <small class="label label-default" title="Pantalla de antes, solo para consulta">Versión anterior</small></span>
        <a class="btn btn-primary" style="margin-left:10px" href="{{ route('gestion-operativa.transportessecundarios.control', ['fecha' => $fecha]) }}"><i class="fas fa-arrow-left"></i> Ir al Control de rutas nuevo</a>
        <span id="btns-top" class="pull-right">

    <x-forms.input
        type="date"
        name="fecha"
        label="Fecha Cargue"
        :value=$fecha
    />

    <button
        type="button"
        id="btnReiniciarOperacion"
        class="btn btn-warning"
        style="margin-left:10px; margin-top:24px;">

        <i class="fas fa-sync-alt"></i>

        Reiniciar Operación

    </button>

</span>
        
    </div>
@endsection

@section('section')
    @rinclude('tablero')

    @section('modal_form_rutas')
        @csrf
        <x-forms.input type="datetime" column="12 col-md-6" name="TRSE_FECHA_INICIO" label="Fecha ingreso" :data-date-min-date='$fecha' data-date-stepping="1" req />
        <x-forms.input type="datetime" column="12 col-md-6" name="TRSE_FECHA_FIN" label="Fecha salida" :linkDate="['min' => 'TRSE_FECHA_INICIO']" data-date-stepping="1" />
    @endsection
    @include('nucleo.ui.modals.modal-withaction', ['forms' => ['rutas']])
@endsection


@push('scripts')
    <script type="text/javascript">
        $(function() {
             // En celular: el menú debe iniciar cerrado
            if (window.innerWidth < 768) {
                $('.navbar-collapse, .sidebar-nav').removeClass('in show');
                $('.navbar-collapse').addClass('collapse');
            }
            $('#dttmpicker_fecha').on('dp.change', function(e) {
                $('#msgModalLoading').modal('show');

                let url = new URL(window.location.href);
                url.searchParams.set('fecha', e.date.format('YYYY-MM-DD'));
                window.location.href = url.toString(); // Redirige a la nueva URL
            });

            $('#pregModalAction').on('show.bs.modal', function (event) {
                const modal = $(this);
                const button = $(event.relatedTarget);
            // Preparar los datos de la ruta
            modal.data('ruta-id', button.attr('data-ruta-id'));
            modal.data('ruta-nombre', button.attr('data-ruta'));

            // Eliminar cualquier botón anterior
            modal.find('#btnLimpiarDesdeEdicion').remove();

            // Crear un único botón
            const btnLimpiar = $(`
                <button
                    type="button"
                    id="btnLimpiarDesdeEdicion"
                    class="btn btn-warning">
                    <i class="fas fa-eraser"></i> Limpiar Ruta
                </button>
            `);

            // Insertarlo una sola vez
            const botonGuardar = modal.find('.modal-footer .btn-submit');

            if (botonGuardar.length) {
                botonGuardar.first().before(btnLimpiar);
            } else {
                modal.find('.modal-footer').prepend(btnLimpiar);
            }

            const now = moment().format('YYYY-MM-DD HH:mm');

                // Obtener valores de los atributos data
                const initialDate = button.data('ini');
                const endDate = button.data('end');

                // Referencias a los elementos del formulario
                const startDateInput = modal.find('#TRSE_FECHA_INICIO');
                const endDateInput = modal.find('#TRSE_FECHA_FIN');
                const submitButton = modal.find('.btn-submit');

                // ===== SI ES EDITAR =====
                    modal.find('.descripcion').removeClass('hidden');
                    modal.find('.forms').removeClass('hidden');

                    startDateInput.val(initialDate || now).trigger('change');
                    endDateInput.val(endDate).trigger('change');

                    startDateInput.prop('disabled', !!initialDate);
                    endDateInput.prop('disabled', !!endDate);

                    submitButton.prop('disabled', !!endDate);
            });
            // AGREGADO 30/06/2026
            // Actualiza automáticamente el monitor de operación cada 60 segundos
             setInterval(function () {
                location.reload();
            }, 60000);

            // Reiniciar tablero

            $('#btnReiniciarOperacion').click(function () {


    if (!confirm('¿Desea reiniciar el tablero?\n\nLas rutas permanecerán cargadas, únicamente se limpiará el estado de la operación.')) {
        return;
    }

    $.ajax({

        url: "{{ route($route.'.reiniciar') }}",

        type: "POST",

        data: {
        _token: "{{ csrf_token() }}",
        fecha: $('#dttmpicker_fecha').find('input').val()
},

        beforeSend: function () {
            $('#msgModalLoading').modal('show');
        },

        success: function () {

            location.reload();

        },

        error: function () {

            $('#msgModalLoading').modal('hide');

            alert('No fue posible reiniciar la operación.');

        }

    });

});

        let rutaId = null;

// NUEVO: botón Limpiar Ruta dentro del modal azul
        $(document).on('click', '#btnLimpiarDesdeEdicion', function () {

    const modalEdicion = $('#pregModalAction');

    rutaId = modalEdicion.data('ruta-id');

    const nombreRuta = modalEdicion.data('ruta-nombre');

    if (!rutaId) {
        alert('No se pudo identificar la ruta.');
        return;
    }

    $('#rutaLimpiar').text(nombreRuta);

    // Cerrar el modal azul y después abrir el amarillo
    modalEdicion.one('hidden.bs.modal', function () {
        $('#modalLimpiarRuta').modal('show');
    });

    modalEdicion.modal('hide');

});

$('#btnConfirmarLimpiar').click(function () {

    // Verificar que exista una ruta seleccionada
    if (!rutaId) {
        alert('No se ha seleccionado una ruta para limpiar.');
        return;
    }

    $.ajax({
        url: "{{ url('gestion-operativa/transportessecundarios/limpiar') }}/" + rutaId,
    type: 'PUT',

        data: {
            _token: '{{ csrf_token() }}'
        },

        beforeSend: function () {
            $('#msgModalLoading').modal('show');
        },

        success: function (resp) {
            $('#msgModalLoading').modal('hide');
            $('#modalLimpiarRuta').modal('hide');
            location.reload();
        },

        error: function (xhr) {
            $('#msgModalLoading').modal('hide');
            console.error(xhr);
            alert('Error al limpiar la ruta.');
        }
    });

});


});

</script>

<!-- Modal Limpiar Ruta -->
<div class="modal fade" id="modalLimpiarRuta" tabindex="-1">

    <div class="modal-dialog">

        <div class="modal-content">

            <div class="modal-header bg-warning">

                <h4 class="modal-title">
                    Limpiar Ruta
                </h4>

            </div>

            <div class="modal-body">

                <p>

                    ¿Desea limpiar la ruta

                    <strong id="rutaLimpiar"></strong>?

                </p>

                <p>

                    Esta acción eliminará:

                </p>

                <ul>

                    <li>Fecha Inicio</li>

                    <li>Fecha Fin</li>

                    <li>Tiempo</li>

                </ul>

            </div>

            <div class="modal-footer">

                <button
                    class="btn btn-default"
                    data-dismiss="modal">

                    Cancelar

                </button>

                <button
                    id="btnConfirmarLimpiar"
                    class="btn btn-warning">

                    Sí, Limpiar

                </button>

            </div>

        </div>

    </div>

</div>

@endpush

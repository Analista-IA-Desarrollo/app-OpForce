@extends('nucleo.layouts.menu')
@section('title', '/ Control de Tiempos')

@push('head')
    {{-- Leídos de resources/ (montado en el contenedor): los cambios se ven al recargar, sin reconstruir la imagen --}}
    <style>{!! file_get_contents(app_path('Modulos/Logistica/Frontend/Estilos/control-tiempos.css')) !!}</style>
@endpush

@push('scripts')
    <script>{!! file_get_contents(app_path('Modulos/Logistica/Frontend/Scripts/control-tiempos.js')) !!}</script>
    <script type="text/javascript">
        timeLimit = {{ $tiempoLimite }};
        data      = {{ Js::from($arrTerceros) }};
        procesos  = ['CARGUE', 'DESCARGUE'];
        origenes  = {{ Js::from($arrOrigenes) }};
        turnos    = {{ Js::from($arrTurnos) }};
        tiposprocesos = {{ Js::from($arrTiposProcesos) }};
        tipostransportes = {{ Js::from($arrTiposTransportes) }};
        urlSaveData = '{{ route('gestion-operativa.tiemposservicios.saveData') }}';
        urlReadData = '{{ route('gestion-operativa.tiemposservicios.index').'/readData' }}/';
    </script>
@endpush

@section('page_heading')
	<div class="row">
		<span id="titulo">Control de Tiempos</span>
	</div>
@endsection

@section('section')
    @if (empty($arrEmpleadores))
        <div class="col-xs-12">
            <div class="alert alert-warning">
                <i class="fas fa-triangle-exclamation fa-fw" aria-hidden="true"></i>
                Tu usuario no tiene una empresa asignada. Pide a un administrador que la asigne en
                <strong>Seguridad y configuración &rarr; Usuarios</strong>.
            </div>
        </div>
    @endif

    {{-- Empresa, fecha y empleado en una sola fila a todo el ancho (se apilan en pantallas angostas) --}}
    <div class="row ct-form">
        @include('nucleo.ui.forms.input', [
            'type' => 'select',
            'column' => '12 col-sm-6 col-lg-3',
            'name' => 'company',
            'label' => 'Empresa',
            'data' => $arrEmpleadores,
            'options' => ['required'],
        ])

        @include('nucleo.ui.forms.input', [
            'type' => 'date',
            'column' => '12 col-sm-6 col-lg-2',
            'name' => 'work-date',
            'label' => 'Fecha',
            'options' => ['required', 'disabled' => true],
        ])

        @include('nucleo.ui.forms.input', [
            'type' => 'select',
            'column' => '12 col-sm-8 col-lg-4',
            'name' => 'employee-select',
            'label' => 'Empleado',
            'data' => []
        ])

        <div class="col-xs-12 col-sm-4 col-lg-3 ct-acciones">
            <button type="button" class="btn btn-default" id="add-employee-btn" title="Agregar el empleado a la tabla">
                <i class="fas fa-user-plus" aria-hidden="true"></i> <span>Agregar</span>
            </button>
            <button type="button" class="btn btn-primary" id="assign-start-all-btn" title="Iniciar el turno de todos los empleados de la tabla">
                <i class="fas fa-play" aria-hidden="true"></i> <span>Iniciar turno</span>
            </button>
        </div>
    </div>

    {{-- Tabla de registro. Columnas en pares apilados para que quepa sin cortar el texto;
         las filas las arma control-tiempos.js (addRow). --}}
    <div class="row table-responsive eg-tabla-tiempos">
        <table class="table-striped table" id="data-table">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Empleado</th>
                    <th scope="col">Andén<small>Vehículo</small></th>
                    <th scope="col">Turno</th>
                    <th scope="col">Proceso</th>
                    <th scope="col">Tipo de proceso<small>Tipo de transporte</small></th>
                    <th scope="col">Origen<small>Destino</small></th>
                    <th scope="col">Inicio<small>Fin</small></th>
                    <th scope="col">Minutos</th>
                    <th scope="col">Progreso</th>
                    <th scope="col">Calif.</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                <!-- Las filas se generan dinámicamente -->
            </tbody>
        </table>
    </div>
@endsection

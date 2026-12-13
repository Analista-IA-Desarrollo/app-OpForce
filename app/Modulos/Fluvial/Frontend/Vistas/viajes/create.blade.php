@extends('nucleo.layouts.menu')
@section('title', '/ Control Fluvial')

@push('head')
    <link rel="stylesheet" href="{{ asset('assets/ecogestion/modulos/operaciones/control-fluvial.css?v=20250130') }}" media="all">
@endpush

@push('scripts')
    <script src="{{ asset('assets/ecogestion/modulos/operaciones/control-fluvial.js?v=20250208') }}"></script>
    <script type="text/javascript">
        urlSaveData = '{{ route($route.'.store') }}';
        urlIndex = '{{ route($route.'.index') }}/';
        urlReadData = urlIndex+'readData/';
    </script>
@endpush

@section('page_heading')
	<div class="row">
		<span id="titulo">Control Fluvial</span>
	</div>
@endsection

@section('section')
    <div class="row">
    {{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
        @rinclude('form-inputs')
    {{ html()->form()->close() }}
    </div>

    <div class="row table-responsive">
        <h4>Rutas</h4>
        <table class="table table-striped datatable" id="tb-fluvial">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Fecha</th>
                    <th>Embarcación</th>
                    <th>Ruta</th>
                    <th>Datos de Carga</th> 
                    <th>Horómetro</th>
                    <th style="width:50px"></th>
                </tr>
            </thead>
            <tbody>
                {{-- Las filas se generarán dinámicamente --}}
            </tbody>
        </table>
    </div>

    <div class="row table-responsive">
        <h4>Indisponibilidad</h4>
        <table class="table table-striped" id="tb-indisp">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Inicio</th>
                    <th>Fin</th>
                    <th>Embarcación</th>
                    <th>Causal</th>
                    <th>Causal Mtto</th>
                    <th>Observaciones</th>
                    <th style="width:50px"></th>
                </tr>
            </thead>
            <tbody>
                {{-- Las filas se generarán dinámicamente --}}
            </tbody>
        </table>
    </div>

    @include('nucleo.ui.modals.modal-withaction')
@endsection

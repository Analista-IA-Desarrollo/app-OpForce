@extends('nucleo.layouts.menu')
@section('title', '/ Upload File')

@section('page_heading')

	<div class="row">
		<span id="titulo">Carga masiva de datos</span>
		<span id="btns-top" class="pull-right">
			<a class='btn btn-info' role='button' href="{{ asset('templates/TemplateCargaDatos.xlsx') }}" download>
				<i class="fas fa-download" aria-hidden="true"></i> Descargar plantilla
			</a>
		</span>
	</div>

@endsection

@section('section')

	{{ html()->form('POST')->route('app.upload')->class('form-horizontal')->acceptsFiles()->open() }}
		<div class="form-group">
			{{ html()->label('Archivo', 'archivo') }}
			{{ html()->file('archivo')->class('form-control')->required() }}
		</div>

		<!-- Botones -->
		<div class="text-right">
			<button type="submit" class="btn btn-primary">
				<i class="fas fa-cloud-upload" aria-hidden="true"></i> Cargar
			</button>
		</div>
	{{ html()->form()->close() }}

	<hr />
	@if (Session::has('error'))
		<div class="row">
			<div class="alert alert-danger" style="max-height: 150px; overflow-y: auto;">
				<ul>
					@foreach (Session::get('error') as $error)
						<li> {{ $error }} </li>
					@endforeach
				</ul>
			</div>
		</div>
	@endif
	@if (Session::has('success'))
		<div class="row">
			<div class="alert alert-success" style="max-height: 150px; overflow-y: auto;">
				<ul>
					@foreach (Session::get('success') as $success)
						<li> {{ $success }} </li>
					@endforeach
				</ul>
			</div>
		</div>
	@endif

@endsection

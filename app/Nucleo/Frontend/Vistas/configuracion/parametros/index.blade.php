@extends('nucleo.layouts.menu')
@section('title', '/ App / Parametrizaciones')

@section('page_heading')
	<div class="row">
		<span id="titulo">Parametrizaciones</span>
		<span id="btns-top" class="pull-right">
		</span>
	</div>
@endsection

@section('section')

	{{ html()->form('POST')->route('app.parameters.store')->class('form-horizontal')->acceptsFiles() }}

		<div class="media">
			<div class="media-body media-middle">
				@include('nucleo.ui.forms.input', [
					'type' => 'file',
					'name' => 'logo-emp',
					'label' => 'Logo compañía',
					'options' => ['accept' => 'image/*'],
				])
				<div class="text-right">
					<button type="submit" 
						class="btn btn-primary"
						name="submit"
						data-tooltip="tooltip"
						title="Guardar">
						<i class="fas fa-save" aria-hidden="true"></i>
					</button>
				</div>
			</div>
			<div class="media-left">
				<img src="{{ asset('assets/images/logo-emp.png?' . time()) }}" alt="Logo compañía" class="media-object" style="border:1px solid !important">
			</div>
		</div>

		<div class="media">
			<div class="media-body media-middle">
				@include('nucleo.ui.forms.input', [
					'type' => 'file',
					'name' => 'logo-brand',
					'label' => 'Logo brand',
					'options' => ['accept' => 'image/*'],
				])
				<div class="text-right">
					<button type="submit" 
						class="btn btn-primary"
						name="submit"
						data-tooltip="tooltip"
						title="Guardar">
						<i class="fas fa-save" aria-hidden="true"></i>
					</button>
				</div>
			</div>
			<div class="media-left">
				<img src="{{ asset('assets/images/logo-brand.png?' . time()) }}" alt="Logo" class="media-object" style="border:1px solid !important">
			</div>
		</div>

	{{ html()->form()->close() }}
@endsection

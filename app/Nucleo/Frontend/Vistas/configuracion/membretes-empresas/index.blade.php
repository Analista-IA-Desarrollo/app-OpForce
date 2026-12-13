@extends('nucleo.layouts.menu')
@section('title', '/ App / Empleadores')

@section('page_heading')
	<div class="row">
		<span id="titulo">Configuración Empleadores</span>
		<span id="btns-top" class="pull-right">
		</span>
	</div>
@endsection

@section('section')
	{{ html()->form('POST')->route('app.employers.store')->id('formImg')
		->class('form-horizontal')->acceptsFiles()
		->open() }}

		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'name' => 'company',
			'label' => 'Empresa',
			'data' => $companies,
			'options' => ['required'],
		])

		<div class="hidden" id="form-inputs">
			<div class="row">
				@include('components.forms.inputs.thumbnail', [
					'name' => 'LOGO',
					'label' => 'Logo compañía',
					'maxWidth' => '200px',
				])
				@include('components.forms.inputs.thumbnail', ['name' => 'SIGNATUREREP', 'label' => 'Firma Gestión Humana'])
				@include('components.forms.inputs.thumbnail', [
					'name' => 'SIGNATURECONTRACTS',
					'label' => 'Firma Contratos',
				])
				@include('components.forms.inputs.thumbnail', ['name' => 'SIGNATURECERT', 'label' => 'Firma certificados'])
				@include('components.forms.inputs.thumbnail', ['name' => 'FOOTER_LOGO', 'label' => 'Pie de página logo'])
				@include('components.forms.inputs.thumbnail', [
					'name' => 'FOOTER',
					'label' => 'Pie de página',
					'class' => 'col-xs-12 col-lg-6',
				])
				@include('components.forms.inputs.thumbnail', [
					'name' => 'BACKGROUND-IMAGE',
					'label' => 'Imagen de fondo',
					'class' => 'col-xs-12 col-lg-6',
				])
			</div>
		</div>

		<!-- Botones -->
		@section('nucleo.ui.forms.buttons.prepend')
			<a class="btn btn-default" id="btn-preview" role="button" href="#" target="_blank" data-tooltip="tooltip"
				title="Vista Previa">
				<i class="fas fa-file-pdf" aria-hidden="true"></i>
			</a>
		@endsection
		@include('nucleo.ui.forms.buttons', ['url' => false, 'reset' => false])

	{{ html()->form()->close() }}
@endsection

@push('scripts')
<script type="text/javascript">
	$(function() {
		var pathImg = '{{ asset('assets/images/empleadores') }}/';

		$('#company').change(function() {
			idCompany = $(this).val();
			form = $('#formImg');

			form.find('img').each(function(index) {
				img = $(this);
				idFile = img.next().find('input').attr('id').toLowerCase();
				img.attr('src', pathImg + idCompany + '/' + idFile + '.png?v=' + (new Date())
					.getTime());
			});

			form.find('#btn-preview').attr('href', '{{ route('app.employers') }}/testPdf/' + idCompany);
			form.find('#form-inputs').removeClass('hidden');
		});

		if ($('#company').val()) {
			$('#company').trigger('change');
		}
	});
</script>
@endpush

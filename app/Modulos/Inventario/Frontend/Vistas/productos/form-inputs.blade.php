<div class='col-xs-12 col-xs-offset-0 col-lg-10 col-lg-offset-1'>
	<div class="row">
		@if (current_route_action() == 'edit' && isset($producto->PROD_IMAGEN))
			@rinclude('show-modales')
			<p>
				<img id="imageresource"
					src="{{ isset($producto->PROD_IMAGEN) ? asset('fotos/productos/' . $producto->PROD_IMAGEN) : asset('fotos/productos/default.jpg') }}"
					style="width: 100px; height: 100px; border-radius: 25px; border:1px solid black;" alt="Sin Foto">
			</p>
			<!-- Botón Ver (show) -->
			<a class="btn btn-small btn-basic" href="#" data-tooltip="tooltip" title="Ver" id="imagenModal">
				<p hidden>
					<img id="imageresource"
						src="{{ isset($producto->PROD_IMAGEN) ? asset('fotos/productos/' . $producto->PROD_IMAGEN) : asset('fotos/productos/default.jpg') }}"
						style="width: 500px; height: 264px;">
				</p>
				<i class="fas fa-eye" aria-hidden="true"></i> Ver Imagen
			</a>
		@endif
	</div>

	<div class="row">
		@include('nucleo.ui.forms.input', [
			'type' => 'text',
			'column' => 9,
			'name' => 'PROD_DESCRIPCION',
			'label' => 'Descripción',
			'options' => ['maxlength' => '300', 'required'],
		])
	</div>

	<div class="row">
		@include('nucleo.ui.forms.input', [
			'type' => 'number',
			'column' => 3,
			'name' => 'PROD_PRECIO',
			'label' => 'Precio Unitario',
			'options' => ['required'],
		])

		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'column' => 3,
			'name' => 'PROD_ESTADO',
			'label' => 'Estado',
			'data' => ['ACTIVO' => 'ACTIVO', 'INACTIVO' => 'INACTIVO'],
			'options' => ['required'],
		])

		@include('nucleo.ui.forms.input', [
			'type' => 'select',
			'column' => 3,
			'name' => 'PRCA_ID',
			'label' => 'Categoría',
			'data' => $arrProductoCategorias,
			'options' => ['required'],
		])
	</div>

	<div class="row">
		@include('nucleo.ui.forms.input', [
			'type' => 'text',
			'column' => 3,
			'name' => 'PROD_CODIGOSAP',
			'label' => 'Código SAP',
			'options' => ['maxlength' => '300', 'required'],
		])

		@if (current_route_action() == 'create')
			@include('nucleo.ui.forms.input', [
				'type' => 'file',
				'column' => 6,
				'name' => 'PROD_IMAGEN',
				'label' => 'Imagen',
				'options' => ['accept' => '.jpg, .jpeg, .png'],
			])
		@endif
		@if (current_route_action() == 'edit' && !isset($producto->PROD_IMAGEN))
			@include('nucleo.ui.forms.input', [
				'type' => 'file',
				'column' => 6,
				'name' => 'PROD_IMAGEN',
				'label' => 'Imagen',
				'options' => ['accept' => '.jpg, .jpeg, .png'],
			])
		@endif
	</div>

	<div class="row">
		@include('nucleo.ui.forms.input', [
			'type' => 'textarea',
			'column' => 6,
			'name' => 'PROD_OBSERVACIONES',
			'label' => 'Observaciones',
			'options' => ['maxlength' => '300'],
		])
	</div>

	<!-- Botones -->
	@include('nucleo.ui.forms.buttons', ['url' => 'cnfg-dotacion/productos'])

</div>

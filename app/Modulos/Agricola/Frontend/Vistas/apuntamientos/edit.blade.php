@extends('nucleo.layouts.menu')
@section('title', '/ Apuntamiento / Editar')
@section('page_heading', 'Actualizar Apuntamiento')

@section('section')
	<div class="alert alert-danger" role="alert">
		<h4 class="alert-heading"> <b>¡Atención!</b></h4>
		<p>
			Esta opción permite realizar modificaciones individuales de apuntamientos únicamente sobre estos campos y SIN VALIDACIONES. Por lo tanto, es responsabilidad del usuario asegurarse de que los datos que se registren sean correctos.
		</p>
		<hr>
		<p>
			El sistema NO REALIZA las validaciones que se realizan para CREAR APUNTAMIENTOS. Esto únicamente debe usarse en casos excepcionales.
		</p>
	</div>

	{{ html()->modelForm($apuntamiento, 'PUT', route($route . '.update', $apuntamiento->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs-edit')
	{{ html()->closeModelForm() }}
@endsection

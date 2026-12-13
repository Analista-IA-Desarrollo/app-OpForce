@extends('nucleo.layouts.menu')
@section('title', '/ Traslado de Activo / Editar')

@section('page_heading')
	<div class="row">
		<span id="titulo">Actualizar Traslado de Activo</span>
	</div>
@endsection

@section('section')
	{{ html()->modelForm($activotraslado, 'PUT', route($route . '.update', $activotraslado->getKey()))->class('form-horizontal')->acceptsFiles()->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

@extends('nucleo.layouts.menu')
@section('title', '/ Fichas de Activos / Editar')

@section('page_heading')
	<div class="row">
		<span id="titulo">Actualizar Ficha de Activo</span>
	</div>
@endsection

@section('section')
	{{ html()->modelForm($activoficha, 'PUT', route($route . '.update', $activoficha->getKey()))->class('form-horizontal')->acceptsFiles()->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

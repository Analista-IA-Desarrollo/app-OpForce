@extends('nucleo.layouts.menu')
@section('title', '/ Órdenes de Compra / Editar')

@section('page_heading')
	<div class="row">
		<span id="titulo">Actualizar Orden de Compra</span>
	</div>
@endsection

@section('section')
	{{ html()->modelForm($ordencompra, 'PUT', route($route . '.update', $ordencompra->getKey()))->class('form-horizontal')->acceptsFiles()->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

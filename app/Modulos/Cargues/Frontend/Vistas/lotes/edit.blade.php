@extends('nucleo.layouts.menu')
@section('title', '/ Lotes / Editar')
@section('page_heading', 'Actualizar Lote')

@section('section')
	{{ html()->modelForm($lote, 'PUT', route($route . '.update', $lote->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

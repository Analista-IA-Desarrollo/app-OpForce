@extends('nucleo.layouts.menu')
@section('title', '/ Transportes Secundarios / Editar')
@section('page_heading', 'Actualizar Ruta de Transportes Secundarios')

@section('section')
	{{ html()->modelForm($t2, 'PUT', route($route . '.update', $t2->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

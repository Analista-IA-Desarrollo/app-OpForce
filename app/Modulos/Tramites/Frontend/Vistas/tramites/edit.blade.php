@extends('nucleo.layouts.menu')
@section('title', '/ Trámite / Editar')
@section('page_heading', 'Actualizar Trámite')

@section('section')
	{{ html()->modelForm($tramite, 'PUT', route($route . '.update', $tramite->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

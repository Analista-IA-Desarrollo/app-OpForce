@extends('nucleo.layouts.menu')
@section('title', '/ Trámite Dato / Editar')
@section('page_heading', 'Actualizar Trámite Dato')

@section('section')
	{{ html()->modelForm($tramitedato, 'PUT', route($route . '.update', $tramitedato->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

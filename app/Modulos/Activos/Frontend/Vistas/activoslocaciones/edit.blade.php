@extends('nucleo.layouts.menu')
@section('title', '/ Locaciones de Activos / Editar')
@section('page_heading', 'Actualizar Ubicación de Activo')

@section('section')
	{{ html()->modelForm($activolocacion, 'PUT', route($route . '.update', $activolocacion->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

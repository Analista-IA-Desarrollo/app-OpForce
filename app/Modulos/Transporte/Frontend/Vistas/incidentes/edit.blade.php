@extends('nucleo.layouts.menu')
@section('title', '/ Incidentes / Editar')
@section('page_heading', 'Actualizar Incidente')

@section('section')
	{{ html()->modelForm($incidente, 'PUT', route($route . '.update', $incidente->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

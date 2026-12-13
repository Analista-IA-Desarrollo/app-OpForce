@extends('nucleo.layouts.menu')
@section('title', '/ Vehículos / Editar')
@section('page_heading', 'Actualizar Vehículo')

@section('section')
	{{ html()->modelForm($vehiculo, 'PUT', route($route . '.update', $vehiculo->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

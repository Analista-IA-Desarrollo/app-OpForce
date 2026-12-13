@extends('nucleo.layouts.menu')

@section('title', '/ Plantas / Editar')
@section('page_heading', 'Actualizar Planta')

@section('section')
	{{ html()->modelForm($planta, 'PUT', route($route . '.update', $planta->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection
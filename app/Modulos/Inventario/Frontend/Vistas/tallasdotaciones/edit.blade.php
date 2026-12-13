@extends('nucleo.layouts.menu')
@section('title', '/ Talla / Dimensión / Editar')
@section('page_heading', 'Actualizar Talla / Dimensión')

@section('section')
{{ html()->modelForm($talladotacion, 'PUT', route($route . '.update', $talladotacion->getKey()))->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection

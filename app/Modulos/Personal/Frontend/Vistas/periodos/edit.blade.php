@extends('nucleo.layouts.menu')
@section('title', '/ Periodo / Editar')
@section('page_heading', 'Actualizar Periodo')

@section('section')
	{{ html()->modelForm($periodo, 'PUT', action('\App\Modulos\Personal\Backend\Controladores\PeriodoControlador@update', $periodo->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

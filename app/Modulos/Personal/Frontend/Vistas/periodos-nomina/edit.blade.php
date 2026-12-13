@extends('nucleo.layouts.menu')
@section('title', '/ Periodo Nómina / Editar')
@section('page_heading', 'Actualizar Periodo de Nómina')

@section('section')
	{{ html()->modelForm($periodonomina, 'PUT', action('\App\Modulos\Personal\Backend\Controladores\PeriodoNominaControlador@update', $periodonomina->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

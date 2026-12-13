@extends('nucleo.layouts.menu')
@section('title', '/ Inventario / Editar')
@section('page_heading', 'Actualizar Entrada de Inventario')

@section('section')
{{ html()->modelForm($inventario, 'PUT', route($route . '.update', $inventario->getKey()))->class('form-horizontal')->open() }}
	
	@if(\Auth::user()->hasRole('salidas')) 
    	@rinclude('form-inputs')
    @else
    	@rinclude('form-inputs')
    @endif

{{ html()->form()->close() }}
@endsection

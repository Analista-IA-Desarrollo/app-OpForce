@extends('nucleo.layouts.menu')
@section('title', '/ Tercero / Editar')
@section('page_heading', 'Actualizar Tercero')

@section('section')
	{{ html()->modelForm($tercero, 'PUT', action('\App\Modulos\Personal\Backend\Controladores\TerceroControlador@update', $tercero->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

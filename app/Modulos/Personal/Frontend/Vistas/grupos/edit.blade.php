@extends('nucleo.layouts.menu')
@section('title', '/ Grupo / Editar')
@section('page_heading', 'Actualizar Grupo')

@section('section')
	{{ html()->modelForm($grupo, 'PUT', action('\App\Modulos\Personal\Backend\Controladores\GrupoControlador@update', $grupo->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

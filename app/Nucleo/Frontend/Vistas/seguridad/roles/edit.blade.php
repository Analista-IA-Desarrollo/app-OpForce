@extends('nucleo.layouts.menu')
@section('title', '/ Roles / Editar')
@section('page_heading', 'Actualizar Rol')

@section('section')
	{{ html()->modelForm($rol, 'PUT', action('\App\Nucleo\Backend\Controladores\Seguridad\RoleControlador@update', $rol->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

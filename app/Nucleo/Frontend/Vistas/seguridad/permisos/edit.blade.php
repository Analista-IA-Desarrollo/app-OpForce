@extends('nucleo.layouts.menu')
@section('title', '/ Permisos / Editar')
@section('page_heading', 'Actualizar Permiso')

@section('section')
	{{ html()->modelForm($permiso, 'PUT', action('\App\Nucleo\Backend\Controladores\Seguridad\PermissionControlador@update', $permiso->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

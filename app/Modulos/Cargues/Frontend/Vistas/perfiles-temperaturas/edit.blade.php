@extends('nucleo.layouts.menu')
@section('title', '/ Perfiles de Temperaturas / Editar')
@section('page_heading', 'Actualizar Perfil de Temperatura')

@section('section')
	{{ html()->modelForm($perfiltemperatura, 'PUT', route($route . '.update', $perfiltemperatura->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

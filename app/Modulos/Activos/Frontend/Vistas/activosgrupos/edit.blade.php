@extends('nucleo.layouts.menu')
@section('title', '/ Grupos de Activos / Editar')
@section('page_heading', 'Actualizar Grupo de Activo')

@section('section')
	{{ html()->modelForm($activogrupo, 'PUT', route($route . '.update', $activogrupo->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

@extends('nucleo.layouts.menu')
@section('title', '/ Unidad de Negocio / Editar')
@section('page_heading', 'Actualizar Unidad de Negocio')

@section('section')
	{{ html()->modelForm($unidadnegocio, 'PUT', route($route . '.update', $unidadnegocio->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

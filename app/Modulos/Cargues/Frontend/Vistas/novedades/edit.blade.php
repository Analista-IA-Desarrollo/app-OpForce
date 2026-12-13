@extends('nucleo.layouts.menu')
@section('title', '/ Novedades / Editar')
@section('page_heading', 'Actualizar Novedad')

@section('section')
	{{ html()->modelForm($novedad, 'PUT', route($route . '.update', $novedad->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

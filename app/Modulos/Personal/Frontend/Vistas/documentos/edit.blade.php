@extends('nucleo.layouts.menu')
@section('title', '/ Documento / Editar')
@section('page_heading', 'Actualizar Documento')

@section('section')
	{{ html()->modelForm($documento, 'PUT', route($route . '.update', $documento->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

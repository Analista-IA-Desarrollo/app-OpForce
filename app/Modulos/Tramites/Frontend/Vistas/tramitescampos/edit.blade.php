@extends('nucleo.layouts.menu')
@section('title', '/ Trámite Campo / Editar')
@section('page_heading', 'Actualizar Campo Trámite')

@section('section')
	{{ html()->modelForm($tramitecampo, 'PUT', route($route . '.update', $tramitecampo->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

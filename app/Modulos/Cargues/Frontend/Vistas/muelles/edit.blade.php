@extends('nucleo.layouts.menu')
@section('title', '/ Muelles / Editar')
@section('page_heading', 'Actualizar Muelle')

@section('section')
	{{ html()->modelForm($muelle, 'PUT', route($route . '.update', $muelle->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

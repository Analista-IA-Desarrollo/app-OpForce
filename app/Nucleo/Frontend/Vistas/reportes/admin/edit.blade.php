@extends('nucleo.layouts.menu')
@section('title', '/ Reporte / Editar')
@section('page_heading', 'Actualizar Reporte')

@section('section')
	{{ html()->modelForm($reporte, 'PUT', route($route . '.update', $reporte->getKey()))->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->closeModelForm() }}
@endsection

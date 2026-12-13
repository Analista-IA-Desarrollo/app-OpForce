@extends('nucleo.layouts.menu')
@section('title', '/ Bodegas / Editar')
@section('page_heading', 'Actualizar Bodega')

@section('section')
{{ html()->modelForm($bodega, 'PUT', route($route . '.update', $bodega->getKey()))->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection

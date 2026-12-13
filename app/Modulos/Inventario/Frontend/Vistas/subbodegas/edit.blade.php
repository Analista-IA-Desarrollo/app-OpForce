@extends('nucleo.layouts.menu')
@section('title', '/ Sub Bodegas / Editar')
@section('page_heading', 'Actualizar Sub Bodega')

@section('section')
{{ html()->modelForm($subbodega, 'PUT', route($route . '.update', $subbodega->getKey()))->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection

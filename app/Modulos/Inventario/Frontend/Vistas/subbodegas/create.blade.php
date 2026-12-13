@extends('nucleo.layouts.menu')
@section('title', '/ Sub Bodegas / Crear')
@section('page_heading', 'Nueva Sub Bodega')

@section('section')
{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection

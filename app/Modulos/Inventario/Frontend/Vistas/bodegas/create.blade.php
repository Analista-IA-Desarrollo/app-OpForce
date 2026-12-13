@extends('nucleo.layouts.menu')
@section('title', '/ Bodegas / Crear')
@section('page_heading', 'Nueva Bodega')

@section('section')
{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection

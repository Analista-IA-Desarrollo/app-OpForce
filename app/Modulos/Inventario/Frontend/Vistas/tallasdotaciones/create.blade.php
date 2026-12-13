@extends('nucleo.layouts.menu')
@section('title', '/ Talla Dotación / Crear')
@section('page_heading', 'Nueva Talla')

@section('section')
{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection

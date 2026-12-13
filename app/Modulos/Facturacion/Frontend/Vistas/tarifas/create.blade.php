@extends('nucleo.layouts.menu')
@section('title', '/ Tarifa / Crear')
@section('page_heading', 'Nueva Tarifa')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

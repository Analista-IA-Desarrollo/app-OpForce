@extends('nucleo.layouts.menu')
@section('title', '/ Cargues Auxiliares / Crear')
@section('page_heading', 'Nuevo Cargue Auxiliares')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

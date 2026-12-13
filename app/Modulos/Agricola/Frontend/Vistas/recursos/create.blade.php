@extends('nucleo.layouts.menu')
@section('title', '/ Recursos / Crear')
@section('page_heading', 'Nuevo Recurso')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

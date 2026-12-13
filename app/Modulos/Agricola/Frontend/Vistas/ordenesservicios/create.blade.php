@extends('nucleo.layouts.menu')
@section('title', '/ Orden de Servicio / Crear')
@section('page_heading', 'Nueva Orden de Servicio')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

@extends('nucleo.layouts.menu')
@section('title', '/ Servicios / Crear')
@section('page_heading', 'Nuevo Servicio')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

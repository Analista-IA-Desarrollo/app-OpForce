@extends('nucleo.layouts.menu')
@section('title', '/ Reporte / Crear')
@section('page_heading', 'Nueva Reporte')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

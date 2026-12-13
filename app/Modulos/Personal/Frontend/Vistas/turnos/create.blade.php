@extends('nucleo.layouts.menu')
@section('title', '/ Turno / Crear')
@section('page_heading', 'Nuevo Turno')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

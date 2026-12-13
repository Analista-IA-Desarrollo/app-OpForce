@extends('nucleo.layouts.menu')
@section('title', '/ Pausas de Cargues / Crear')
@section('page_heading', 'Nueva Pausa de Cargue')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

@extends('nucleo.layouts.menu')
@section('title', '/ Trámites Datos / Crear')
@section('page_heading', 'Nueva Fase de Trámite')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

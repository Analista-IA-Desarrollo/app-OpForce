@extends('nucleo.layouts.menu')
@section('title', '/ Trámites Campos / Crear')
@section('page_heading', 'Nuevo Campo de Trámite')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

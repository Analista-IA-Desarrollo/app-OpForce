@extends('nucleo.layouts.menu')
@section('title', '/ Trámites Autorizadores / Crear')
@section('page_heading', 'Nuevo Autorizador de Trámite')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

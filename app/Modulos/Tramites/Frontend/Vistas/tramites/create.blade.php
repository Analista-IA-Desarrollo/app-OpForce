@extends('nucleo.layouts.menu')
@section('title', '/ Trámites / Crear')
@section('page_heading', 'Nuevo Trámite')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

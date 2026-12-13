@extends('nucleo.layouts.menu')
@section('title', '/ Documento / Crear')
@section('page_heading', 'Nueva Documento')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

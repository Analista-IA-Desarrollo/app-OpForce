@extends('nucleo.layouts.menu')
@section('title', '/ Cargues / Crear')
@section('page_heading', 'Nuevo Cargue')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

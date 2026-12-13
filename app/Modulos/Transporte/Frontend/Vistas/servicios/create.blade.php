@extends('nucleo.layouts.menu')
@section('title', '/ Transportes Secundarios / Crear')
@section('page_heading', 'Nueva Ruta Transportes Secundarios')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

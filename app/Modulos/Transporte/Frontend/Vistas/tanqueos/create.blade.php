@extends('nucleo.layouts.menu')
@section('title', '/ Tanqueos / Crear')
@section('page_heading', 'Nuevo Tanqueo')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

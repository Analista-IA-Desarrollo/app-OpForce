@extends('nucleo.layouts.menu')

@section('title', '/ Plantas / Crear')
@section('page_heading', 'Nueva Planta')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
@extends('nucleo.layouts.menu')
@section('title', '/ Unidad de Negocio / Crear')
@section('page_heading', 'Nueva Unidad de Negocio')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

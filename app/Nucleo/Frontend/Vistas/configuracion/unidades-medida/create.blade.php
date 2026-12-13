@extends('nucleo.layouts.menu')
@section('title', '/ Unidades de Medida / Crear')
@section('page_heading', 'Nueva Unidad de Medida')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

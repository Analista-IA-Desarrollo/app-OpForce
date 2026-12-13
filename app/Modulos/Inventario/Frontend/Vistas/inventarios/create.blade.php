@extends('nucleo.layouts.menu')
@section('title', '/ Inventario / Crear')
@section('page_heading', 'Nueva Entrada de Inventario')

@section('section')
{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection

@extends('nucleo.layouts.menu')
@section('title', '/ Categoria Producto / Crear')
@section('page_heading', 'Nueva Categoria de Producto')

@section('section')
{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
	@rinclude('form-inputs')
{{ html()->form()->close() }}
@endsection

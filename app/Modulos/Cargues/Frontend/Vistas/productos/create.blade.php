@extends('nucleo.layouts.menu')
@section('title', '/ Productos / Crear')
@section('page_heading', 'Nuevo Producto')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

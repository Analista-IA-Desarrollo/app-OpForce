@extends('nucleo.layouts.menu')
@section('title', '/ Proveedor / Crear')
@section('page_heading', 'Nuevo Proveedor')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

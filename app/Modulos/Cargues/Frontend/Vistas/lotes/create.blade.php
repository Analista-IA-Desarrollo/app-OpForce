@extends('nucleo.layouts.menu')
@section('title', '/ Lotes / Crear')
@section('page_heading', 'Nuevo	 Lote')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection

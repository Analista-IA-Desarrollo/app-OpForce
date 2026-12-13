@extends('nucleo.layouts.menu')
@section('title', '/ Lote Prefactura / Crear')
@section('page_heading', 'Nuevo Lote Prefactura')

@section('section')
	{{ html()->form('POST')->route($route . '.store')->class('form-horizontal')->open() }}
		@rinclude('form-inputs')
	{{ html()->form()->close() }}
@endsection
